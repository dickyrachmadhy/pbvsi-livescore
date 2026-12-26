<?php
/**
 * Teams CRUD API (with Officials, Players, Logo Upload & CSV/Excel Import)
 */
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/sync.php';

try {
    $pdo = getDB();
    $action = $_REQUEST['action'] ?? '';
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET' && ($action === '' || $action === 'list')) {
        $q = cleanStr($_GET['q'] ?? '');
        $code = cleanStr($_GET['code'] ?? '');
        $division = cleanStr($_GET['division'] ?? '');
        $category = cleanStr($_GET['category'] ?? '');

        $where = [];
        $params = [];
        if ($code !== '') {
            $where[] = 't.code LIKE ?';
            $params[] = '%' . $code . '%';
        }
        if ($q !== '') {
            $where[] = 't.name LIKE ?';
            $params[] = '%' . $q . '%';
        }
        if ($division !== '' && $division !== 'ALL') {
            $where[] = 't.division = ?';
            $params[] = $division;
        }
        if ($category !== '' && $category !== 'ALL') {
            $where[] = 't.category = ?';
            $params[] = $category;
        }

        $sql = "SELECT t.*,
            (SELECT COUNT(*) FROM team_players p WHERE p.team_id = t.id) AS player_count,
            (SELECT COUNT(*) FROM team_officials o WHERE o.team_id = t.id) AS official_count
            FROM teams t";
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY t.id ASC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        jsonResponse(['ok' => true, 'data' => $stmt->fetchAll()]);
    }

    if ($method === 'GET' && $action === 'detail') {
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            jsonResponse(['ok' => false, 'message' => 'ID tim tidak valid.'], 400);
        }
        $stmt = $pdo->prepare("SELECT * FROM teams WHERE id = ?");
        $stmt->execute([$id]);
        $team = $stmt->fetch();
        if (!$team) {
            jsonResponse(['ok' => false, 'message' => 'Tim tidak ditemukan.'], 404);
        }

        $off = $pdo->prepare("SELECT * FROM team_officials WHERE team_id = ? ORDER BY sort_order ASC, id ASC");
        $off->execute([$id]);
        $ply = $pdo->prepare("SELECT * FROM team_players WHERE team_id = ? ORDER BY sort_order ASC, jersey_no ASC, id ASC");
        $ply->execute([$id]);

        $team['officials'] = $off->fetchAll();
        $team['players'] = $ply->fetchAll();
        jsonResponse(['ok' => true, 'data' => $team]);
    }

    if ($method === 'POST' && $action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $code = strtoupper(cleanStr($_POST['code'] ?? ''));
        $country = strtoupper(cleanStr($_POST['country'] ?? 'INA'));
        $name = cleanStr($_POST['name'] ?? '');
        $division = cleanStr($_POST['division'] ?? 'Senior');
        $category = cleanStr($_POST['category'] ?? 'Putra');
        $jc1 = cleanStr($_POST['jersey_color_1'] ?? '');
        $jc2 = cleanStr($_POST['jersey_color_2'] ?? '');
        $jc3 = cleanStr($_POST['jersey_color_3'] ?? '');

        if ($code === '' || $name === '') {
            jsonResponse(['ok' => false, 'message' => 'Team Code dan Full Team Name wajib diisi.'], 422);
        }
        if (!in_array($category, ['Putra', 'Putri'], true)) {
            $category = (stripos($category, 'women') !== false || stripos($category, 'putri') !== false) ? 'Putri' : 'Putra';
        }

        $logo = handleUpload('logo', UPLOAD_TEAM_DIR, 'team_' . preg_replace('/[^A-Za-z0-9]/', '', $code));

        $officials = json_decode($_POST['officials_json'] ?? '[]', true);
        if (!is_array($officials)) $officials = [];
        $players = json_decode($_POST['players_json'] ?? '[]', true);
        if (!is_array($players)) $players = [];

        $pdo->beginTransaction();
        try {
            if ($id > 0) {
                $currStmt = $pdo->prepare("SELECT logo FROM teams WHERE id = ?");
                $currStmt->execute([$id]);
                $curr = $currStmt->fetch();
                if (!$curr) {
                    throw new RuntimeException('Tim tidak ditemukan.');
                }
                $chk = $pdo->prepare("SELECT COUNT(*) FROM teams WHERE code = ? AND id != ?");
                $chk->execute([$code, $id]);
                if ((int)$chk->fetchColumn() > 0) {
                    throw new RuntimeException('Team Code "' . $code . '" sudah digunakan oleh tim lain.');
                }
                $finalLogo = $logo ?: $curr['logo'];

                $upd = $pdo->prepare("UPDATE teams SET
                    code=?, country=?, name=?, division=?, category=?,
                    jersey_color_1=?, jersey_color_2=?, jersey_color_3=?, logo=?
                    WHERE id=?");
                $upd->execute([$code, $country, $name, $division, $category, $jc1, $jc2, $jc3, $finalLogo, $id]);
                $teamId = $id;
            } else {
                $chk = $pdo->prepare("SELECT COUNT(*) FROM teams WHERE code = ?");
                $chk->execute([$code]);
                if ((int)$chk->fetchColumn() > 0) {
                    throw new RuntimeException('Team Code "' . $code . '" sudah digunakan.');
                }
                $ins = $pdo->prepare("INSERT INTO teams
                    (code, country, name, division, category, jersey_color_1, jersey_color_2, jersey_color_3, logo)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $ins->execute([$code, $country, $name, $division, $category, $jc1, $jc2, $jc3, $logo]);
                $teamId = (int)$pdo->lastInsertId();
            }

            // Replace officials
            $pdo->prepare("DELETE FROM team_officials WHERE team_id = ?")->execute([$teamId]);
            $offIns = $pdo->prepare("INSERT INTO team_officials (team_id, role, bench, full_name, sort_order) VALUES (?, ?, ?, ?, ?)");
            foreach ($officials as $idx => $o) {
                $oName = cleanStr($o['full_name'] ?? '');
                $oRole = cleanStr($o['role'] ?? '');
                $oBench = cleanStr($o['bench'] ?? $oRole);
                if ($oName === '' && $oRole === '') continue;
                $offIns->execute([$teamId, $oRole, $oBench, $oName, $idx + 1]);
            }

            // Replace players (enforce max 1 captain per team)
            $pdo->prepare("DELETE FROM team_players WHERE team_id = ?")->execute([$teamId]);
            $plyIns = $pdo->prepare("INSERT INTO team_players (team_id, is_captain, jersey_no, position, full_name, jersey_name, birth_date, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $captainAssigned = false;
            foreach ($players as $idx => $p) {
                $pName = cleanStr($p['full_name'] ?? '');
                $pNo = (int)($p['jersey_no'] ?? 0);
                if ($pName === '' && $pNo === 0) continue;
                $bDate = cleanStr($p['birth_date'] ?? '');
                $formattedBirth = null;
                if ($bDate !== '') {
                    $ts = strtotime($bDate);
                    if ($ts) $formattedBirth = date('Y-m-d', $ts);
                }
                $isCap = 0;
                if (!empty($p['is_captain']) && !$captainAssigned) {
                    $isCap = 1;
                    $captainAssigned = true;
                }
                $plyIns->execute([
                    $teamId,
                    $isCap,
                    $pNo,
                    strtoupper(cleanStr($p['position'] ?? '')),
                    $pName,
                    strtoupper(cleanStr($p['jersey_name'] ?? '')),
                    $formattedBirth,
                    $idx + 1
                ]);
            }

            $pdo->commit();
            syncTeamsJson();
            syncTournamentsJson();
            syncLiveScoreJson();
            jsonResponse(['ok' => true, 'message' => 'Data tim berhasil disimpan.', 'id' => $teamId]);
        } catch (Exception $inner) {
            $pdo->rollBack();
            throw $inner;
        }
    }

    if ($method === 'POST' && $action === 'delete') {
        $input = $_POST ?: readRequestJson();
        $id = (int)($input['id'] ?? 0);
        if ($id <= 0) {
            jsonResponse(['ok' => false, 'message' => 'ID tim tidak valid.'], 400);
        }
        $stmt = $pdo->prepare("DELETE FROM teams WHERE id = ?");
        $stmt->execute([$id]);
        syncTeamsJson();
        syncTournamentsJson();
        syncLiveScoreJson();
        jsonResponse(['ok' => true, 'message' => 'Tim berhasil dihapus.']);
    }

    jsonResponse(['ok' => false, 'message' => 'Aksi tidak dikenali.'], 400);
} catch (Exception $e) {
    jsonResponse(['ok' => false, 'message' => $e->getMessage()], 500);
}
