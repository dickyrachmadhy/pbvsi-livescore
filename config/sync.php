<?php
/**
 * Separated Lightweight JSON Sync Engine & Standings/Bracket Calculator
 *
 * Outputs 3 distinct JSON files inside /data/ so public live scoring stays ultra-lightweight:
 *   1. data/tournaments.json  -> Tournaments, phases, groups, standings, knockout brackets & schedules
 *   2. data/teams.json        -> Teams, jersey colors, officials & players
 *   3. data/livescore.json    -> ONLY live / recently active match score payload (minimal bytes)
 */

require_once __DIR__ . '/database.php';

/**
 * Compute official FIVB/PBVSI pool standings from a list of group teams and matches.
 */
function calculatePoolStandings($groupTeams, $matches, $bestOf = 3, $teamLogoMap = []) {
    $table = [];
    $winsNeeded = ($bestOf === 5) ? 3 : 2;

    foreach ($groupTeams as $gt) {
        $key = $gt['team_id'] ? ('id_' . $gt['team_id']) : ('name_' . strtoupper($gt['team_name']));
        $table[$key] = [
            'team_id' => $gt['team_id'],
            'seed_code' => $gt['seed_code'],
            'team_name' => $gt['team_name'],
            'team_code' => $gt['team_code'] ?: strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $gt['team_name']), 0, 4)),
            'logo' => $gt['team_id'] && isset($teamLogoMap[$gt['team_id']]) ? $teamLogoMap[$gt['team_id']] : '',
            'played' => 0,
            'won' => 0,
            'lost' => 0,
            'points' => 0,
            'sets_won' => 0,
            'sets_lost' => 0,
            'set_ratio' => 0.0,
            'score_won' => 0,
            'score_lost' => 0,
            'score_ratio' => 0.0,
            'details' => ($bestOf === 5)
                ? ['3-0' => 0, '3-1' => 0, '3-2' => 0, '2-3' => 0, '1-3' => 0, '0-3' => 0]
                : ['2-0' => 0, '2-1' => 0, '1-2' => 0, '0-2' => 0],
        ];
    }

    $findKey = function ($teamId, $teamName) use (&$table) {
        if ($teamId && isset($table['id_' . $teamId])) {
            return 'id_' . $teamId;
        }
        $nKey = 'name_' . strtoupper((string)$teamName);
        if (isset($table[$nKey])) {
            return $nKey;
        }
        foreach ($table as $k => $row) {
            if (strcasecmp($row['team_name'], (string)$teamName) === 0) {
                return $k;
            }
        }
        return null;
    };

    foreach ($matches as $m) {
        if ($m['status'] !== 'finished') {
            continue;
        }
        $setsA = (int)$m['sets_won_a'];
        $setsB = (int)$m['sets_won_b'];
        if ($setsA === 0 && $setsB === 0) {
            continue;
        }

        $keyA = $findKey($m['team_a_id'], $m['team_a_name']);
        $keyB = $findKey($m['team_b_id'], $m['team_b_name']);
        if (!$keyA || !$keyB) {
            continue;
        }

        if (isset($m['set_scores']) && is_array($m['set_scores'])) {
            $scores = $m['set_scores'];
        } else {
            $scores = json_decode($m['set_scores_json'] ?? '[]', true);
            if (!is_array($scores)) {
                $scores = [];
            }
        }
        $ptsA = 0;
        $ptsB = 0;
        foreach ($scores as $s) {
            $ptsA += (int)($s['a'] ?? 0);
            $ptsB += (int)($s['b'] ?? 0);
        }

        $table[$keyA]['played']++;
        $table[$keyB]['played']++;
        $table[$keyA]['sets_won'] += $setsA;
        $table[$keyA]['sets_lost'] += $setsB;
        $table[$keyB]['sets_won'] += $setsB;
        $table[$keyB]['sets_lost'] += $setsA;
        $table[$keyA]['score_won'] += $ptsA;
        $table[$keyA]['score_lost'] += $ptsB;
        $table[$keyB]['score_won'] += $ptsB;
        $table[$keyB]['score_lost'] += $ptsA;

        $detailA = $setsA . '-' . $setsB;
        $detailB = $setsB . '-' . $setsA;
        if (isset($table[$keyA]['details'][$detailA])) {
            $table[$keyA]['details'][$detailA]++;
        }
        if (isset($table[$keyB]['details'][$detailB])) {
            $table[$keyB]['details'][$detailB]++;
        }

        if ($setsA > $setsB) {
            $table[$keyA]['won']++;
            $table[$keyB]['lost']++;
            if ($bestOf === 5) {
                if ($setsA === 3 && $setsB <= 1) {
                    $table[$keyA]['points'] += 3;
                } else {
                    $table[$keyA]['points'] += 2;
                    $table[$keyB]['points'] += 1;
                }
            } else {
                if ($setsA === $winsNeeded && $setsB === 0) {
                    $table[$keyA]['points'] += 3;
                } else {
                    $table[$keyA]['points'] += 2;
                    $table[$keyB]['points'] += 1;
                }
            }
        } else {
            $table[$keyB]['won']++;
            $table[$keyA]['lost']++;
            if ($bestOf === 5) {
                if ($setsB === 3 && $setsA <= 1) {
                    $table[$keyB]['points'] += 3;
                } else {
                    $table[$keyB]['points'] += 2;
                    $table[$keyA]['points'] += 1;
                }
            } else {
                if ($setsB === $winsNeeded && $setsA === 0) {
                    $table[$keyB]['points'] += 3;
                } else {
                    $table[$keyB]['points'] += 2;
                    $table[$keyA]['points'] += 1;
                }
            }
        }
    }

    $rows = array_values($table);
    foreach ($rows as &$r) {
        $r['set_ratio_val'] = ($r['sets_lost'] === 0)
            ? ($r['sets_won'] > 0 ? 9999.0 : 0.0)
            : ($r['sets_won'] / $r['sets_lost']);
        $r['set_ratio'] = ($r['sets_lost'] === 0 && $r['sets_won'] > 0)
            ? 'MAX'
            : number_format($r['sets_lost'] > 0 ? ($r['sets_won'] / $r['sets_lost']) : 0, 3, '.', '');

        $r['score_ratio_val'] = ($r['score_lost'] === 0)
            ? ($r['score_won'] > 0 ? 9999.0 : 0.0)
            : ($r['score_won'] / $r['score_lost']);
        $r['score_ratio'] = ($r['score_lost'] === 0 && $r['score_won'] > 0)
            ? 'MAX'
            : number_format($r['score_lost'] > 0 ? ($r['score_won'] / $r['score_lost']) : 0, 3, '.', '');
    }
    unset($r);

    usort($rows, function ($a, $b) {
        if ($b['won'] !== $a['won']) return $b['won'] - $a['won'];
        if ($b['points'] !== $a['points']) return $b['points'] - $a['points'];
        if (abs($b['set_ratio_val'] - $a['set_ratio_val']) > 0.0001) {
            return ($b['set_ratio_val'] > $a['set_ratio_val']) ? 1 : -1;
        }
        if (abs($b['score_ratio_val'] - $a['score_ratio_val']) > 0.0001) {
            return ($b['score_ratio_val'] > $a['score_ratio_val']) ? 1 : -1;
        }
        return strcmp($a['seed_code'], $b['seed_code']);
    });

    foreach ($rows as $idx => &$r) {
        $r['rank'] = $idx + 1;
        unset($r['set_ratio_val'], $r['score_ratio_val']);
    }
    unset($r);

    return $rows;
}

