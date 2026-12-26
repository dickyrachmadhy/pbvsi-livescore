<?php
/**
 * TV Board Sponsorship Logos API
 * Upload, list, reorder, toggle & delete sponsor images displayed on top of scoreboard.php
 */
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/sync.php';

function syncSponsorsJson($pdo) {
    $rows = $pdo->query("SELECT id, name, logo, sort_order, is_active FROM tv_sponsors WHERE is_active = 1 ORDER BY sort_order ASC, id ASC")->fetchAll();
    $payload = [
        'updated_at' => date('c'),
        'count' => count($rows),
        'sponsors' => $rows,
    ];
    writeJsonAtomic(DATA_DIR . DIRECTORY_SEPARATOR . 'sponsors.json', $payload);
    return $payload;
}

try {
    $pdo = getDB();
    $action = $_REQUEST['action'] ?? 'list';
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET' && $action === 'list') {
        $rows = $pdo->query("SELECT * FROM tv_sponsors ORDER BY sort_order ASC, id ASC")->fetchAll();
        jsonResponse(['ok' => true, 'data' => $rows]);
    }

    if ($method === 'POST' && $action === 'upload') {
        if (!isset($_FILES['logos']) && !isset($_FILES['logo'])) {
            jsonResponse(['ok' => false, 'message' => 'Pilih minimal 1 gambar sponsor.'], 422);
        }

        $maxOrder = (int)$pdo->query("SELECT COALESCE(MAX(sort_order), 0) FROM tv_sponsors")->fetchColumn();
        $inserted = [];
        $ins = $pdo->prepare("INSERT INTO tv_sponsors (name, logo, sort_order, is_active) VALUES (?, ?, ?, 1)");

        // Single upload
        if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $path = handleUpload('logo', UPLOAD_SPONSOR_DIR, 'sponsor');
            $name = cleanStr($_POST['name'] ?? pathinfo($_FILES['logo']['name'], PATHINFO_FILENAME));
            $maxOrder++;
            $ins->execute([$name, $path, $maxOrder]);
            $inserted[] = (int)$pdo->lastInsertId();
        }

        // Multiple upload
        if (isset($_FILES['logos']) && is_array($_FILES['logos']['name'])) {
            $count = count($_FILES['logos']['name']);
            for ($i = 0; $i < $count; $i++) {
                if ($_FILES['logos']['error'][$i] !== UPLOAD_ERR_OK) continue;
                $_FILES['_tmp_sponsor'] = [
                    'name' => $_FILES['logos']['name'][$i],
                    'type' => $_FILES['logos']['type'][$i],
                    'tmp_name' => $_FILES['logos']['tmp_name'][$i],
                    'error' => $_FILES['logos']['error'][$i],
                    'size' => $_FILES['logos']['size'][$i],
                ];
                $path = handleUpload('_tmp_sponsor', UPLOAD_SPONSOR_DIR, 'sponsor');
                $name = cleanStr($_POST['name'] ?? pathinfo($_FILES['logos']['name'][$i], PATHINFO_FILENAME));
                $maxOrder++;
                $ins->execute([$name, $path, $maxOrder]);
                $inserted[] = (int)$pdo->lastInsertId();
            }
            unset($_FILES['_tmp_sponsor']);
        }

        if (empty($inserted)) {
            jsonResponse(['ok' => false, 'message' => 'Tidak ada file valid yang berhasil diunggah.'], 422);
        }

        syncSponsorsJson($pdo);
        jsonResponse(['ok' => true, 'message' => count($inserted) . ' logo sponsor berhasil ditambahkan!', 'ids' => $inserted]);
    }

    if ($method === 'POST' && $action === 'toggle') {
        $input = $_POST ?: readRequestJson();
        $id = (int)($input['id'] ?? 0);
        if ($id <= 0) jsonResponse(['ok' => false, 'message' => 'ID sponsor tidak valid.'], 400);
        $pdo->prepare("UPDATE tv_sponsors SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?")->execute([$id]);
        syncSponsorsJson($pdo);
        jsonResponse(['ok' => true, 'message' => 'Status sponsor diperbarui.']);
    }

    if ($method === 'POST' && $action === 'update_name') {
        $input = $_POST ?: readRequestJson();
        $id = (int)($input['id'] ?? 0);
        $name = cleanStr($input['name'] ?? '');
        $sortOrder = (int)($input['sort_order'] ?? 0);
        if ($id <= 0) jsonResponse(['ok' => false, 'message' => 'ID sponsor tidak valid.'], 400);
        $pdo->prepare("UPDATE tv_sponsors SET name = ?, sort_order = ? WHERE id = ?")->execute([$name, $sortOrder, $id]);
        syncSponsorsJson($pdo);
        jsonResponse(['ok' => true, 'message' => 'Data sponsor disimpan.']);
    }

    if ($method === 'POST' && $action === 'delete') {
        $input = $_POST ?: readRequestJson();
        $id = (int)($input['id'] ?? 0);
        if ($id <= 0) jsonResponse(['ok' => false, 'message' => 'ID sponsor tidak valid.'], 400);
        $stmt = $pdo->prepare("SELECT logo FROM tv_sponsors WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row && $row['logo']) {
            $full = BASE_DIR . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $row['logo']);
            if (is_file($full)) @unlink($full);
        }
        $pdo->prepare("DELETE FROM tv_sponsors WHERE id = ?")->execute([$id]);
        syncSponsorsJson($pdo);
        jsonResponse(['ok' => true, 'message' => 'Logo sponsor dihapus.']);
    }

    jsonResponse(['ok' => false, 'message' => 'Aksi tidak dikenali.'], 400);
} catch (Exception $e) {
    jsonResponse(['ok' => false, 'message' => $e->getMessage()], 500);
}
