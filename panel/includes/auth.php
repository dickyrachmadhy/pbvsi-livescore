<?php
/**
 * Admin Session Guard & Device Detection Helper
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once dirname(__DIR__, 2) . '/config/database.php';

function parseClientDevice($ua) {
    $ua = (string)$ua;
    $deviceType = 'Desktop';
    if (preg_match('/(tablet|ipad|playbook|silk)|(android(?!.*mobi))/i', $ua)) {
        $deviceType = 'Tablet';
    } elseif (preg_match('/(mobi|iphone|ipod|blackberry|opera mini|iemobile|wpdesktop|android)/i', $ua)) {
        $deviceType = 'Mobile';
    }

    $os = 'Unknown';
    if (preg_match('/windows nt 10/i', $ua)) $os = 'Windows 10/11';
    elseif (preg_match('/windows nt 6\.3/i', $ua)) $os = 'Windows 8.1';
    elseif (preg_match('/windows nt 6\.1/i', $ua)) $os = 'Windows 7';
    elseif (preg_match('/android\s*([0-9\.]+)/i', $ua, $m)) $os = 'Android ' . $m[1];
    elseif (preg_match('/android/i', $ua)) $os = 'Android';
    elseif (preg_match('/(iphone|ipad|ipod).*os\s*([0-9_]+)/i', $ua, $m)) $os = 'iOS ' . str_replace('_', '.', $m[2]);
    elseif (preg_match('/macintosh|mac os x/i', $ua)) $os = 'macOS';
    elseif (preg_match('/linux/i', $ua)) $os = 'Linux';

    $browser = 'Unknown';
    if (preg_match('/edg\/([0-9\.]+)/i', $ua, $m)) $browser = 'Edge ' . $m[1];
    elseif (preg_match('/opr\/([0-9\.]+)/i', $ua, $m)) $browser = 'Opera ' . $m[1];
    elseif (preg_match('/chrome\/([0-9\.]+)/i', $ua, $m)) $browser = 'Chrome ' . $m[1];
    elseif (preg_match('/firefox\/([0-9\.]+)/i', $ua, $m)) $browser = 'Firefox ' . $m[1];
    elseif (preg_match('/version\/([0-9\.]+).*safari/i', $ua, $m)) $browser = 'Safari ' . $m[1];
    elseif (preg_match('/safari/i', $ua)) $browser = 'Safari';

    return [
        'device_type' => $deviceType,
        'os' => $os,
        'browser' => $browser,
    ];
}

function getClientIp() {
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($parts[0]);
    }
    return $_SERVER['REMOTE_ADDR'] ?? '';
}

function requireAdminLogin() {
    if (empty($_SESSION['admin_user']) || empty($_SESSION['admin_user']['name'])) {
        $prefix = getBaseUrlPrefix();
        $next = $_SERVER['REQUEST_URI'] ?? ($prefix . '/panel/index.php');
        header('Location: ' . $prefix . '/panel/login.php?next=' . urlencode($next));
        exit;
    }
}