/**
 * Sync data/teams.json
 */
function syncTeamsJson() {
    $pdo = getDB();
    $teams = $pdo->query("SELECT * FROM teams ORDER BY id ASC")->fetchAll();
    $officials = $pdo->query("SELECT * FROM team_officials ORDER BY sort_order ASC, id ASC")->fetchAll();
    $players = $pdo->query("SELECT * FROM team_players ORDER BY sort_order ASC, jersey_no ASC, id ASC")->fetchAll();

    $offMap = [];
    foreach ($officials as $o) {
        $offMap[$o['team_id']][] = $o;
    }
    $plyMap = [];
    foreach ($players as $p) {
        $plyMap[$p['team_id']][] = $p;
    }

    foreach ($teams as &$t) {
        $t['officials'] = $offMap[$t['id']] ?? [];
        $t['players'] = $plyMap[$t['id']] ?? [];
        $t['official_count'] = count($t['officials']);
        $t['player_count'] = count($t['players']);
    }
    unset($t);

    $payload = [
        'updated_at' => date('c'),
        'count' => count($teams),
        'teams' => $teams,
    ];

    writeJsonAtomic(DATA_DIR . DIRECTORY_SEPARATOR . 'teams.json', $payload);
    return $payload;
}

/**
 * Sync data/tournaments.json (full tournaments, phases, groups, standings, knockout brackets & schedules)
 */
