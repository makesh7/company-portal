<?php /* includes/sidebar_hr.php */ ?>
<div id="sidebarOverlay" class="sidebar-overlay"></div>
<aside id="portalSidebar" class="sidebar">
  <div class="sidebar-brand">
    <div class="brand-icon"><i class="fas fa-building"></i></div>
    <span class="brand-text">CorpPortal</span>
  </div>

  <div class="sidebar-label">HR Menu</div>
  <nav class="sidebar-nav">
    <a href="hr_dashboard.php" class="sidebar-item" data-page="hr_dashboard.php">
      <i class="fas fa-th-large"></i>
      <span class="nav-text">Dashboard</span>
    </a>
    <a href="hr_referrals.php" class="sidebar-item" data-page="hr_referrals.php">
      <i class="fas fa-users"></i>
      <span class="nav-text">Referrals</span>
    </a>
  </nav>

  <div class="sidebar-footer">
    <a href="logout.php" class="sidebar-item">
      <i class="fas fa-sign-out-alt"></i>
      <span class="nav-text">Logout</span>
    </a>
  </div>
</aside>
