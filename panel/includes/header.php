<?php
require_once __DIR__ . '/auth.php';
requireAdminLogin();

$adminUser = $_SESSION['admin_user'] ?? ['name' => 'Admin'];
$pageTitle = $pageTitle ?? 'Admin Panel';
$activeNav = $activeNav ?? 'dashboard';
$basePrefix = getBaseUrlPrefix();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?> — Live Score Volleyball Profesional</title>
  <link rel="icon" type="image/png" href="<?= $basePrefix ?>/uploads/logo_pbvsi.png">
  <link rel="apple-touch-icon" href="<?= $basePrefix ?>/uploads/logo_pbvsi.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="<?= $basePrefix ?>/assets/css/volley.css?v=16">
  <script>window.VOLLEY_BASE = <?= json_encode($basePrefix) ?>;</script>
</head>
<body>

<header class="admin-topbar">
  <div class="topbar-left">
    <button type="button" class="topbar-burger" onclick="VolleyApp.toggleSidebar()" aria-label="Toggle Menu">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
    </button>
    <div class="topbar-brand">
      <img src="<?= $basePrefix ?>/uploads/logo_pbvsi.png" alt="PBVSI Logo" style="width:36px;height:36px;border-radius:50%;background:#fff;padding:1px;object-fit:contain;box-shadow:0 2px 8px rgba(0,0,0,0.22);flex-shrink:0;">
      <span><?= htmlspecialchars($pageTitle) ?></span>
    </div>
  </div>
  <div class="topbar-right">
    <a href="<?= $basePrefix ?>/scoreboard.php" target="_blank" class="topbar-chip hide-sm"><i class="fa-solid fa-tv"></i> TV Board</a>
    <a href="<?= $basePrefix ?>/index.php" target="_blank" class="topbar-chip"><i class="fa-solid fa-globe"></i> Public Live</a>
  </div>
</header>

<aside class="admin-sidebar" id="admin-sidebar">
  <div class="sidebar-section-label">Menu Utama</div>
  <a href="<?= $basePrefix ?>/panel/index.php" class="sidebar-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
    Dashboard (Live Score)
  </a>
  <a href="<?= $basePrefix ?>/panel/turnamen.php" class="sidebar-link <?= $activeNav === 'turnamen' ? 'active' : '' ?>">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg>
    Turnamen
  </a>

  <div class="sidebar-section-label">Operasional &amp; Tim</div>
  <a href="<?= $basePrefix ?>/panel/tim.php" class="sidebar-link <?= $activeNav === 'tim' ? 'active' : '' ?>">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
    Manajemen Tim
  </a>
  <a href="<?= $basePrefix ?>/panel/livescore.php" class="sidebar-link <?= $activeNav === 'livescore' ? 'active' : '' ?>">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="2"/><path d="M16.24 7.76a6 6 0 0 1 0 8.49m-8.48-.01a6 6 0 0 1 0-8.49m11.31-2.82a10 10 0 0 1 0 14.14m-14.14 0a10 10 0 0 1 0-14.14"/></svg>
    Live Score (Operator)
  </a>
  <a href="<?= $basePrefix ?>/panel/sponsors.php" class="sidebar-link <?= $activeNav === 'sponsors' ? 'active' : '' ?>">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="15" rx="2" ry="2"/><polyline points="17 2 12 7 7 2"/></svg>
    Sponsor &amp; TV Board
  </a>

  <div class="sidebar-footer">
    <div class="sidebar-section-label" style="padding-top:2px;">Sistem</div>
    <a href="<?= $basePrefix ?>/index.php" target="_blank" class="sidebar-link">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
      Lihat Website Publik
    </a>
    <a href="<?= $basePrefix ?>/setup.php" class="sidebar-link">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/><path d="M3 12c0 1.66 4 3 9 3s9-1.34 9-3"/></svg>
      Database &amp; Sync JSON
    </a>
    <div style="margin-top:6px;padding:10px 12px;border-radius:10px;background:#f2f9fe;border:1px solid #cde4f5;display:flex;align-items:center;justify-content:space-between;gap:8px;">
      <div style="min-width:0;">
        <div style="font-size:12.5px;font-weight:800;color:#312783;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($adminUser['name']) ?></div>
        <div style="font-size:11px;color:#4b5d8c;"><?= htmlspecialchars($adminUser['phone'] ?? '') ?></div>
      </div>
      <a href="<?= $basePrefix ?>/panel/logout.php" class="btn btn-danger btn-sm" style="padding:5px 10px;font-size:11.5px;">Logout</a>
    </div>
  </div>
</aside>
<div class="sidebar-backdrop" id="sidebar-backdrop"></div>

<main class="admin-main">