function syncTournamentsJson() {
    $pdo = getDB();

    $teamRows = $pdo->query("SELECT id, code, name, logo, jersey_color_1, jersey_color_2 FROM teams")->fetchAll();
    $teamLogoMap = [];
    $teamMetaMap = [];
    foreach ($teamRows as $tr) {
        $teamLogoMap[$tr['id']] = $tr['logo'] ?: '';
        $teamMetaMap[$tr['id']] = $tr;
    }

    $tournaments = $pdo->query("SELECT * FROM tournaments ORDER BY start_date DESC, id DESC")->fetchAll();
    $phases = $pdo->query("SELECT * FROM tournament_phases ORDER BY id ASC")->fetchAll();
    $groups = $pdo->query("SELECT * FROM phase_groups ORDER BY sort_order ASC, id ASC")->fetchAll();
    $groupTeams = $pdo->query("SELECT * FROM group_teams ORDER BY sort_order ASC, id ASC")->fetchAll();
    $matches = $pdo->query("SELECT * FROM matches ORDER BY round_order ASC, match_no ASC, id ASC")->fetchAll();

    $gtByGroup = [];
    foreach ($groupTeams as $gt) {
        $gt['logo'] = ($gt['team_id'] && isset($teamLogoMap[$gt['team_id']])) ? $teamLogoMap[$gt['team_id']] : '';
        $gtByGroup[$gt['group_id']][] = $gt;
    }

    $matchesByGroup = [];
    $matchesByPhase = [];
    foreach ($matches as $m) {
        $m['set_scores'] = json_decode($m['set_scores_json'] ?: '[]', true);
        if (!is_array($m['set_scores'])) $m['set_scores'] = [];
        $m['team_a_logo'] = ($m['team_a_id'] && isset($teamLogoMap[$m['team_a_id']])) ? $teamLogoMap[$m['team_a_id']] : '';
        $m['team_b_logo'] = ($m['team_b_id'] && isset($teamLogoMap[$m['team_b_id']])) ? $teamLogoMap[$m['team_b_id']] : '';
        unset($m['set_scores_json']);
        if ($m['group_id']) {
            $matchesByGroup[$m['group_id']][] = $m;
        }
        $matchesByPhase[$m['phase_id']][] = $m;
    }

    $groupsByPhase = [];
    foreach ($groups as $g) {
        $g['teams'] = $gtByGroup[$g['id']] ?? [];
        $g['matches'] = $matchesByGroup[$g['id']] ?? [];
        $groupsByPhase[$g['phase_id']][] = $g;
    }

    $phasesByTournament = [];
    foreach ($phases as $p) {
        $pGroups = $groupsByPhase[$p['id']] ?? [];
        if ($p['phase_type'] === 'group') {
            foreach ($pGroups as &$g) {
                $g['standings'] = calculatePoolStandings($g['teams'], $g['matches'], (int)$p['best_of'], $teamLogoMap);
            }
            unset($g);
            $p['groups'] = $pGroups;
            $p['rounds'] = [];
        } else {
            $p['groups'] = $pGroups;
            $rounds = [];
            foreach (($matchesByPhase[$p['id']] ?? []) as $m) {
                $rKey = $m['round_order'] . '|' . $m['round_name'];
                if (!isset($rounds[$rKey])) {
                    $rounds[$rKey] = [
                        'round_order' => (int)$m['round_order'],
                        'round_name' => $m['round_name'],
                        'matches' => [],
                    ];
                }
                $rounds[$rKey]['matches'][] = $m;
            }
            ksort($rounds, SORT_NATURAL);
            $p['rounds'] = array_values($rounds);
        }
        $p['matches'] = $matchesByPhase[$p['id']] ?? [];
        $phasesByTournament[$p['tournament_id']][] = $p;
    }

    foreach ($tournaments as &$t) {
        $t['phases'] = $phasesByTournament[$t['id']] ?? [];
    }
    unset($t);

    $payload = [
        'updated_at' => date('c'),
        'count' => count($tournaments),
        'tournaments' => $tournaments,
    ];

    writeJsonAtomic(DATA_DIR . DIRECTORY_SEPARATOR . 'tournaments.json', $payload);
    return $payload;
}

