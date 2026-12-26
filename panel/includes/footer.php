</main>

<!-- Mobile VMS Bottom Navigation Bar (<= 991px) -->
<nav class="vms-bottom-nav" aria-label="Navigasi Mobile VMS">
  <a href="<?= $basePrefix ?>/panel/index.php" class="vms-bnav-item <?= ($activeNav ?? '') === 'dashboard' ? 'active' : '' ?>">
    <i class="fa-solid fa-table-cells-large"></i>
    <span>Dashboard</span>
  </a>
  <a href="<?= $basePrefix ?>/panel/turnamen.php" class="vms-bnav-item <?= ($activeNav ?? '') === 'turnamen' ? 'active' : '' ?>">
    <i class="fa-solid fa-trophy"></i>
    <span>Turnamen</span>
  </a>
  <a href="<?= $basePrefix ?>/panel/livescore.php" class="vms-bnav-item vms-bnav-center <?= ($activeNav ?? '') === 'livescore' ? 'active' : '' ?>">
    <span class="vms-center-fab">
      <i class="fa-solid fa-tower-broadcast"></i>
    </span>
    <span>Operator</span>
  </a>
  <a href="<?= $basePrefix ?>/panel/tim.php" class="vms-bnav-item <?= ($activeNav ?? '') === 'tim' ? 'active' : '' ?>">
    <i class="fa-solid fa-users"></i>
    <span>Tim</span>
  </a>
  <a href="<?= $basePrefix ?>/panel/sponsors.php" class="vms-bnav-item <?= ($activeNav ?? '') === 'sponsors' ? 'active' : '' ?>">
    <i class="fa-solid fa-tv"></i>
    <span>TV Board</span>
  </a>
</nav>

<div id="toast-container"></div>
<script src="<?= $basePrefix ?>/assets/js/volley-utils.js?v=14"></script>
</body>
</html>
