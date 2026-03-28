<?php /* includes/sidebar_employee.php */ ?>
<div id="sidebarOverlay" class="sidebar-overlay"></div>
<aside id="portalSidebar" class="sidebar">
  <div class="sidebar-brand">
    <div class="brand-icon"><i class="fas fa-building"></i></div>
    <span class="brand-text">CorpPortal</span>
  </div>

  <div class="sidebar-label">Main Menu</div>
  <nav class="sidebar-nav">
    <a href="employee_dashboard.php" class="sidebar-item" data-page="employee_dashboard.php">
      <i class="fas fa-th-large"></i>
      <span class="nav-text">Dashboard</span>
    </a>
    <a href="employee_referral.php" class="sidebar-item" data-page="employee_referral.php">
      <i class="fas fa-user-plus"></i>
      <span class="nav-text">Submit Referral</span>
    </a>
    <a href="employee_referral_status.php" class="sidebar-item" data-page="employee_referral_status.php">
      <i class="fas fa-search"></i>
      <span class="nav-text">Track Referrals</span>
    </a>
  </nav>

  <div class="sidebar-footer">
    <a href="logout.php" class="sidebar-item">
      <i class="fas fa-sign-out-alt"></i>
      <span class="nav-text">Logout</span>
    </a>
  </div>
</aside>