/**
 * Compute official FIVB/PBVSI volleyball set state:
 * - Regular sets: target 25, win by 2 (deuce at 24-24+)
 * - Rubber/Deciding set (Set 3 in BO3, Set 5 in BO5): target 15, win by 2 (deuce at 14-14+)
 */
function computeVolleySetState($scoreA, $scoreB, $currentSet, $bestOf, $setsWonA = 0, $setsWonB = 0, $status = 'live') {
    $bestOf = ((int)$bestOf === 5) ? 5 : 3;
    $winsNeeded = ($bestOf === 5) ? 3 : 2;
    $currentSet = max(1, (int)$currentSet);
    $isRubber = ($currentSet >= $bestOf);
    $target = $isRubber ? 15 : 25;
    $a = max(0, (int)$scoreA);
    $b = max(0, (int)$scoreB);
    $diff = abs($a - $b);
    $maxScore = max($a, $b);

    $setComplete = ($maxScore >= $target && $diff >= 2);
    $setWinner = null;
    if ($setComplete) {
        $setWinner = ($a > $b) ? 'A' : 'B';
    }

    $isDeuce = (!$setComplete && $a >= $target - 1 && $b >= $target - 1 && $a === $b);
    $state = 'normal';
    $label = '';
    $focusSide = null;

    if ($status === 'finished') {
        $state = 'finished';
        $label = 'MATCH FINISHED';
    } elseif ($setComplete) {
        $state = 'set_complete';
        $focusSide = $setWinner;
        $wonAfter = ($setWinner === 'A' ? (int)$setsWonA : (int)$setsWonB) + 1;
        $label = ($wonAfter >= $winsNeeded) ? 'MATCH WON' : 'SET COMPLETE';
    } elseif ($isDeuce) {
        $state = 'deuce';
        $label = 'DEUCE';
    } elseif ($a >= $target - 1 && $a > $b) {
        $focusSide = 'A';
        $isMatchPt = ((int)$setsWonA + 1 >= $winsNeeded);
        $state = $isMatchPt ? 'match_point' : 'set_point';
        $label = $isMatchPt ? 'MATCH POINT' : 'SET POINT';
    } elseif ($b >= $target - 1 && $b > $a) {
        $focusSide = 'B';
        $isMatchPt = ((int)$setsWonB + 1 >= $winsNeeded);
        $state = $isMatchPt ? 'match_point' : 'set_point';
        $label = $isMatchPt ? 'MATCH POINT' : 'SET POINT';
    }

    return [
        'target' => $target,
        'is_rubber' => $isRubber,
        'is_deuce' => $isDeuce,
        'set_complete' => $setComplete,
        'set_winner' => $setWinner,
        'state' => $state,
        'label' => $label,
        'focus_side' => $focusSide,
    ];
}

/**
 * Sync data/livescore.json (ultra-lightweight real-time scoreboard only!)
 */
