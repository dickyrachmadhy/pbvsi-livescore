<?php
/**
 * Ultra-lightweight Public Read Endpoint
 * Serves separated JSON payloads directly (livescore, tournaments, teams)
 * so the frontend never queries heavy unrelated data.
 */
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/sync.php';

try {
    $type = $_GET['type'] ?? 'livescore';

    if ($type === 'livescore') {
        $path = DATA_DIR . DIRECTORY_SEPARATOR . 'livescore.json';
        if (!file_exists($path)) {
            syncLiveScoreJson();
        }
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        readfile($path);
        exit;
    }

    if ($type === 'tournaments') {
        $path = DATA_DIR . DIRECTORY_SEPARATOR . 'tournaments.json';
        if (!file_exists($path)) {
            syncTournamentsJson();
        }
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        readfile($path);
        exit;
    }

    if ($type === 'teams') {
        $path = DATA_DIR . DIRECTORY_SEPARATOR . 'teams.json';
        if (!file_exists($path)) {
            syncTeamsJson();
        }
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        readfile($path);
        exit;
    }

    if ($type === 'sponsors') {
        $path = DATA_DIR . DIRECTORY_SEPARATOR . 'sponsors.json';
        if (!file_exists($path)) {
            $pdo = getDB();
            $rows = $pdo->query("SELECT id, name, logo, sort_order, is_active FROM tv_sponsors WHERE is_active = 1 ORDER BY sort_order ASC, id ASC")->fetchAll();
            writeJsonAtomic($path, ['updated_at' => date('c'), 'count' => count($rows), 'sponsors' => $rows]);
        }
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        readfile($path);
        exit;
    }

    if ($type === 'sync_all') {
        $res = syncAllJson();
        jsonResponse([
            'ok' => true,
            'message' => 'Seluruh JSON terpisah berhasil disinkronkan.',
            'counts' => [
                'tournaments' => $res['tournaments']['count'],
                'teams' => $res['teams']['count'],
                'live' => $res['livescore']['live_count'],
            ],
        ]);
    }

    jsonResponse(['ok' => false, 'message' => 'Tipe data tidak dikenal.'], 400);
} catch (Exception $e) {
    jsonResponse(['ok' => false, 'message' => $e->getMessage()], 500);
}
