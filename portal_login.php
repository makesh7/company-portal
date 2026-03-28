<?php
session_start();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>CorpPortal – Select Your Role</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <link href="assets/css/portal.css" rel="stylesheet">
</head>
<body>

<div class="role-selector-page">
  <div class="role-header">
    <div class="logo"><i class="fas fa-building"></i></div>
    <h1>CorpPortal</h1>
    <p>Enterprise Employee Management System<br>Select your role to continue</p>
  </div>

  <a href="index.php" style="
    display:inline-flex;align-items:center;gap:8px;
    color:rgba(255,255,255,0.65);text-decoration:none;
    font-size:0.82rem;font-weight:500;
    background:rgba(255,255,255,0.07);
    border:1px solid rgba(255,255,255,0.12);
    padding:8px 18px;border-radius:999px;
    margin-bottom:28px;
    transition:all 0.25s;position:relative;z-index:1;
  " onmouseover="this.style.color='#fff';this.style.background='rgba(255,255,255,0.12)'"
     onmouseout="this.style.color='rgba(255,255,255,0.65)';this.style.background='rgba(255,255,255,0.07)'">
    <i class="fas fa-arrow-left"></i> Back to Main Page
  </a>

  <div class="role-cards-grid">

    <!-- Employee -->
    <a href="employee_login.php" class="role-card-item">
      <div class="card-glow" style="background:#38bdf8;"></div>
      <div class="role-card-icon" style="background:#eff6ff; color:#3b82f6;">
        <i class="fas fa-user-tie"></i>
      </div>
      <h3>Employee</h3>
      <p>Access your tasks, submit referrals, and track your referral pipeline.</p>
      <div class="role-card-arrow"><i class="fas fa-arrow-right"></i></div>
    </a>

    <!-- Manager -->
    <a href="manager_login.php" class="role-card-item">
      <div class="card-glow" style="background:#f97316;"></div>
      <div class="role-card-icon" style="background:#fff7ed; color:#f97316;">
        <i class="fas fa-user-shield"></i>
      </div>
      <h3>Manager</h3>
      <p>View HR tasks, manage your team, assign work and track performance.</p>
      <div class="role-card-arrow"><i class="fas fa-arrow-right"></i></div>
    </a>

    <!-- HR -->
    <a href="hr_login.php" class="role-card-item">
      <div class="card-glow" style="background:#22c55e;"></div>
      <div class="role-card-icon" style="background:#f0fdf4; color:#22c55e;">
        <i class="fas fa-users-cog"></i>
      </div>
      <h3>HR</h3>
      <p>Manage referral pipelines, assign manager tasks, and oversee recruitment.</p>
      <div class="role-card-arrow"><i class="fas fa-arrow-right"></i></div>
    </a>

    <!-- CEO -->
    <a href="ceo_login.php" class="role-card-item">
      <div class="card-glow" style="background:#a855f7;"></div>
      <div class="role-card-icon" style="background:#faf5ff; color:#a855f7;">
        <i class="fas fa-crown"></i>
      </div>
      <h3>CEO</h3>
      <p>Full company analytics dashboard — employees, workflows, and referrals.</p>
      <div class="role-card-arrow"><i class="fas fa-arrow-right"></i></div>
    </a>

  </div>

  <p style="color:rgba(255,255,255,0.3); font-size:12px; margin-top:48px; position:relative; z-index:1;">
    &copy; <?php echo date('Y'); ?> CorpPortal &mdash; Secure Enterprise HR System
  </p>
</div>

</body>
</html>
