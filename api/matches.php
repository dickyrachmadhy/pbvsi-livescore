<?php
/**
 * Matches & Live Score Operator API
 * Supports:
 *   - GET list (for operator match selector)
 *   - GET detail (single match)
 *   - POST update_schedule (match_datetime, venue)
 *   - POST save_scores (inline set score editor from Pool/Knockout schedule)
 *   - POST live_action (start_live, score_add, score_sub, set_serve, timeout, swap, finish_set, finish_match, undo, reset_live)
 */
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/sync.php';

function fetchMatchFull($pdo, $id) {
    $stmt = $pdo->prepare("
        SELECT m.*,
            t.name AS tournament_name, t.province, t.logo_left AS tournament_logo, t.venue AS tournament_venue,
            p.name AS phase_name, p.phase_type, p.category, p.division, p.best_of,
            ta.logo AS team_a_logo, ta.jersey_color_1 AS team_a_color,
            tb.logo AS team_b_logo, tb.jersey_color_1 AS team_b_color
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
    $m['rules'] = computeVolleySetState(
        $m['live_score_a'], $m['live_score_b'],
        $m['current_set'], $m['best_of'],
        $m['sets_won_a'], $m['sets_won_b'],
        $m['status']
    );
    return $m;
}

function saveUndoSnapshot($pdo, $match, $actionType) {
    $snapshot = [
        'sets_won_a' => (int)$match['sets_won_a'],
        'sets_won_b' => (int)$match['sets_won_b'],
        'set_scores_json' => $match['set_scores_json'] ?: '[]',
        'current_set' => (int)$match['current_set'],
        'live_score_a' => (int)$match['live_score_a'],
        'live_score_b' => (int)$match['live_score_b'],
        'serving' => $match['serving'],
        'timeouts_a' => (int)$match['timeouts_a'],
        'timeouts_b' => (int)$match['timeouts_b'],
        'vc_a' => (int)($match['vc_a'] ?? 0),
        'vc_b' => (int)($match['vc_b'] ?? 0),
        'sub_a' => (int)($match['sub_a'] ?? 0),
        'sub_b' => (int)($match['sub_b'] ?? 0),
        'foul_a' => (int)($match['foul_a'] ?? 0),
        'foul_b' => (int)($match['foul_b'] ?? 0),
        'match_started_at' => $match['match_started_at'] ?? null,
        'swapped' => (int)$match['swapped'],
        'status' => $match['status'],
        'winner_side' => $match['winner_side'],
    ];
    $stmt = $pdo->prepare("INSERT INTO live_history (match_id, action_type, prev_state_json) VALUES (?, ?, ?)");
    $stmt->execute([$match['id'], $actionType, json_encode($snapshot)]);

    // Keep only last 40 history records per match to stay tiny
    $pdo->prepare("DELETE FROM live_history WHERE match_id = ? AND id NOT IN (
        SELECT id FROM (SELECT id FROM live_history WHERE match_id = ? ORDER BY id DESC LIMIT 40) x
    )")->execute([$match['id'], $match['id']]);
}

try {
    $pdo = getDB();
    $action = $_REQUEST['action'] ?? '';
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET' && ($action === '' || $action === 'list')) {
        $tournamentId = (int)($_GET['tournament_id'] ?? 0);
        $sql = "
            SELECT m.id, m.tournament_id, m.phase_id, m.match_no, m.round_name, m.match_datetime, m.venue,
                m.team_a_name, m.team_a_code, m.team_b_name, m.team_b_code,
                m.sets_won_a, m.sets_won_b, m.set_scores_json, m.live_score_a, m.live_score_b, m.current_set, m.status, m.winner_side,
                t.name AS tournament_name, t.province AS tournament_province, t.venue AS tournament_venue,
                t.start_date AS tournament_start, t.end_date AS tournament_end, t.division AS tournament_division,
                t.logo_left AS tournament_logo, t.status AS tournament_status,
                p.category, p.division, p.best_of, p.phase_type,
                ta.logo AS team_a_logo, tb.logo AS team_b_logo
            FROM matches m
            JOIN tournaments t ON t.id = m.tournament_id
            JOIN tournament_phases p ON p.id = m.phase_id
            LEFT JOIN teams ta ON ta.id = m.team_a_id
            LEFT JOIN teams tb ON tb.id = m.team_b_id
        ";
        $params = [];
        if ($tournamentId > 0) {
            $sql .= " WHERE m.tournament_id = ?";
            $params[] = $tournamentId;
        }
        $sql .= " ORDER BY t.start_date DESC, t.id DESC, FIELD(m.status,'live','scheduled','finished'), m.match_datetime ASC, m.match_no ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            $r['set_scores'] = json_decode($r['set_scores_json'] ?: '[]', true);
            if (!is_array($r['set_scores'])) $r['set_scores'] = [];
            unset($r['set_scores_json']);
        }
        unset($r);
        jsonResponse(['ok' => true, 'data' => $rows]);
    }

    if ($method === 'GET' && $action === 'detail') {
        $id = (int)($_GET['id'] ?? 0);
        $match = fetchMatchFull($pdo, $id);
        if (!$match) {
            jsonResponse(['ok' => false, 'message' => 'Pertandingan tidak ditemukan.'], 404);
        }
        unset($match['set_scores_json']);
        jsonResponse(['ok' => true, 'data' => $match]);
    }

    if ($method === 'POST' && $action === 'update_schedule') {
        $data = readRequestJson() ?: $_POST;
        $id = (int)($data['id'] ?? 0);
        $dt = cleanStr($data['match_datetime'] ?? '');
        $venue = cleanStr($data['venue'] ?? '');
        if ($id <= 0) {
            jsonResponse(['ok' => false, 'message' => 'ID pertandingan tidak valid.'], 400);
        }
        $chkStmt = $pdo->prepare("SELECT status FROM matches WHERE id = ?");
        $chkStmt->execute([$id]);
        $curSt = $chkStmt->fetchColumn();
        if ($curSt === false) {
            jsonResponse(['ok' => false, 'message' => 'Pertandingan tidak ditemukan.'], 404);
        }
        if ($curSt === 'finished') {
            jsonResponse(['ok' => false, 'message' => 'Pertandingan sudah SELESAI (terkunci). Jadwal tidak dapat diubah lagi.'], 423);
        }
        $formattedDt = null;
        if ($dt !== '') {
            $ts = strtotime(str_replace('T', ' ', $dt));
            if ($ts) $formattedDt = date('Y-m-d H:i:s', $ts);
        }
        $stmt = $pdo->prepare("UPDATE matches SET match_datetime = ?, venue = ? WHERE id = ?");
        $stmt->execute([$formattedDt, $venue, $id]);
        syncTournamentsJson();
        syncLiveScoreJson();
        jsonResponse(['ok' => true, 'message' => 'Jadwal pertandingan diperbarui.']);
    }

    if ($method === 'POST' && $action === 'save_scores') {
        $data = readRequestJson() ?: $_POST;
        $id = (int)($data['id'] ?? 0);
        $setsInput = $data['sets'] ?? [];
        if ($id <= 0) {
            jsonResponse(['ok' => false, 'message' => 'ID pertandingan tidak valid.'], 400);
        }
        $match = fetchMatchFull($pdo, $id);
        if (!$match) {
            jsonResponse(['ok' => false, 'message' => 'Pertandingan tidak ditemukan.'], 404);
        }
        if ($match['status'] === 'finished') {
            jsonResponse(['ok' => false, 'message' => 'Pertandingan sudah SELESAI (terkunci) dan skor tidak dapat diubah lagi.'], 423);
        }

        $bestOf = (int)$match['best_of'];
        $winsNeeded = ($bestOf === 5) ? 3 : 2;
        $cleanSets = [];
        $wonA = 0;
        $wonB = 0;

        foreach ($setsInput as $s) {
            $a = max(0, (int)($s['a'] ?? 0));
            $b = max(0, (int)($s['b'] ?? 0));
            if ($a === 0 && $b === 0) continue;
            $cleanSets[] = ['a' => $a, 'b' => $b];
            if ($a > $b) $wonA++;
            elseif ($b > $a) $wonB++;
        }

        $winnerSide = null;
        $status = 'scheduled';
        $lastA = 0;
        $lastB = 0;
        if (!empty($cleanSets)) {
            $last = end($cleanSets);
            $lastA = $last['a'];
            $lastB = $last['b'];
            if ($wonA >= $winsNeeded) {
                $status = 'finished';
                $winnerSide = 'A';
            } elseif ($wonB >= $winsNeeded) {
                $status = 'finished';
                $winnerSide = 'B';
            } else {
                $status = 'live';
            }
        }

        $currentSet = max(1, count($cleanSets));
        $upd = $pdo->prepare("UPDATE matches SET
            sets_won_a=?, sets_won_b=?, set_scores_json=?, current_set=?,
            live_score_a=?, live_score_b=?, status=?, winner_side=?
            WHERE id=?");
        $upd->execute([
            $wonA, $wonB, json_encode($cleanSets), $currentSet,
            $lastA, $lastB, $status, $winnerSide, $id
        ]);

        if ($match['phase_type'] === 'knockout') {
            advanceKnockoutWinner($pdo, $id);
        }

        syncTournamentsJson();
        syncLiveScoreJson();
        jsonResponse([
            'ok' => true,
            'message' => 'Skor pertandingan berhasil disimpan & klasemen otomatis diperbarui!',
            'status' => $status,
            'sets_won_a' => $wonA,
            'sets_won_b' => $wonB,
        ]);
    }

    if ($method === 'POST' && $action === 'live_action') {
        $data = readRequestJson() ?: $_POST;
        $id = (int)($data['id'] ?? 0);
        $op = cleanStr($data['op'] ?? '');
        $side = strtoupper(cleanStr($data['side'] ?? 'A'));
        if (!in_array($side, ['A', 'B'], true)) $side = 'A';

        $match = fetchMatchFull($pdo, $id);
        if (!$match) {
            jsonResponse(['ok' => false, 'message' => 'Pertandingan tidak ditemukan.'], 404);
        }
        if ($match['status'] === 'finished') {
            jsonResponse(['ok' => false, 'message' => 'Pertandingan sudah SELESAI (terkunci) dan tidak dapat diubah lagi.'], 423);
        }

        $bestOf = (int)$match['best_of'];
        $winsNeeded = ($bestOf === 5) ? 3 : 2;
        $sets = json_decode($match['set_scores_json'] ?: '[]', true);
        if (!is_array($sets)) $sets = [];

        $setsWonA = (int)$match['sets_won_a'];
        $setsWonB = (int)$match['sets_won_b'];
        $currentSet = max(1, (int)$match['current_set']);
        $scoreA = (int)$match['live_score_a'];
        $scoreB = (int)$match['live_score_b'];
        $serving = $match['serving'] ?: 'A';
        $toA = (int)$match['timeouts_a'];
        $toB = (int)$match['timeouts_b'];
        $vcA = (int)($match['vc_a'] ?? 0);
        $vcB = (int)($match['vc_b'] ?? 0);
        $subA = (int)($match['sub_a'] ?? 0);
        $subB = (int)($match['sub_b'] ?? 0);
        $foulA = (int)($match['foul_a'] ?? 0);
        $foulB = (int)($match['foul_b'] ?? 0);
        $startedAt = $match['match_started_at'] ?? null;
        $swapped = (int)$match['swapped'];
        $status = $match['status'];
        $winnerSide = $match['winner_side'];

        if ($op === 'undo') {
            $hStmt = $pdo->prepare("SELECT * FROM live_history WHERE match_id = ? ORDER BY id DESC LIMIT 1");
            $hStmt->execute([$id]);
            $hist = $hStmt->fetch();
            if (!$hist) {
                jsonResponse(['ok' => false, 'message' => 'Tidak ada aksi untuk di-undo.'], 400);
            }
            $prev = json_decode($hist['prev_state_json'], true);
            $upd = $pdo->prepare("UPDATE matches SET
                sets_won_a=?, sets_won_b=?, set_scores_json=?, current_set=?,
                live_score_a=?, live_score_b=?, serving=?, timeouts_a=?, timeouts_b=?,
                vc_a=?, vc_b=?, sub_a=?, sub_b=?, foul_a=?, foul_b=?, match_started_at=?,
                swapped=?, status=?, winner_side=?
                WHERE id=?");
            $upd->execute([
                $prev['sets_won_a'], $prev['sets_won_b'], $prev['set_scores_json'], $prev['current_set'],
                $prev['live_score_a'], $prev['live_score_b'], $prev['serving'], $prev['timeouts_a'], $prev['timeouts_b'],
                $prev['vc_a'] ?? 0, $prev['vc_b'] ?? 0, $prev['sub_a'] ?? 0, $prev['sub_b'] ?? 0,
                $prev['foul_a'] ?? 0, $prev['foul_b'] ?? 0,
                array_key_exists('match_started_at', $prev) ? $prev['match_started_at'] : null,
                $prev['swapped'], $prev['status'], $prev['winner_side'], $id
            ]);
            $pdo->prepare("DELETE FROM live_history WHERE id = ?")->execute([$hist['id']]);
            syncLiveScoreJson();
            $fresh = fetchMatchFull($pdo, $id);
            unset($fresh['set_scores_json']);
            jsonResponse(['ok' => true, 'message' => 'Aksi dibatalkan (Undo).', 'data' => $fresh]);
        }

        saveUndoSnapshot($pdo, $match, $op);

        $syncTournamentsToo = false;

        switch ($op) {
            case 'start_live':
                $status = 'live';
                $winnerSide = null;
                // Timer only starts once score is no longer 0 - 0
                if ($scoreA === 0 && $scoreB === 0 && empty($sets)) {
                    $startedAt = null;
                }
                $syncTournamentsToo = true;
                break;

            case 'score_add':
                if ($status === 'scheduled') $status = 'live';
                if ($side === 'A') {
                    $scoreA++;
                    $serving = 'A';
                } else {
                    $scoreB++;
                    $serving = 'B';
                }
                if (!$startedAt && ($scoreA > 0 || $scoreB > 0)) {
                    $startedAt = date('Y-m-d H:i:s');
                }
                break;

            case 'score_sub':
                if ($side === 'A') {
                    $scoreA = max(0, $scoreA - 1);
                } else {
                    $scoreB = max(0, $scoreB - 1);
                }
                break;

            case 'set_serve':
                $serving = $side;
                break;

            case 'timeout':
                if ($side === 'A') {
                    $toA = ($toA >= 2) ? 0 : ($toA + 1);
                } else {
                    $toB = ($toB >= 2) ? 0 : ($toB + 1);
                }
                break;

            case 'vc':
                if ($side === 'A') {
                    $vcA = ($vcA >= 2) ? 0 : ($vcA + 1);
                } else {
                    $vcB = ($vcB >= 2) ? 0 : ($vcB + 1);
                }
                break;

            case 'sub':
                if ($side === 'A') {
                    $subA = ($subA >= 6) ? 0 : ($subA + 1);
                } else {
                    $subB = ($subB >= 6) ? 0 : ($subB + 1);
                }
                break;

            case 'to_add':
                if ($side === 'A') $toA = min(2, $toA + 1);
                else $toB = min(2, $toB + 1);
                break;

            case 'to_sub':
                if ($side === 'A') $toA = max(0, $toA - 1);
                else $toB = max(0, $toB - 1);
                break;

            case 'vc_add':
                if ($side === 'A') $vcA = min(2, $vcA + 1);
                else $vcB = min(2, $vcB + 1);
                break;

            case 'vc_sub':
                if ($side === 'A') $vcA = max(0, $vcA - 1);
                else $vcB = max(0, $vcB - 1);
                break;

            case 'sub_add':
                if ($side === 'A') $subA = min(6, $subA + 1);
                else $subB = min(6, $subB + 1);
                break;

            case 'sub_sub':
                if ($side === 'A') $subA = max(0, $subA - 1);
                else $subB = max(0, $subB - 1);
                break;

            case 'foul_add':
                if ($side === 'A') $foulA = min(99, $foulA + 1);
                else $foulB = min(99, $foulB + 1);
                break;

            case 'foul_sub':
                if ($side === 'A') $foulA = max(0, $foulA - 1);
                else $foulB = max(0, $foulB - 1);
                break;

            case 'swap':
                $swapped = $swapped ? 0 : 1;
                break;

            case 'finish_set':
                $ruleCheck = computeVolleySetState($scoreA, $scoreB, $currentSet, $bestOf, $setsWonA, $setsWonB, 'live');
                $forceFinish = !empty($data['force']);
                if (!$ruleCheck['set_complete'] && !$forceFinish) {
                    $tVal = $ruleCheck['target'];
                    $setKind = $ruleCheck['is_rubber'] ? 'Rubber Set' : ('Set ' . $currentSet);
                    $msg = $ruleCheck['is_deuce']
                        ? "Sedang DEUCE ({$scoreA}-{$scoreB})! Wajib unggul minimal 2 poin untuk menyelesaikan {$setKind}."
                        : "Belum memenuhi syarat menang {$setKind}: minimal {$tVal} poin & unggul 2 poin (deuce jika " . ($tVal - 1) . '-' . ($tVal - 1) . ').';
                    jsonResponse([
                        'ok' => false,
                        'needs_confirm' => true,
                        'message' => $msg,
                        'rules' => $ruleCheck,
                    ], 422);
                }
                if ($scoreA === 0 && $scoreB === 0) {
                    jsonResponse(['ok' => false, 'message' => 'Skor set masih 0 - 0.'], 422);
                }
                $sets[] = ['a' => $scoreA, 'b' => $scoreB];
                if ($scoreA > $scoreB) {
                    $setsWonA++;
                } elseif ($scoreB > $scoreA) {
                    $setsWonB++;
                }

                if ($setsWonA >= $winsNeeded) {
                    $status = 'finished';
                    $winnerSide = 'A';
                } elseif ($setsWonB >= $winsNeeded) {
                    $status = 'finished';
                    $winnerSide = 'B';
                } else {
                    $currentSet = count($sets) + 1;
                    $scoreA = 0;
                    $scoreB = 0;
                    $toA = 0;
                    $toB = 0;
                    $subA = 0;
                    $subB = 0;
                    $swapped = $swapped ? 0 : 1;
                    $status = 'live';
                }
                $syncTournamentsToo = true;
                break;

            case 'finish_match':
                if (($scoreA > 0 || $scoreB > 0) && count($sets) < $bestOf) {
                    $last = end($sets);
                    if (!$last || $last['a'] !== $scoreA || $last['b'] !== $scoreB) {
                        $sets[] = ['a' => $scoreA, 'b' => $scoreB];
                        if ($scoreA > $scoreB) $setsWonA++;
                        elseif ($scoreB > $scoreA) $setsWonB++;
                    }
                }
                $status = 'finished';
                if ($setsWonA > $setsWonB) $winnerSide = 'A';
                elseif ($setsWonB > $setsWonA) $winnerSide = 'B';
                $syncTournamentsToo = true;
                break;

            case 'reset_live':
                $sets = [];
                $setsWonA = 0;
                $setsWonB = 0;
                $currentSet = 1;
                $scoreA = 0;
                $scoreB = 0;
                $toA = 0;
                $toB = 0;
                $vcA = 0;
                $vcB = 0;
                $subA = 0;
                $subB = 0;
                $foulA = 0;
                $foulB = 0;
                $startedAt = null;
                $serving = 'A';
                $swapped = 0;
                $status = 'live';
                $winnerSide = null;
                $syncTournamentsToo = true;
                break;

            default:
                jsonResponse(['ok' => false, 'message' => 'Operasi live tidak dikenal.'], 400);
        }

        $upd = $pdo->prepare("UPDATE matches SET
            sets_won_a=?, sets_won_b=?, set_scores_json=?, current_set=?,
            live_score_a=?, live_score_b=?, serving=?, timeouts_a=?, timeouts_b=?,
            vc_a=?, vc_b=?, sub_a=?, sub_b=?, foul_a=?, foul_b=?, match_started_at=?,
            swapped=?, status=?, winner_side=?
            WHERE id=?");
        $upd->execute([
            $setsWonA, $setsWonB, json_encode($sets), $currentSet,
            $scoreA, $scoreB, $serving, $toA, $toB,
            $vcA, $vcB, $subA, $subB, $foulA, $foulB, $startedAt,
            $swapped, $status, $winnerSide, $id
        ]);

        if ($syncTournamentsToo) {
            if ($match['phase_type'] === 'knockout' && $status === 'finished') {
                advanceKnockoutWinner($pdo, $id);
            }
            syncTournamentsJson();
        }
        // Always update ultra-lightweight livescore.json immediately!
        syncLiveScoreJson();

        $fresh = fetchMatchFull($pdo, $id);
        unset($fresh['set_scores_json']);
        jsonResponse(['ok' => true, 'data' => $fresh]);
    }

    jsonResponse(['ok' => false, 'message' => 'Aksi tidak dikenali.'], 400);
} catch (Exception $e) {
    jsonResponse(['ok' => false, 'message' => $e->getMessage()], 500);
}
