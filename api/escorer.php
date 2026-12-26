<?php
/**
 * AVC/FIVB Style Digital e-Scoresheet API
 * Stores detailed line-ups, rotations, service rounds, substitutions, timeouts,
 * challenges, sanctions, officials, remarks & approval signatures inside matches.escorer_json
 * while keeping data/livescore.json ultra-lightweight!
 */
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/sync.php';

function defaultEscorerData($match) {
    return [
        'meta' => [
            'city' => $match['province'] ?? '',
            'hall' => $match['venue'] ?: ($match['tournament_venue'] ?? ''),
            'country_code' => 'INA',
            'phase' => $match['round_name'] ?? '',
            'pool' => '',
            'spectators' => '',
            'temperature' => '',
            'humidity' => '',
            'note' => '',
            'max_challenges' => 2,
            'max_players' => 14,
            'referees' => [
                'R1' => '', 'R1_country' => 'INA',
                'R2' => '', 'R2_country' => 'INA',
                'RC' => '', 'RC_country' => '',
                'RR' => '', 'RR_country' => '',
                'R3' => '', 'R3_country' => '',
                'SC' => '', 'SC_country' => 'INA',
                'ASC' => '', 'ASC_country' => '',
                'L1' => '', 'L2' => '', 'L3' => '', 'L4' => '', 'LR' => '',
                'TD' => '', 'RD' => '',
            ],
        ],
        'sets' => [],       // keyed by "1".."5"
        'sanctions' => [],  // [{set, side, type(W/P/E/D), player, score, note}]
        'improper_a' => 0,
        'improper_b' => 0,
        'remarks' => '',
        'approval' => [
            'R1_sig' => '', 'R2_sig' => '', 'SC_sig' => '',
            'CAP_A_sig' => '', 'CAP_B_sig' => '',
        ],
        'actions' => [],    // chronological audit log
    ];
}

function emptySetRecord($setNo, $firstServe = 'A') {
    return [
        'set_no' => (int)$setNo,
        'start_time' => '',
        'end_time' => '',
        'first_serve' => $firstServe,
        'starting_a' => ['', '', '', '', '', ''], // Zones I..VI
        'starting_b' => ['', '', '', '', '', ''],
        'rotation_a' => ['', '', '', '', '', ''], // Current live zones I..VI
        'rotation_b' => ['', '', '', '', '', ''],
        'subs_a' => [],      // [{zone, out, in, score_a, score_b}]
        'subs_b' => [],
        'pairs_a' => [],     // [{starter, sub, active, closed, zone}] paired sub tracking (3->4->3)
        'pairs_b' => [],
        'libero_a' => null,  // {lib_no, replaced_player} active libero currently on court
        'libero_b' => null,
        'timeouts_a' => [],  // [{score_a, score_b}]
        'timeouts_b' => [],
        'challenges_a' => [], // [{score_a, score_b, result}]
        'challenges_b' => [],
        'rounds_a' => [],    // [{zone_idx, server, points:[1,2,...], ended_score:int}]
        'rounds_b' => [],
        'active_round_side' => $firstServe,
        'point_log' => [],   // [{side, score_a, score_b, server}]
    ];
}

function rotateClockwise($zones) {
    // Zones index 0..5 correspond to I, II, III, IV, V, VI
    // Standard volleyball rotation: II -> I, III -> II, IV -> III, V -> IV, VI -> V, I -> VI
    if (!is_array($zones) || count($zones) < 6) return $zones;
    return [$zones[1], $zones[2], $zones[3], $zones[4], $zones[5], $zones[0]];
}

function isJerseyLibero($roster, $jerseyNo) {
    foreach (($roster['players'] ?? []) as $rp) {
        if ((string)$rp['jersey_no'] === (string)$jerseyNo && strtoupper((string)$rp['position']) === 'L') {
            return true;
        }
    }
    return false;
}

