<?php
/**
 * Tournament Phases API
 * Supports:
 *   - Group phase: multiple groups in one phase, each with initialGroup_1 codes (A1, A2, A3...) & auto round-robin schedule
 *   - Knockout phase: MAX 1 knockout phase per tournament (+ category/division), dynamic bracket size (e.g. 4, 8, 16, 32) & auto bracket tree
 */
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/sync.php';

try {
    $pdo = getDB();
    $action = $_REQUEST['action'] ?? '';
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'POST' && $action === 'create') {
        $data = readRequestJson();
        if (empty($data)) {
            $data = $_POST;
        }

        $tournamentId = (int)($data['tournament_id'] ?? 0);
        $phaseType = cleanStr($data['phase_type'] ?? 'group');
        $category = cleanStr($data['category'] ?? 'Putra');
        $division = cleanStr($data['division'] ?? 'Senior');
        $bestOf = ((int)($data['best_of'] ?? 3) === 5) ? 5 : 3;

        if ($tournamentId <= 0) {
            jsonResponse(['ok' => false, 'message' => 'Turnamen tidak valid.'], 400);
        }
        if (!in_array($phaseType, ['group', 'knockout'], true)) {
            jsonResponse(['ok' => false, 'message' => 'Tipe fase harus group atau knockout.'], 422);
        }
        if (!in_array($category, ['Putra', 'Putri'], true)) {
            $category = (stripos($category, 'women') !== false || stripos($category, 'putri') !== false) ? 'Putri' : 'Putra';
        }
        if ($division === '') {
            $division = 'Senior';
        }

        $tStmt = $pdo->prepare("SELECT * FROM tournaments WHERE id = ?");
        $tStmt->execute([$tournamentId]);
        $tournament = $tStmt->fetch();
        if (!$tournament) {
            jsonResponse(['ok' => false, 'message' => 'Turnamen tidak ditemukan.'], 404);
        }

        // Enforce single Knockout phase per tournament (as specified)
        if ($phaseType === 'knockout') {
            $chk = $pdo->prepare("SELECT COUNT(*) FROM tournament_phases WHERE tournament_id = ? AND phase_type = 'knockout'");
            $chk->execute([$tournamentId]);
            if ((int)$chk->fetchColumn() > 0) {
                jsonResponse(['ok' => false, 'message' => 'Fase Knockout hanya dapat dibuat 1 kali per turnamen! Hapus fase Knockout lama jika ingin membuat ulang.'], 422);
            }
        }

        // Next global match number in tournament
        $mNoStmt = $pdo->prepare("SELECT COALESCE(MAX(match_no), 0) FROM matches WHERE tournament_id = ?");
        $mNoStmt->execute([$tournamentId]);
        $nextMatchNo = (int)$mNoStmt->fetchColumn() + 1;

        $baseDate = $tournament['start_date'] . ' 08:00:00';
        $baseTs = strtotime($baseDate);
        if (!$baseTs) $baseTs = time();

        // Map existing teams for fast lookup
        $allTeams = $pdo->query("SELECT id, code, name FROM teams")->fetchAll();
        $teamById = [];
        $teamByName = [];
        foreach ($allTeams as $at) {
            $teamById[(int)$at['id']] = $at;
            $teamByName[strtoupper($at['name'])] = $at;
        }

        $resolveTeam = function ($entry) use ($teamById, $teamByName) {
            $tId = !empty($entry['team_id']) ? (int)$entry['team_id'] : null;
            $tName = cleanStr($entry['team_name'] ?? '');
            $tCode = cleanStr($entry['team_code'] ?? '');

            if ($tId && isset($teamById[$tId])) {
                return [
                    'id' => $tId,
                    'name' => $teamById[$tId]['name'],
                    'code' => $teamById[$tId]['code'],
                ];
            }
            if ($tName !== '' && isset($teamByName[strtoupper($tName)])) {
                $found = $teamByName[strtoupper($tName)];
                return [
                    'id' => (int)$found['id'],
                    'name' => $found['name'],
                    'code' => $found['code'],
                ];
            }
            if ($tName === '') {
                return ['id' => null, 'name' => 'TBD', 'code' => 'TBD'];
            }
            if ($tCode === '') {
                $tCode = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $tName), 0, 4));
            }
            return ['id' => null, 'name' => $tName, 'code' => $tCode];
        };

        $pdo->beginTransaction();
        try {
            if ($phaseType === 'group') {
                $groupsInput = $data['groups'] ?? [];
                if (!is_array($groupsInput) || count($groupsInput) === 0) {
                    throw new RuntimeException('Tambahkan minimal 1 Group beserta tim pesertanya.');
                }

                $firstName = cleanStr($groupsInput[0]['name'] ?? 'Pool A');
                $phaseName = (count($groupsInput) === 1)
                    ? $firstName
                    : ('Fase Group (' . count($groupsInput) . ' Pool)');

                $pStmt = $pdo->prepare("INSERT INTO tournament_phases
                    (tournament_id, name, phase_type, category, division, best_of, knockout_size)
                    VALUES (?, ?, 'group', ?, ?, ?, NULL)");
                $pStmt->execute([$tournamentId, $phaseName, $category, $division, $bestOf]);
                $phaseId = (int)$pdo->lastInsertId();

                $gInsert = $pdo->prepare("INSERT INTO phase_groups (phase_id, name, initial_code, sort_order) VALUES (?, ?, ?, ?)");
                $gtInsert = $pdo->prepare("INSERT INTO group_teams (group_id, team_id, seed_code, team_name, team_code, sort_order) VALUES (?, ?, ?, ?, ?, ?)");
                $mInsert = $pdo->prepare("INSERT INTO matches
                    (tournament_id, phase_id, group_id, match_no, round_name, round_order, bracket_slot,
                     match_datetime, venue,
                     team_a_id, team_a_name, team_a_code, team_a_seed,
                     team_b_id, team_b_name, team_b_code, team_b_seed,
                     set_scores_json, status)
                    VALUES (?, ?, ?, ?, ?, 1, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, '[]', 'scheduled')");

                $createdMatches = 0;
                $letters = range('A', 'Z');

                foreach ($groupsInput as $gi => $gData) {
                    $gName = cleanStr($gData['name'] ?? ('Pool ' . ($letters[$gi] ?? ($gi + 1))));
                    $initial = strtoupper(cleanStr($gData['initial_code'] ?? ($letters[$gi] ?? 'A')));
                    if ($initial === '') $initial = $letters[$gi] ?? 'A';

                    $rawTeams = $gData['teams'] ?? [];
                    $cleanTeams = [];
                    foreach ($rawTeams as $ti => $te) {
                        $resolved = $resolveTeam($te);
                        if ($resolved['name'] === 'TBD' && empty($te['seed_code'])) {
                            continue;
                        }
                        if ($resolved['name'] === 'TBD') {
                            continue;
                        }
                        $seed = cleanStr($te['seed_code'] ?? ($initial . ($ti + 1)));
                        $cleanTeams[] = [
                            'team_id' => $resolved['id'],
                            'team_name' => $resolved['name'],
                            'team_code' => $resolved['code'],
                            'seed_code' => $seed,
                        ];
                    }

                    if (count($cleanTeams) < 2) {
                        throw new RuntimeException('Group "' . $gName . '" membutuhkan minimal 2 tim peserta.');
                    }

                    $gInsert->execute([$phaseId, $gName, $initial, $gi + 1]);
                    $groupId = (int)$pdo->lastInsertId();

                    foreach ($cleanTeams as $si => $ct) {
                        $gtInsert->execute([$groupId, $ct['team_id'], $ct['seed_code'], $ct['team_name'], $ct['team_code'], $si + 1]);
                    }

                    // Generate round-robin schedule
                    $pairs = generateRoundRobinPairs($cleanTeams);
                    foreach ($pairs as $pi => $pair) {
                        $tA = $pair[0];
                        $tB = $pair[1];
                        $mTime = date('Y-m-d H:i:s', $baseTs + ($createdMatches * 7200));
                        $mInsert->execute([
                            $tournamentId, $phaseId, $groupId, $nextMatchNo++, $gName, $pi + 1,
                            $mTime, $tournament['venue'],
                            $tA['team_id'], $tA['team_name'], $tA['team_code'], $tA['seed_code'],
                            $tB['team_id'], $tB['team_name'], $tB['team_code'], $tB['seed_code']
                        ]);
                        $createdMatches++;
                    }
                }

                $pdo->commit();
                syncTournamentsJson();
                syncLiveScoreJson();
                jsonResponse([
                    'ok' => true,
                    'message' => 'Fase Group berhasil disimpan & ' . $createdMatches . ' jadwal pertandingan otomatis dibuat!',
                    'phase_id' => $phaseId,
                ]);
            } else {
                // Knockout phase
                $size = (int)($data['knockout_size'] ?? 8);
                if ($size < 2) {
                    throw new RuntimeException('Ukuran bagan Knockout minimal 2 tim.');
                }
                if ($size > 64) {
                    throw new RuntimeException('Ukuran bagan Knockout maksimal 64 tim.');
                }

                // Calculate bracket power of 2 (handles non-power sizes like 6, 12 gracefully with BYE)
                $bracketSize = 2;
                while ($bracketSize < $size) {
                    $bracketSize *= 2;
                }

                $rawTeams = $data['teams'] ?? [];
                $cleanTeams = [];
                for ($i = 0; $i < $size; $i++) {
                    $te = $rawTeams[$i] ?? [];
                    $resolved = $resolveTeam($te);
                    $seed = cleanStr($te['seed_code'] ?? ('K' . ($i + 1)));
                    $cleanTeams[] = [
                        'team_id' => $resolved['id'],
                        'team_name' => $resolved['name'],
                        'team_code' => $resolved['code'],
                        'seed_code' => $seed,
                    ];
                }

                $phaseName = 'Babak Gugur ' . $size . ' Besar';
                $pStmt = $pdo->prepare("INSERT INTO tournament_phases
                    (tournament_id, name, phase_type, category, division, best_of, knockout_size)
                    VALUES (?, ?, 'knockout', ?, ?, ?, ?)");
                $pStmt->execute([$tournamentId, $phaseName, $category, $division, $bestOf, $size]);
                $phaseId = (int)$pdo->lastInsertId();

                $gInsert = $pdo->prepare("INSERT INTO phase_groups (phase_id, name, initial_code, sort_order) VALUES (?, ?, 'K', 1)");
                $gInsert->execute([$phaseId, 'Knockout ' . $size . ' Besar']);
                $groupId = (int)$pdo->lastInsertId();

                $gtInsert = $pdo->prepare("INSERT INTO group_teams (group_id, team_id, seed_code, team_name, team_code, sort_order) VALUES (?, ?, ?, ?, ?, ?)");
                foreach ($cleanTeams as $si => $ct) {
                    $gtInsert->execute([$groupId, $ct['team_id'], $ct['seed_code'], $ct['team_name'], $ct['team_code'], $si + 1]);
                }

                // Pad teams to bracketSize with BYE if needed
                $slots = $cleanTeams;
                while (count($slots) < $bracketSize) {
                    $slots[] = ['team_id' => null, 'team_name' => 'BYE', 'team_code' => 'BYE', 'seed_code' => 'BYE'];
                }

                // Build rounds from Final down to Round 1 so next_match_id can be assigned immediately
                $totalRounds = (int)round(log($bracketSize, 2));
                $roundMatchIds = [];

                $mInsert = $pdo->prepare("INSERT INTO matches
                    (tournament_id, phase_id, group_id, match_no, round_name, round_order, bracket_slot,
                     next_match_id, next_match_side, match_datetime, venue,
                     team_a_id, team_a_name, team_a_code, team_a_seed,
                     team_b_id, team_b_name, team_b_code, team_b_seed,
                     set_scores_json, status, winner_side)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, '[]', ?, ?)");

                // First allocate match numbers chronologically (Round 1 -> Final)
                $roundCounts = [];
                $matchNoCounters = [];
                $runningNo = $nextMatchNo;
                for ($r = 1; $r <= $totalRounds; $r++) {
                    $cnt = (int)($bracketSize / pow(2, $r));
                    $roundCounts[$r] = $cnt;
                    $matchNoCounters[$r] = $runningNo;
                    $runningNo += $cnt;
                }

                $createdMatches = 0;
                for ($r = $totalRounds; $r >= 1; $r--) {
                    $cnt = $roundCounts[$r];
                    $rLabel = knockoutRoundLabel($cnt);
                    $roundMatchIds[$r] = [];

                    for ($slot = 1; $slot <= $cnt; $slot++) {
                        $nextId = null;
                        $nextSide = null;
                        if ($r < $totalRounds) {
                            $parentSlot = (int)ceil($slot / 2);
                            $nextId = $roundMatchIds[$r + 1][$parentSlot];
                            $nextSide = ($slot % 2 === 1) ? 'A' : 'B';
                        }

                        $mNo = $matchNoCounters[$r] + ($slot - 1);
                        $mTime = date('Y-m-d H:i:s', $baseTs + (($r - 1) * 86400) + (($slot - 1) * 7200));

                        if ($r === 1) {
                            $tA = $slots[($slot - 1) * 2];
                            $tB = $slots[($slot - 1) * 2 + 1];
                            $status = 'scheduled';
                            $winnerSide = null;
                            if ($tA['team_code'] === 'BYE' && $tB['team_code'] !== 'BYE') {
                                $status = 'finished';
                                $winnerSide = 'B';
                            } elseif ($tB['team_code'] === 'BYE' && $tA['team_code'] !== 'BYE') {
                                $status = 'finished';
                                $winnerSide = 'A';
                            }
                        } else {
                            $prevLabel = ($r - 1 === $totalRounds - 1) ? 'SF' : ('R' . ($r - 1) . 'M');
                            $sA = $prevLabel . (($slot - 1) * 2 + 1);
                            $sB = $prevLabel . (($slot - 1) * 2 + 2);
                            $tA = ['team_id' => null, 'team_name' => 'TBD', 'team_code' => 'TBD', 'seed_code' => $sA];
                            $tB = ['team_id' => null, 'team_name' => 'TBD', 'team_code' => 'TBD', 'seed_code' => $sB];
                            $status = 'scheduled';
                            $winnerSide = null;
                        }

                        $mInsert->execute([
                            $tournamentId, $phaseId, $groupId, $mNo, $rLabel, $r, $slot,
                            $nextId, $nextSide, $mTime, $tournament['venue'],
                            $tA['team_id'], $tA['team_name'], $tA['team_code'], $tA['seed_code'],
                            $tB['team_id'], $tB['team_name'], $tB['team_code'], $tB['seed_code'],
                            $status, $winnerSide
                        ]);
                        $newMatchId = (int)$pdo->lastInsertId();
                        $roundMatchIds[$r][$slot] = $newMatchId;
                        $createdMatches++;
                    }
                }

                // Auto-advance any BYE winners
                foreach ($roundMatchIds[1] as $mId) {
                    advanceKnockoutWinner($pdo, $mId);
                }

                $pdo->commit();
                syncTournamentsJson();
                syncLiveScoreJson();
                jsonResponse([
                    'ok' => true,
                    'message' => 'Bagan Knockout ' . $size . ' Besar berhasil dibuat dengan ' . $createdMatches . ' pertandingan!',
                    'phase_id' => $phaseId,
                ]);
            }
        } catch (Exception $inner) {
            $pdo->rollBack();
            throw $inner;
        }
    }

    if ($method === 'POST' && $action === 'delete') {
        $input = $_POST ?: readRequestJson();
        $id = (int)($input['id'] ?? 0);
        if ($id <= 0) {
            jsonResponse(['ok' => false, 'message' => 'ID fase tidak valid.'], 400);
        }
        $stmt = $pdo->prepare("DELETE FROM tournament_phases WHERE id = ?");
        $stmt->execute([$id]);
        syncTournamentsJson();
        syncLiveScoreJson();
        jsonResponse(['ok' => true, 'message' => 'Fase turnamen berhasil dihapus.']);
    }

    jsonResponse(['ok' => false, 'message' => 'Aksi tidak dikenali.'], 400);
} catch (Exception $e) {
    jsonResponse(['ok' => false, 'message' => $e->getMessage()], 500);
}
