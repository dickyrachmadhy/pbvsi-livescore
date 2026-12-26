<?php
require_once __DIR__ . '/includes/auth.php';

$basePrefix = getBaseUrlPrefix();
$nextUrl = $_GET['next'] ?? ($basePrefix . '/panel/index.php');
// Prevent external open redirects
if (strpos($nextUrl, '/') !== 0 || strpos($nextUrl, '//') === 0) {
    $nextUrl = $basePrefix . '/panel/index.php';
}

if (!empty($_SESSION['admin_user'])) {
    header('Location: ' . $nextUrl);
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = cleanStr($_POST['full_name'] ?? '');
    $phoneRaw = cleanStr($_POST['phone'] ?? '');
    $phone = preg_replace('/[^0-9+\-\s]/', '', $phoneRaw);
    $digitsOnly = preg_replace('/\D/', '', $phone);
    $screenSize = cleanStr($_POST['screen_size'] ?? '');
    $postNext = $_POST['next'] ?? $nextUrl;
    if (strpos($postNext, '/') !== 0 || strpos($postNext, '//') === 0) {
        $postNext = $basePrefix . '/panel/index.php';
    }

    if ($name === '' || mb_strlen($name) < 2) {
        $error = 'Mohon masukkan Nama Lengkap Anda.';
    } elseif (strlen($digitsOnly) < 8 || strlen($digitsOnly) > 16) {
        $error = 'Mohon masukkan Nomor Telepon yang valid (8–16 digit).';
    } else {
        try {
            $pdo = getDB();
            $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
            $dev = parseClientDevice($ua);
            $ip = getClientIp();
            session_regenerate_id(true);
            $sid = session_id();

            $stmt = $pdo->prepare("INSERT INTO admin_login_logs
                (full_name, phone, device_type, os, browser, screen_size, user_agent, ip_address, session_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $name,
                $phone,
                $dev['device_type'],
                $dev['os'],
                $dev['browser'],
                substr($screenSize, 0, 30),
                $ua,
                $ip,
                $sid,
            ]);
            $logId = (int)$pdo->lastInsertId();

            $_SESSION['admin_user'] = [
                'name' => $name,
                'phone' => $phone,
                'log_id' => $logId,
                'login_at' => date('Y-m-d H:i:s'),
            ];

            header('Location: ' . $postNext);
            exit;
        } catch (Exception $e) {
            $error = 'Tidak dapat memproses login: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login Admin Panel — LIVE SCORE PBVSI</title>
  <link rel="icon" type="image/png" href="<?= $basePrefix ?>/uploads/logo_pbvsi.png">
  <link rel="apple-touch-icon" href="<?= $basePrefix ?>/uploads/logo_pbvsi.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="<?= $basePrefix ?>/assets/css/volley.css?v=14">
  <style>
    body.login-page {
      min-height: 100vh;
      margin: 0;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
      background:
        radial-gradient(circle at 15% 20%, rgba(0, 169, 232, 0.34), transparent 42%),
        radial-gradient(circle at 85% 80%, rgba(153, 215, 247, 0.25), transparent 45%),
        linear-gradient(135deg, #291F6C 0%, #312783 45%, #25378D 72%, #0057A5 100%);
    }
    .login-card {
      width: 100%;
      max-width: 420px;
      background: #ffffff;
      border-radius: 22px;
      border: 2px solid #99D7F7;
      box-shadow: 0 28px 64px rgba(15, 10, 48, 0.42);
      overflow: hidden;
    }
    .login-head {
      background: linear-gradient(135deg, #291F6C 0%, #312783 55%, #0057A5 100%);
      color: #fff;
      text-align: center;
      padding: 28px 24px 22px;
    }
    .login-head img {
      width: 72px; height: 72px;
      border-radius: 50%;
      background: #fff;
      padding: 3px;
      object-fit: contain;
      margin: 0 auto 12px;
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.25);
    }
    .login-head h1 {
      margin: 0;
      font-size: 20px;
      font-weight: 900;
      letter-spacing: 0.02em;
    }
    .login-head p {
      margin: 5px 0 0;
      font-size: 13px;
      color: #99D7F7;
      font-weight: 600;
    }
    .login-body { padding: 24px 26px 26px; }
    .login-err {
      background: #fee2e2;
      color: #991b1b;
      border: 1px solid #fca5a5;
      border-radius: 10px;
      padding: 10px 13px;
      font-size: 13px;
      font-weight: 600;
      margin-bottom: 16px;
    }
    .login-submit {
      width: 100%;
      padding: 12px;
      font-size: 14.5px;
      border-radius: 12px;
      margin-top: 6px;
    }
    .login-back {
      display: block;
      text-align: center;
      margin-top: 16px;
      font-size: 13px;
      font-weight: 700;
      color: #0057A5;
    }
    .login-back:hover { text-decoration: underline; }
  </style>
</head>
<body class="login-page">
  <div class="login-card">
    <div class="login-head">
      <img src="<?= $basePrefix ?>/uploads/logo_pbvsi.png" alt="PBVSI Logo">
      <h1>Admin Panel PBVSI</h1>
      <p>Live Score Volleyball Profesional</p>
    </div>

    <div class="login-body">
      <?php if ($error): ?>
        <div class="login-err"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="post" autocomplete="on">
        <input type="hidden" name="next" value="<?= htmlspecialchars($nextUrl) ?>">
        <input type="hidden" name="screen_size" id="hidden-screen-size" value="">

        <div class="form-group">
          <label class="form-label" for="full_name">Nama Lengkap <span class="req">*</span></label>
          <input type="text" id="full_name" name="full_name" class="form-control"
                 placeholder="Masukkan nama Anda"
                 value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>"
                 required autofocus>
        </div>

        <div class="form-group">
          <label class="form-label" for="phone">Nomor Telepon <span class="req">*</span></label>
          <input type="tel" id="phone" name="phone" class="form-control"
                 placeholder="Contoh: 081234567890"
                 inputmode="tel"
                 value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
                 required>
        </div>

        <button type="submit" class="btn btn-primary login-submit">Masuk ke Admin Panel <i class="fa-solid fa-arrow-right"></i></button>
      </form>

      <a href="<?= $basePrefix ?>/index.php" class="login-back"><i class="fa-solid fa-arrow-left"></i> Kembali ke Live Score Publik</a>
    </div>
  </div>

  <script>
    (function () {
      var el = document.getElementById('hidden-screen-size');
      if (el && window.screen) {
        el.value = window.screen.width + 'x' + window.screen.height;
      }
    })();
  </script>
</body>
</html>
