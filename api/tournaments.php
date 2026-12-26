<?php
/**
 * Tournaments CRUD API
 * Supports multipart/form-data (for uploading 3 logos: logo_left, logo_banner, logo_right)
 */
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/sync.php';

try {
    $pdo = getDB();
    $action = $_REQUEST['action'] ?? '';
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET' && ($action === '' || $action === 'list')) {
        $status = cleanStr($_GET['status'] ?? '');
        $q = cleanStr($_GET['q'] ?? '');
        $prov = cleanStr($_GET['province'] ?? '');
        $date = cleanStr($_GET['date'] ?? '');

        $where = [];
        $params = [];

        if ($status !== '' && $status !== 'ALL') {
            $where[] = 't.status = ?';
            $params[] = $status;
        }
        if ($q !== '') {
            $where[] = 't.name LIKE ?';
            $params[] = '%' . $q . '%';
        }
        if ($prov !== '') {
            $where[] = '(t.province LIKE ? OR t.venue LIKE ?)';
            $params[] = '%' . $prov . '%';
            $params[] = '%' . $prov . '%';
        }
        if ($date !== '') {
            $where[] = '(t.start_date LIKE ? OR t.end_date LIKE ?)';
            $params[] = '%' . $date . '%';
            $params[] = '%' . $date . '%';
        }

        $sql = "SELECT t.*,
            (SELECT COUNT(*) FROM tournament_phases p WHERE p.tournament_id = t.id) AS phase_count,
            (SELECT COUNT(*) FROM matches m WHERE m.tournament_id = t.id) AS match_count,
            (SELECT COUNT(*) FROM matches m WHERE m.tournament_id = t.id AND m.status = 'live') AS live_count
            FROM tournaments t";
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY t.start_date DESC, t.id DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        jsonResponse(['ok' => true, 'data' => $rows]);
    }

    if ($method === 'GET' && $action === 'detail') {
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            jsonResponse(['ok' => false, 'message' => 'ID turnamen tidak valid.'], 400);
        }

        $jsonPath = DATA_DIR . DIRECTORY_SEPARATOR . 'tournaments.json';
        if (!file_exists($jsonPath)) {
            syncTournamentsJson();
        }
        $all = json_decode(file_get_contents($jsonPath), true);
        $found = null;
        if (is_array($all) && isset($all['tournaments'])) {
            foreach ($all['tournaments'] as $t) {
                if ((int)$t['id'] === $id) {
                    $found = $t;
                    break;
                }
            }
        }
        if (!$found) {
            // Re-sync in case JSON was stale
            $all = syncTournamentsJson();
            foreach ($all['tournaments'] as $t) {
                if ((int)$t['id'] === $id) {
                    $found = $t;
                    break;
                }
            }
        }
        if (!$found) {
            jsonResponse(['ok' => false, 'message' => 'Turnamen tidak ditemukan.'], 404);
        }

        jsonResponse(['ok' => true, 'data' => $found]);
    }

    if ($method === 'POST' && ($action === 'create' || $action === 'update')) {
        $id = (int)($_POST['id'] ?? 0);
        $name = cleanStr($_POST['name'] ?? '');
        $province = cleanStr($_POST['province'] ?? '');
        $venue = cleanStr($_POST['venue'] ?? '');
        $startDate = cleanStr($_POST['start_date'] ?? '');
        $endDate = cleanStr($_POST['end_date'] ?? '');
        $division = cleanStr($_POST['division'] ?? 'Man');
        $category = cleanStr($_POST['category'] ?? 'Senior');
        $status = cleanStr($_POST['status'] ?? 'Aktif');

        if ($name === '' || $province === '' || $venue === '' || $startDate === '' || $endDate === '') {
            jsonResponse(['ok' => false, 'message' => 'Mohon lengkapi semua field bertanda bintang (*).'], 422);
        }

        if (!in_array($division, ['Man', 'Women'], true)) {
            $division = 'Man';
        }
        if (!in_array($status, ['Aktif', 'Akan Datang', 'Selesai', 'Draft'], true)) {
            $status = 'Aktif';
        }
        if ($category === '') {
            $category = 'Senior';
        }

        $logoLeft = handleUpload('logo_left', UPLOAD_TOURNAMENT_DIR, 'left');
        $logoBanner = handleUpload('logo_banner', UPLOAD_TOURNAMENT_DIR, 'banner');
        $logoRight = handleUpload('logo_right', UPLOAD_TOURNAMENT_DIR, 'right');

        if ($action === 'create') {
            $stmt = $pdo->prepare("INSERT INTO tournaments
                (name, province, venue, start_date, end_date, division, category, status, logo_left, logo_banner, logo_right)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $name, $province, $venue, $startDate, $endDate,
                $division, $category, $status, $logoLeft, $logoBanner, $logoRight
            ]);
            $newId = (int)$pdo->lastInsertId();
            syncTournamentsJson();
            syncLiveScoreJson();
            jsonResponse(['ok' => true, 'message' => 'Turnamen berhasil dibuat.', 'id' => $newId]);
        } else {
            if ($id <= 0) {
                jsonResponse(['ok' => false, 'message' => 'ID turnamen tidak valid.'], 400);
            }
            $currStmt = $pdo->prepare("SELECT logo_left, logo_banner, logo_right FROM tournaments WHERE id = ?");
            $currStmt->execute([$id]);
            $curr = $currStmt->fetch();
            if (!$curr) {
                jsonResponse(['ok' => false, 'message' => 'Turnamen tidak ditemukan.'], 404);
            }

            $finalLeft = $logoLeft ?: $curr['logo_left'];
            $finalBanner = $logoBanner ?: $curr['logo_banner'];
            $finalRight = $logoRight ?: $curr['logo_right'];

            if (!empty($_POST['remove_logo_left'])) $finalLeft = null;
            if (!empty($_POST['remove_logo_banner'])) $finalBanner = null;
            if (!empty($_POST['remove_logo_right'])) $finalRight = null;

            $stmt = $pdo->prepare("UPDATE tournaments SET
                name=?, province=?, venue=?, start_date=?, end_date=?,
                division=?, category=?, status=?, logo_left=?, logo_banner=?, logo_right=?
                WHERE id=?");
            $stmt->execute([
                $name, $province, $venue, $startDate, $endDate,
                $division, $category, $status, $finalLeft, $finalBanner, $finalRight, $id
            ]);
            syncTournamentsJson();
            syncLiveScoreJson();
            jsonResponse(['ok' => true, 'message' => 'Turnamen berhasil diperbarui.', 'id' => $id]);
        }
    }

    if ($method === 'POST' && $action === 'delete') {
        $input = $_POST ?: readRequestJson();
        $id = (int)($input['id'] ?? 0);
        if ($id <= 0) {
            jsonResponse(['ok' => false, 'message' => 'ID turnamen tidak valid.'], 400);
        }
        $stmt = $pdo->prepare("DELETE FROM tournaments WHERE id = ?");
        $stmt->execute([$id]);
        syncTournamentsJson();
        syncLiveScoreJson();
        jsonResponse(['ok' => true, 'message' => 'Turnamen berhasil dihapus.']);
    }

    jsonResponse(['ok' => false, 'message' => 'Aksi tidak dikenali.'], 400);
} catch (Exception $e) {
    jsonResponse(['ok' => false, 'message' => $e->getMessage()], 500);
}