function syncLiveScoreJson() {
    $pdo = getDB();

    $sql = "
        SELECT
            m.id, m.tournament_id, m.phase_id, m.group_id, m.match_no,
            m.round_name, m.match_datetime, m.venue,
            m.team_a_id, m.team_a_name, m.team_a_code, m.team_a_seed,
            m.team_b_id, m.team_b_name, m.team_b_code, m.team_b_seed,
            m.sets_won_a, m.sets_won_b, m.set_scores_json,
            m.current_set, m.live_score_a, m.live_score_b,
            m.serving, m.timeouts_a, m.timeouts_b, m.vc_a, m.vc_b, m.sub_a, m.sub_b, m.foul_a, m.foul_b, m.match_started_at, m.swapped,
            m.status, m.winner_side, m.updated_at,
            t.name AS tournament_name, t.province, t.logo_left AS tournament_logo,
            p.name AS phase_name, p.phase_type, p.category, p.division, p.best_of,
            ta.logo AS team_a_logo, ta.jersey_color_1 AS team_a_color,
            tb.logo AS team_b_logo, tb.jersey_color_1 AS team_b_color
        FROM matches m
        JOIN tournaments t ON t.id = m.tournament_id
        JOIN tournament_phases p ON p.id = m.phase_id
        LEFT JOIN teams ta ON ta.id = m.team_a_id
        LEFT JOIN teams tb ON tb.id = m.team_b_id
        WHERE m.status IN ('live', 'scheduled', 'finished')
        ORDER BY
            FIELD(m.status, 'live', 'scheduled', 'finished'),
            m.updated_at DESC,
            m.match_datetime ASC
        LIMIT 20
    ";

    $rows = $pdo->query($sql)->fetchAll();
    $live = [];
    $upcoming = [];
    $recent = [];

    foreach ($rows as $r) {
        $scores = json_decode($r['set_scores_json'] ?: '[]', true);
        if (!is_array($scores)) $scores = [];
        $item = [
            'id' => (int)$r['id'],
            'tournament_id' => (int)$r['tournament_id'],
            'tournament_name' => $r['tournament_name'],
            'tournament_logo' => $r['tournament_logo'] ?: '',
            'phase_name' => $r['phase_name'],
            'phase_type' => $r['phase_type'],
            'category' => $r['category'],
            'division' => $r['division'],
            'best_of' => (int)$r['best_of'],
            'round_name' => $r['round_name'],
            'match_no' => (int)$r['match_no'],
            'match_datetime' => $r['match_datetime'],
            'venue' => $r['venue'],
            'team_a' => [
                'id' => $r['team_a_id'] ? (int)$r['team_a_id'] : null,
                'name' => $r['team_a_name'],
                'code' => $r['team_a_code'],
                'seed' => $r['team_a_seed'],
                'logo' => $r['team_a_logo'] ?: '',
                'color' => $r['team_a_color'] ?: 'Red',
                'sets' => (int)$r['sets_won_a'],
                'score' => (int)$r['live_score_a'],
                'timeouts' => (int)$r['timeouts_a'],
                'vc' => (int)($r['vc_a'] ?? 0),
                'sub' => (int)($r['sub_a'] ?? 0),
                'foul' => (int)($r['foul_a'] ?? 0),
            ],
            'team_b' => [
                'id' => $r['team_b_id'] ? (int)$r['team_b_id'] : null,
                'name' => $r['team_b_name'],
                'code' => $r['team_b_code'],
                'seed' => $r['team_b_seed'],
                'logo' => $r['team_b_logo'] ?: '',
                'color' => $r['team_b_color'] ?: 'Blue',
                'sets' => (int)$r['sets_won_b'],
                'score' => (int)$r['live_score_b'],
                'timeouts' => (int)$r['timeouts_b'],
                'vc' => (int)($r['vc_b'] ?? 0),
                'sub' => (int)($r['sub_b'] ?? 0),
                'foul' => (int)($r['foul_b'] ?? 0),
            ],
            'set_scores' => $scores,
            'current_set' => (int)$r['current_set'],
            'serving' => $r['serving'],
            'swapped' => (bool)$r['swapped'],
            'match_started_at' => $r['match_started_at'] ?? null,
            'status' => $r['status'],
            'winner_side' => $r['winner_side'],
            'rules' => computeVolleySetState(
                $r['live_score_a'], $r['live_score_b'],
                $r['current_set'], $r['best_of'],
                $r['sets_won_a'], $r['sets_won_b'],
                $r['status']
            ),
            'updated_at' => $r['updated_at'],
        ];

        if ($r['status'] === 'live') {
            $live[] = $item;
        } elseif ($r['status'] === 'scheduled') {
            if (count($upcoming) < 8) $upcoming[] = $item;
        } else {
            if (count($recent) < 8) $recent[] = $item;
        }
    }

    $payload = [
        'updated_at' => date('c'),
        'live_count' => count($live),
        'live' => $live,
        'upcoming' => $upcoming,
        'recent' => $recent,
    ];

    writeJsonAtomic(DATA_DIR . DIRECTORY_SEPARATOR . 'livescore.json', $payload);
    return $payload;
}

