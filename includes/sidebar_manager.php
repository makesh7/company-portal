<?php /* includes/sidebar_manager.php */ ?>
<div id="sidebarOverlay" class="sidebar-overlay"></div>
<aside id="portalSidebar" class="sidebar">
  <div class="sidebar-brand">
    <div class="brand-icon"><i class="fas fa-building"></i></div>
    <span class="brand-text">CorpPortal</span>
  </div>

  <div class="sidebar-label">Manager Menu</div>
  <nav class="sidebar-nav">
    <a href="manager_dashboard.php" class="sidebar-item" data-page="manager_dashboard.php">
      <i class="fas fa-th-large"></i>
      <span class="nav-text">Dashboard</span>
    </a>
  </nav>

  <div class="sidebar-footer">
    <a href="logout.php" class="sidebar-item">
      <i class="fas fa-sign-out-alt"></i>
      <span class="nav-text">Logout</span>
    </a>
  </div>
</aside>