function loadMatchEscorer($pdo, $id) {
    $stmt = $pdo->prepare("
        SELECT m.*,
            t.name AS tournament_name, t.province, t.venue AS tournament_venue,
            t.logo_left AS tournament_logo, t.logo_banner AS tournament_banner, t.logo_right AS tournament_logo_right,
            p.name AS phase_name, p.phase_type, p.category, p.division, p.best_of,
            ta.logo AS team_a_logo, ta.country AS team_a_country,
            ta.jersey_color_1 AS team_a_color, ta.jersey_color_2 AS team_a_color2, ta.jersey_color_3 AS team_a_color3,
            tb.logo AS team_b_logo, tb.country AS team_b_country,
            tb.jersey_color_1 AS team_b_color, tb.jersey_color_2 AS team_b_color2, tb.jersey_color_3 AS team_b_color3
        FROM matches m
        JOIN tournaments t ON t.id = m.tournament_id
        JOIN tournament_phases p ON p.id = m.phase_id
        LEFT JOIN teams ta ON ta.id = m.team_a_id
        LEFT JOIN teams tb ON tb.id = m.team_b_id
        WHERE m.id = ?
    ");
    $stmt->execute([$id]);
    $m = $stmt->fetch();
    if (!$m) return null;

    $m['set_scores'] = json_decode($m['set_scores_json'] ?: '[]', true);
    if (!is_array($m['set_scores'])) $m['set_scores'] = [];

    $escorer = json_decode($m['escorer_json'] ?: '', true);
    if (!is_array($escorer)) {
        $escorer = defaultEscorerData($m);
    }

    // Ensure current set entry exists
    $curSetKey = (string)max(1, (int)$m['current_set']);
    if (!isset($escorer['sets'][$curSetKey])) {
        $escorer['sets'][$curSetKey] = emptySetRecord((int)$curSetKey, $m['serving'] ?: 'A');
    }

    // Load rosters from MySQL
    $loadRoster = function ($teamId) use ($pdo) {
        if (!$teamId) return ['players' => [], 'officials' => []];
        $ps = $pdo->prepare("SELECT jersey_no, position, full_name, jersey_name, is_captain FROM team_players WHERE team_id = ? ORDER BY sort_order ASC, jersey_no ASC");
        $ps->execute([$teamId]);
        $os = $pdo->prepare("SELECT role, bench, full_name FROM team_officials WHERE team_id = ? ORDER BY sort_order ASC, id ASC");
        $os->execute([$teamId]);
        return ['players' => $ps->fetchAll(), 'officials' => $os->fetchAll()];
    };

    $m['roster_a'] = $loadRoster($m['team_a_id']);
    $m['roster_b'] = $loadRoster($m['team_b_id']);
    $m['escorer'] = $escorer;
    $m['rules'] = computeVolleySetState(
        $m['live_score_a'], $m['live_score_b'],
        $m['current_set'], $m['best_of'],
        $m['sets_won_a'], $m['sets_won_b'],
        $m['status']
    );
    return $m;
}

function saveEscorerState($pdo, $id, $escorer, $matchUpdates = []) {
    $fields = ['escorer_json = ?'];
    $params = [json_encode($escorer, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)];
    foreach ($matchUpdates as $col => $val) {
        $fields[] = "`$col` = ?";
        $params[] = $val;
    }
    $params[] = $id;
    $sql = "UPDATE matches SET " . implode(', ', $fields) . " WHERE id = ?";
    $pdo->prepare($sql)->execute($params);
}

try {
    $pdo = getDB();
    $action = $_REQUEST['action'] ?? 'load';
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET' && $action === 'load') {
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) jsonResponse(['ok' => false, 'message' => 'ID pertandingan tidak valid.'], 400);
        $m = loadMatchEscorer($pdo, $id);
        if (!$m) jsonResponse(['ok' => false, 'message' => 'Pertandingan tidak ditemukan.'], 404);
        unset($m['set_scores_json'], $m['escorer_json']);
        jsonResponse(['ok' => true, 'data' => $m]);
    }

    if ($method !== 'POST') {
        jsonResponse(['ok' => false, 'message' => 'Metode tidak valid.'], 405);
    }

    $input = readRequestJson();
    $id = (int)($input['id'] ?? 0);
    $m = loadMatchEscorer($pdo, $id);
    if (!$m) jsonResponse(['ok' => false, 'message' => 'Pertandingan tidak ditemukan.'], 404);

    $escorer = $m['escorer'];
    $curSetNo = max(1, (int)$m['current_set']);
    $curKey = (string)$curSetNo;
    $setRec = &$escorer['sets'][$curKey];

    // Allow editing meta / remarks / signatures even after finish, lock scoring & lineup ops!
    $scoringActions = ['save_lineup', 'assign_zone', 'rally', 'timeout', 'sub', 'challenge', 'change_serve', 'finish_set', 'finish_match', 'swap'];
    if (in_array($action, $scoringActions, true) && $m['status'] === 'finished') {
        jsonResponse(['ok' => false, 'message' => 'Pertandingan sudah SELESAI (terkunci) dan tidak dapat diubah lagi.'], 423);
    }

    switch ($action) {
        case 'save_meta':
            if (isset($input['meta']) && is_array($input['meta'])) {
                $escorer['meta'] = array_replace_recursive($escorer['meta'], $input['meta']);
            }
            saveEscorerState($pdo, $id, $escorer);
            break;

        case 'save_remarks':
            $escorer['remarks'] = cleanStr($input['remarks'] ?? '');
            saveEscorerState($pdo, $id, $escorer);
            break;

        case 'save_signature':
            $key = cleanStr($input['sig_key'] ?? '');
            $val = (string)($input['sig_data'] ?? '');
            if ($key !== '') {
                $escorer['approval'][$key] = $val;
            }
            saveEscorerState($pdo, $id, $escorer);
            break;

        case 'add_sanction':
            $escorer['sanctions'][] = [
                'set' => (int)($input['set'] ?? $curSetNo),
                'side' => ($input['side'] ?? 'A') === 'B' ? 'B' : 'A',
                'type' => strtoupper(cleanStr($input['type'] ?? 'W')),
                'player' => cleanStr($input['player'] ?? ''),
                'score' => $m['live_score_a'] . ':' . $m['live_score_b'],
                'note' => cleanStr($input['note'] ?? ''),
                'time' => date('H:i'),
            ];
            saveEscorerState($pdo, $id, $escorer);
            break;

        case 'delete_sanction':
            $idx = (int)($input['index'] ?? -1);
            if ($idx >= 0 && isset($escorer['sanctions'][$idx])) {
                array_splice($escorer['sanctions'], $idx, 1);
            }
            saveEscorerState($pdo, $id, $escorer);
            break;

        case 'toggle_improper':
            $side = (($input['side'] ?? 'A') === 'B') ? 'B' : 'A';
            $k = ($side === 'A') ? 'improper_a' : 'improper_b';
            $escorer[$k] = !empty($escorer[$k]) ? 0 : 1;
            saveEscorerState($pdo, $id, $escorer);
            break;

        case 'save_lineup':
            $lineA = array_slice(array_pad(array_map('trim', $input['starting_a'] ?? []), 6, ''), 0, 6);
            $lineB = array_slice(array_pad(array_map('trim', $input['starting_b'] ?? []), 6, ''), 0, 6);
            $seenA = [];
            foreach ($lineA as $jn) {
                if ($jn === '') continue;
                if (isJerseyLibero($m['roster_a'], $jn)) {
                    jsonResponse(['ok' => false, 'message' => "Aturan Libero (FIVB 19.3): Libero #{$jn} tim A tidak boleh menjadi Starting Line-Up!"], 422);
                }
                if (isset($seenA[$jn])) {
                    jsonResponse(['ok' => false, 'message' => "Aturan FIVB 7.3: Nomor #{$jn} tim A duplikat di Starting Line-Up! Wajib 6 pemain berbeda."], 422);
                }
                $seenA[$jn] = true;
            }
            $seenB = [];
            foreach ($lineB as $jn) {
                if ($jn === '') continue;
                if (isJerseyLibero($m['roster_b'], $jn)) {
                    jsonResponse(['ok' => false, 'message' => "Aturan Libero (FIVB 19.3): Libero #{$jn} tim B tidak boleh menjadi Starting Line-Up!"], 422);
                }
                if (isset($seenB[$jn])) {
                    jsonResponse(['ok' => false, 'message' => "Aturan FIVB 7.3: Nomor #{$jn} tim B duplikat di Starting Line-Up! Wajib 6 pemain berbeda."], 422);
                }
                $seenB[$jn] = true;
            }
            $firstServe = (($input['first_serve'] ?? $m['serving']) === 'B') ? 'B' : 'A';
            $setRec['starting_a'] = $lineA;
            $setRec['starting_b'] = $lineB;
            $setRec['rotation_a'] = $lineA;
            $setRec['rotation_b'] = $lineB;
            $setRec['libero_a'] = null;
            $setRec['libero_b'] = null;
            $setRec['first_serve'] = $firstServe;
            $setRec['active_round_side'] = $firstServe;
            saveEscorerState($pdo, $id, $escorer, ['serving' => $firstServe]);
            syncLiveScoreJson();
            break;

        case 'assign_zone':
            // Drag & drop directly onto a court zone:
            // - Libero can NEVER be placed in Starting Line-Up (starting_a/b)!
            // - Once all 6 regular starters are filled (even at 0-0!), Libero may replace any back-row zone (I, V, VI)
            //   while keeping the original starter recorded in starting_a/b!
            // - Regular players update starting line-up at 0-0, or enforce FIVB Rule 15.6 (max 6 paired subs) during play!
            $side = (($input['side'] ?? 'A') === 'B') ? 'B' : 'A';
            $zone = max(0, min(5, (int)($input['zone'] ?? 0)));
            $pNum = cleanStr($input['player'] ?? '');
            if ($pNum === '') jsonResponse(['ok' => false, 'message' => 'Nomor pemain kosong.'], 422);

            $startKey = ($side === 'A') ? 'starting_a' : 'starting_b';
            $rotKey = ($side === 'A') ? 'rotation_a' : 'rotation_b';
            $libKey = ($side === 'A') ? 'libero_a' : 'libero_b';
            $roster = ($side === 'A') ? $m['roster_a'] : $m['roster_b'];
            $isLibero = isJerseyLibero($roster, $pNum);
            $old = (string)($setRec[$rotKey][$zone] ?? '');
            $oldIsLibero = ($old !== '') && isJerseyLibero($roster, $old);

            $allFilled = true;
            foreach ($setRec[$rotKey] as $zv) {
                if (trim((string)$zv) === '') { $allFilled = false; break; }
            }
            $setStarted = ((int)$m['live_score_a'] > 0 || (int)$m['live_score_b'] > 0);

            // Case 1: Dragging a Libero onto the court (FIVB Rule 19.3)
            // Strictly forbidden in Starting Line-Up; allowed anytime in back row (I, V, VI) once 6 regulars are set!
            if ($isLibero) {
                if (!$allFilled || $old === '') {
                    jsonResponse(['ok' => false, 'message' => "Aturan Libero (FIVB 19.3): Libero #{$pNum} tidak boleh masuk sebagai Starting Line-Up! Lengkapi 6 pemain reguler terlebih dahulu."], 422);
                }
                if (in_array($zone, [1, 2, 3], true)) {
                    jsonResponse(['ok' => false, 'message' => "Aturan Libero (FIVB 19.3): Libero #{$pNum} hanya boleh menggantikan pemain baris belakang (Zone I, V, atau VI)!"], 422);
                }
                // Check if another Libero is already on court in a different zone
                foreach ($setRec[$rotKey] as $zi => $zv) {
                    if ($zi !== $zone && $zv !== '' && isJerseyLibero($roster, $zv)) {
                        jsonResponse(['ok' => false, 'message' => "Aturan Libero (FIVB 19.3): Hanya boleh 1 Libero di lapangan (#{$zv} sudah di Zone " . ($zi + 1) . ")."], 422);
                    }
                }
                if ($oldIsLibero) {
                    $orig = $setRec[$libKey]['replaced_player'] ?? '';
                    $setRec[$libKey] = ['lib_no' => $pNum, 'replaced_player' => $orig];
                    $setRec[$rotKey][$zone] = $pNum;
                    $escorer['actions'][] = [
                        'time' => date('H:i:s'), 'set' => $curSetNo, 'type' => 'LIB', 'side' => $side,
                        'text' => "Libero Swap {$side}: #L{$old} ⇄ #L{$pNum} (Zone " . ($zone + 1) . ")",
                    ];
                } else {
                    // Replace back-row regular player on rotation_a/b ONLY (starting_a/b stays untouched!)
                    $setRec[$libKey] = ['lib_no' => $pNum, 'replaced_player' => $old];
                    $setRec[$rotKey][$zone] = $pNum;
                    $escorer['actions'][] = [
                        'time' => date('H:i:s'), 'set' => $curSetNo, 'type' => 'LIB', 'side' => $side,
                        'text' => "Libero IN {$side}: #{$old} ⇄ #L{$pNum} (Zone " . ($zone + 1) . ")",
                    ];
                }
                saveEscorerState($pdo, $id, $escorer);
                break;
            }

            // Case 2: Regular player replacing a Libero currently on court -> MUST be original replaced_player!
            if ($oldIsLibero) {
                $expected = (string)($setRec[$libKey]['replaced_player'] ?? '');
                if ($expected !== '' && $pNum !== $expected) {
                    jsonResponse(['ok' => false, 'message' => "Aturan Libero (FIVB 19.3): Libero #{$old} hanya boleh digantikan kembali oleh pemain yang sebelumnya ia gantikan (#{$expected})!"], 422);
                }
                $setRec[$rotKey][$zone] = $pNum;
                $setRec[$libKey] = null;
                $escorer['actions'][] = [
                    'time' => date('H:i:s'), 'set' => $curSetNo, 'type' => 'LIB', 'side' => $side,
                    'text' => "Libero OUT {$side}: #L{$old} → #{$pNum} (Zone " . ($zone + 1) . ")",
                ];
                saveEscorerState($pdo, $id, $escorer);
                break;
            }

            // Case 3: Before first point (or empty slot), update Starting Line-Up with non-Libero regular player
            if (!$setStarted || $old === '') {
                foreach ($setRec[$startKey] as $zi => $zv) {
                    if ((string)$zv === (string)$pNum) $setRec[$startKey][$zi] = '';
                }
                foreach ($setRec[$rotKey] as $zi => $zv) {
                    if ((string)$zv === (string)$pNum) $setRec[$rotKey][$zi] = '';
                }
                $setRec[$startKey][$zone] = $pNum;
                $setRec[$rotKey][$zone] = $pNum;
                saveEscorerState($pdo, $id, $escorer);
                break;
            }

            // Case 4: Regular substitution during play — fall through to official FIVB Rule 15.6!
            $input['player_in'] = $pNum;
            $input['zone'] = $zone;
            $input['side'] = $side;
            goto handle_sub_logic;

        case 'change_serve':
            $side = (($input['side'] ?? 'A') === 'B') ? 'B' : 'A';
            $setRec['active_round_side'] = $side;
            saveEscorerState($pdo, $id, $escorer, ['serving' => $side]);
            syncLiveScoreJson();
            break;

        case 'swap':
            $newSwap = $m['swapped'] ? 0 : 1;
            saveEscorerState($pdo, $id, $escorer, ['swapped' => $newSwap]);
            syncLiveScoreJson();
            break;

        case 'rally':
            $side = (($input['side'] ?? 'A') === 'B') ? 'B' : 'A';
            $scoreA = (int)$m['live_score_a'];
            $scoreB = (int)$m['live_score_b'];
            $prevServing = $m['serving'] ?: 'A';
            $startedAt = $m['match_started_at'];
            $status = $m['status'] === 'scheduled' ? 'live' : $m['status'];

            if ($scoreA === 0 && $scoreB === 0 && !$setRec['start_time']) {
                $setRec['start_time'] = date('H:i');
            }

            if ($side === 'A') $scoreA++; else $scoreB++;

            // Start match timer strictly once score is no longer 0 - 0
            if (!$startedAt && ($scoreA > 0 || $scoreB > 0)) {
                $startedAt = date('Y-m-d H:i:s');
            }

            // Record rotation on side-out + FIVB Rule 19.3 auto-exit if Libero rotates to front row (Zone IV = idx 3)!
            $sideOut = ($prevServing !== $side);
            if ($sideOut) {
                $rotKeyS = ($side === 'A') ? 'rotation_a' : 'rotation_b';
                $libKeyS = ($side === 'A') ? 'libero_a' : 'libero_b';
                $rostS = ($side === 'A') ? $m['roster_a'] : $m['roster_b'];
                $setRec[$rotKeyS] = rotateClockwise($setRec[$rotKeyS]);

                $z4Val = (string)($setRec[$rotKeyS][3] ?? '');
                if ($z4Val !== '' && isJerseyLibero($rostS, $z4Val)) {
                    $origBack = (string)($setRec[$libKeyS]['replaced_player'] ?? '');
                    if ($origBack !== '') {
                        $setRec[$rotKeyS][3] = $origBack;
                        $setRec[$libKeyS] = null;
                        $escorer['actions'][] = [
                            'time' => date('H:i:s'), 'set' => $curSetNo, 'type' => 'LIB', 'side' => $side,
                            'text' => "Auto Libero OUT {$side} (rotasi ke Zone IV depan): #L{$z4Val} → #{$origBack}",
                        ];
                    }
                }
                // Close previous team's service round
                $prevRoundsKey = ($prevServing === 'A') ? 'rounds_a' : 'rounds_b';
                $pScore = ($prevServing === 'A') ? $scoreA : $scoreB;
                if (!empty($setRec[$prevRoundsKey])) {
                    $lastIdx = count($setRec[$prevRoundsKey]) - 1;
                    if (!isset($setRec[$prevRoundsKey][$lastIdx]['ended'])) {
                        $setRec[$prevRoundsKey][$lastIdx]['ended'] = $pScore;
                    }
                }
            }

            // Append point into active team's service round
            $roundsKey = ($side === 'A') ? 'rounds_a' : 'rounds_b';
            $myScore = ($side === 'A') ? $scoreA : $scoreB;
            $myServer = ($side === 'A') ? ($setRec['rotation_a'][0] ?? '') : ($setRec['rotation_b'][0] ?? '');

            $openRound = false;
            if (!empty($setRec[$roundsKey])) {
                $last = &$setRec[$roundsKey][count($setRec[$roundsKey]) - 1];
                if (!isset($last['ended']) && !$sideOut) {
                    $last['points'][] = $myScore;
                    $openRound = true;
                }
                unset($last);
            }
            if (!$openRound) {
                $setRec[$roundsKey][] = [
                    'server' => $myServer,
                    'points' => [$myScore],
                ];
            }

            $setRec['active_round_side'] = $side;
            $setRec['point_log'][] = [
                'side' => $side,
                'score_a' => $scoreA,
                'score_b' => $scoreB,
                'server' => $myServer,
                'side_out' => $sideOut,
                'time' => date('H:i:s'),
            ];
            $escorer['actions'][] = [
                'time' => date('H:i:s'),
                'set' => $curSetNo,
                'type' => 'POINT',
                'side' => $side,
                'text' => "Point {$side} ({$scoreA}-{$scoreB})" . ($sideOut ? ' [Side-Out & Rotate]' : ''),
            ];

            saveEscorerState($pdo, $id, $escorer, [
                'live_score_a' => $scoreA,
                'live_score_b' => $scoreB,
                'serving' => $side,
                'status' => $status,
                'match_started_at' => $startedAt,
            ]);
            syncLiveScoreJson();
            break;

        case 'timeout':
            $side = (($input['side'] ?? 'A') === 'B') ? 'B' : 'A';
            $toKey = ($side === 'A') ? 'timeouts_a' : 'timeouts_b';
            $col = ($side === 'A') ? 'timeouts_a' : 'timeouts_b';
            if (count($setRec[$toKey]) >= 2) {
                jsonResponse(['ok' => false, 'message' => "Time-Out tim {$side} sudah maksimal 2x di Set {$curSetNo}."], 422);
            }
            $setRec[$toKey][] = [
                'score_a' => (int)$m['live_score_a'],
                'score_b' => (int)$m['live_score_b'],
                'time' => date('H:i'),
            ];
            $escorer['actions'][] = [
                'time' => date('H:i:s'),
                'set' => $curSetNo,
                'type' => 'TO',
                'side' => $side,
                'text' => "Time-Out {$side} pada {$m['live_score_a']}:{$m['live_score_b']}",
            ];
            saveEscorerState($pdo, $id, $escorer, [$col => count($setRec[$toKey])]);
            syncLiveScoreJson();
            break;

        case 'sub':
        handle_sub_logic:
            $side = (($input['side'] ?? 'A') === 'B') ? 'B' : 'A';
            $zone = max(0, min(5, (int)($input['zone'] ?? 0)));
            $playerIn = cleanStr($input['player_in'] ?? '');
            $subKey = ($side === 'A') ? 'subs_a' : 'subs_b';
            $pairKey = ($side === 'A') ? 'pairs_a' : 'pairs_b';
            $rotKey = ($side === 'A') ? 'rotation_a' : 'rotation_b';
            $col = ($side === 'A') ? 'sub_a' : 'sub_b';
            if (!isset($setRec[$pairKey]) || !is_array($setRec[$pairKey])) {
                $setRec[$pairKey] = [];
            }

            $rosterSub = ($side === 'A') ? $m['roster_a'] : $m['roster_b'];
            if ($playerIn === '') jsonResponse(['ok' => false, 'message' => 'Pilih pemain pengganti.'], 422);
            if (isJerseyLibero($rosterSub, $playerIn)) {
                jsonResponse(['ok' => false, 'message' => "Aturan Libero (FIVB 19.3): Libero #{$playerIn} tidak boleh masuk lewat substitusi reguler!"], 422);
            }
            if (count($setRec[$subKey]) >= 8) {
                jsonResponse(['ok' => false, 'message' => "Maksimum pergantian pemain tim {$side} adalah 8x per set."], 422);
            }

            $playerOut = (string)($setRec[$rotKey][$zone] ?? '');
            if ($playerOut === '') {
                jsonResponse(['ok' => false, 'message' => 'Posisi lapangan kosong. Isi Line-Up terlebih dahulu.'], 422);
            }
            if (isJerseyLibero($rosterSub, $playerOut)) {
                jsonResponse(['ok' => false, 'message' => "Aturan Libero (FIVB 19.3): Libero #{$playerOut} hanya dapat digantikan kembali oleh pemain yang sebelumnya digantikannya."], 422);
            }
            if ($playerOut === $playerIn) {
                jsonResponse(['ok' => false, 'message' => "Pemain #{$playerIn} sudah berada di posisi tersebut."], 422);
            }

            // Check if playerIn is already on court in another zone
            foreach ($setRec[$rotKey] as $zi => $zv) {
                if ((string)$zv === (string)$playerIn && $zi !== $zone) {
                    jsonResponse(['ok' => false, 'message' => "Pemain #{$playerIn} sudah berada di lapangan (Zone " . ($zi + 1) . ")."], 422);
                }
            }

            // === OFFICIAL PAIRED SUBSTITUTION RULE (e.g. 3 -> 4 -> 3) ===
            // Rule A: If playerIn or playerOut is in a CLOSED pair, block completely!
            foreach ($setRec[$pairKey] as $pr) {
                if (!empty($pr['closed'])) {
                    if ((string)$pr['sub'] === $playerIn) {
                        jsonResponse(['ok' => false, 'message' => "Pemain #{$playerIn} sudah selesai berpasangan ({$pr['starter']}→{$pr['sub']}→{$pr['starter']}) dan tidak boleh bermain lagi di Set {$curSetNo}."], 422);
                    }
                    if ((string)$pr['starter'] === $playerOut) {
                        jsonResponse(['ok' => false, 'message' => "Pemain #{$playerOut} sudah selesai berpasangan ({$pr['starter']}→{$pr['sub']}→{$pr['starter']}) dan tidak dapat diganti lagi di Set {$curSetNo}."], 422);
                    }
                }
            }

            // Rule B: If playerOut is currently part of an OPEN pair (starter was replaced by sub, now sub is going out),
            // then ONLY its original starter partner can replace it!
            $matchedOpenIdx = null;
            foreach ($setRec[$pairKey] as $pi => $pr) {
                if (empty($pr['closed']) && (string)$pr['sub'] === $playerOut) {
                    if ((string)$pr['starter'] !== $playerIn) {
                        jsonResponse(['ok' => false, 'message' => "Aturan Pasangan: Pemain #{$playerOut} hanya boleh diganti kembali oleh pasangannya (#{$pr['starter']}) di Set {$curSetNo}!"], 422);
                    }
                    $matchedOpenIdx = $pi;
                    break;
                }
            }

            // Rule C: If playerIn is already paired as starter/sub in another OPEN pair, cannot pair with someone else!
            if ($matchedOpenIdx === null) {
                foreach ($setRec[$pairKey] as $pr) {
                    if (empty($pr['closed']) && ((string)$pr['starter'] === $playerIn || (string)$pr['sub'] === $playerIn)) {
                        jsonResponse(['ok' => false, 'message' => "Aturan Pasangan: Pemain #{$playerIn} sedang terikat pasangan ({$pr['starter']}⇄{$pr['sub']}) di Set {$curSetNo}."], 422);
                    }
                }
            }

            // Apply substitution & update pair ledger
            if ($matchedOpenIdx !== null) {
                $setRec[$pairKey][$matchedOpenIdx]['active'] = $playerIn;
                $setRec[$pairKey][$matchedOpenIdx]['closed'] = true;
                $pairLabel = " (Pasangan {$playerIn}⇄{$playerOut} selesai — #{$playerOut} terkunci di Set {$curSetNo})";
            } else {
                $setRec[$pairKey][] = [
                    'starter' => $playerOut,
                    'sub' => $playerIn,
                    'active' => $playerIn,
                    'closed' => false,
                    'zone' => $zone + 1,
                ];
                $pairLabel = " (Pasangan {$playerOut}⇄{$playerIn})";
            }

            $setRec[$rotKey][$zone] = $playerIn;
            $setRec[$subKey][] = [
                'zone' => $zone + 1,
                'out' => $playerOut,
                'in' => $playerIn,
                'score_a' => (int)$m['live_score_a'],
                'score_b' => (int)$m['live_score_b'],
            ];
            $escorer['actions'][] = [
                'time' => date('H:i:s'),
                'set' => $curSetNo,
                'type' => 'SUB',
                'side' => $side,
                'text' => "Sub {$side}: #{$playerOut} → #{$playerIn} (Zone " . ($zone + 1) . ") pada {$m['live_score_a']}:{$m['live_score_b']}{$pairLabel}",
            ];
            saveEscorerState($pdo, $id, $escorer, [$col => count($setRec[$subKey])]);
            syncLiveScoreJson();
            break;

        case 'challenge':
            $side = (($input['side'] ?? 'A') === 'B') ? 'B' : 'A';
            $chKey = ($side === 'A') ? 'challenges_a' : 'challenges_b';
            $col = ($side === 'A') ? 'vc_a' : 'vc_b';
            $result = cleanStr($input['result'] ?? 'USED');
            $setRec[$chKey][] = [
                'score_a' => (int)$m['live_score_a'],
                'score_b' => (int)$m['live_score_b'],
                'result' => $result,
            ];
            $escorer['actions'][] = [
                'time' => date('H:i:s'),
                'set' => $curSetNo,
                'type' => 'CHAL',
                'side' => $side,
                'text' => "Challenge {$side} ({$result}) pada {$m['live_score_a']}:{$m['live_score_b']}",
            ];
            saveEscorerState($pdo, $id, $escorer, [$col => count($setRec[$chKey])]);
            syncLiveScoreJson();
            break;

        case 'finish_set':
            $bestOf = (int)$m['best_of'];
            $winsNeeded = ($bestOf === 5) ? 3 : 2;
            $sA = (int)$m['live_score_a'];
            $sB = (int)$m['live_score_b'];
            $rule = computeVolleySetState($sA, $sB, $curSetNo, $bestOf, $m['sets_won_a'], $m['sets_won_b'], 'live');
            if (!$rule['set_complete'] && empty($input['force'])) {
                jsonResponse([
                    'ok' => false,
                    'needs_confirm' => true,
                    'message' => $rule['is_deuce']
                        ? "Sedang DEUCE ({$sA}-{$sB})! Wajib unggul minimal 2 poin."
                        : "Belum mencapai target {$rule['target']} poin & unggul 2 poin.",
                ], 422);
            }

            $setRec['end_time'] = date('H:i');
            $setsArr = $m['set_scores'];
            $setsArr[] = ['a' => $sA, 'b' => $sB];
            $wonA = (int)$m['sets_won_a'];
            $wonB = (int)$m['sets_won_b'];
            if ($sA > $sB) $wonA++; elseif ($sB > $sA) $wonB++;

            $status = 'live';
            $winnerSide = null;
            $nextSet = $curSetNo;
            $updates = [
                'set_scores_json' => json_encode($setsArr),
                'sets_won_a' => $wonA,
                'sets_won_b' => $wonB,
            ];

            if ($wonA >= $winsNeeded || $wonB >= $winsNeeded) {
                $status = 'finished';
                $winnerSide = ($wonA >= $winsNeeded) ? 'A' : 'B';
                $updates['status'] = $status;
                $updates['winner_side'] = $winnerSide;
            } else {
                $nextSet = count($setsArr) + 1;
                $updates['current_set'] = $nextSet;
                $updates['live_score_a'] = 0;
                $updates['live_score_b'] = 0;
                $updates['timeouts_a'] = 0;
                $updates['timeouts_b'] = 0;
                $updates['sub_a'] = 0;
                $updates['sub_b'] = 0;
                $updates['swapped'] = $m['swapped'] ? 0 : 1;
                $escorer['sets'][(string)$nextSet] = emptySetRecord($nextSet, $m['serving'] ?: 'A');
            }

            $escorer['actions'][] = [
                'time' => date('H:i:s'),
                'set' => $curSetNo,
                'type' => 'END_SET',
                'side' => ($sA > $sB ? 'A' : 'B'),
                'text' => "Set {$curSetNo} Selesai ({$sA}-{$sB})",
            ];
            saveEscorerState($pdo, $id, $escorer, $updates);
            if ($m['phase_type'] === 'knockout' && $status === 'finished') {
                advanceKnockoutWinner($pdo, $id);
            }
            syncTournamentsJson();
            syncLiveScoreJson();
            break;

        default:
            jsonResponse(['ok' => false, 'message' => 'Aksi e-Scorer tidak dikenali.'], 400);
    }

    unset($setRec);
    $fresh = loadMatchEscorer($pdo, $id);
    unset($fresh['set_scores_json'], $fresh['escorer_json']);
    jsonResponse(['ok' => true, 'data' => $fresh]);
} catch (Exception $e) {
    jsonResponse(['ok' => false, 'message' => $e->getMessage()], 500);
}