function syncAllJson() {
    return [
        'teams' => syncTeamsJson(),
        'tournaments' => syncTournamentsJson(),
        'livescore' => syncLiveScoreJson(),
    ];
}

function writeJsonAtomic($path, $data) {
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $tmp = $path . '.tmp';
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    file_put_contents($tmp, $json, LOCK_EX);
    @rename($tmp, $path);
}

/**
 * Advance knockout winner to the next round match slot if applicable.
 */
function advanceKnockoutWinner($pdo, $matchId) {
    $stmt = $pdo->prepare("SELECT * FROM matches WHERE id = ?");
    $stmt->execute([$matchId]);
    $m = $stmt->fetch();
    if (!$m || !$m['next_match_id'] || !$m['next_match_side']) {
        return;
    }

    $side = $m['next_match_side'];
    if ($m['status'] === 'finished' && $m['winner_side']) {
        $w = $m['winner_side'];
        $wId = ($w === 'A') ? $m['team_a_id'] : $m['team_b_id'];
        $wName = ($w === 'A') ? $m['team_a_name'] : $m['team_b_name'];
        $wCode = ($w === 'A') ? $m['team_a_code'] : $m['team_b_code'];
        $wSeed = ($w === 'A') ? $m['team_a_seed'] : $m['team_b_seed'];

        if ($side === 'A') {
            $upd = $pdo->prepare("UPDATE matches SET team_a_id=?, team_a_name=?, team_a_code=?, team_a_seed=? WHERE id=?");
        } else {
            $upd = $pdo->prepare("UPDATE matches SET team_b_id=?, team_b_name=?, team_b_code=?, team_b_seed=? WHERE id=?");
        }
        $upd->execute([$wId, $wName, $wCode, $wSeed, $m['next_match_id']]);
    }
}

/**
 * Generate round-robin pairings using the circle method.
 */
function generateRoundRobinPairs($teams) {
    $list = array_values($teams);
    $n = count($list);
    if ($n < 2) return [];
    if ($n % 2 === 1) {
        $list[] = null; // BYE
        $n++;
    }
    $rounds = $n - 1;
    $half = (int)($n / 2);
    $pairs = [];

    for ($r = 0; $r < $rounds; $r++) {
        for ($i = 0; $i < $half; $i++) {
            $t1 = $list[$i];
            $t2 = $list[$n - 1 - $i];
            if ($t1 !== null && $t2 !== null) {
                $pairs[] = [$t1, $t2, $r + 1];
            }
        }
        // rotate all except index 0
        $fixed = $list[0];
        $rest = array_slice($list, 1);
        $last = array_pop($rest);
        array_unshift($rest, $last);
        $list = array_merge([$fixed], $rest);
    }

    return $pairs;
}

/**
 * Get human-readable knockout round name based on number of matches in that round.
 */
function knockoutRoundLabel($matchCountInRound) {
    switch ($matchCountInRound) {
        case 1: return 'Final';
        case 2: return 'Semi Final';
        case 4: return 'Quarter Final';
        case 8: return 'Round of 16';
        case 16: return 'Round of 32';
        default: return ($matchCountInRound * 2) . ' Besar';
    }
}
