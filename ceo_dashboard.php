<?php
session_start();
require 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'ceo') {
    header("Location: ceo_login.php");
    exit();
}

/* ── Stats ─────────────────────────────────── */
$total_employees  = $conn->query("SELECT COUNT(*) AS c FROM employees")->fetch_assoc()['c'];
$total_managers   = $conn->query("SELECT COUNT(*) AS c FROM managers")->fetch_assoc()['c'];
$total_hr         = $conn->query("SELECT COUNT(*) AS c FROM hrs")->fetch_assoc()['c'];
$total_ceos       = $conn->query("SELECT COUNT(*) AS c FROM ceos")->fetch_assoc()['c'];

$total_hr_tasks   = $conn->query("SELECT COUNT(*) AS c FROM hr_tasks")->fetch_assoc()['c'];
$pend_hr          = $conn->query("SELECT COUNT(*) AS c FROM hr_tasks WHERE status='Pending'")->fetch_assoc()['c'];
$prog_hr          = $conn->query("SELECT COUNT(*) AS c FROM hr_tasks WHERE status='In Progress'")->fetch_assoc()['c'];
$done_hr          = $conn->query("SELECT COUNT(*) AS c FROM hr_tasks WHERE status='Completed'")->fetch_assoc()['c'];

$total_emp_tasks  = $conn->query("SELECT COUNT(*) AS c FROM employee_tasks")->fetch_assoc()['c'];
$pend_emp         = $conn->query("SELECT COUNT(*) AS c FROM employee_tasks WHERE status='Pending'")->fetch_assoc()['c'];
$prog_emp         = $conn->query("SELECT COUNT(*) AS c FROM employee_tasks WHERE status='In Progress'")->fetch_assoc()['c'];
$done_emp         = $conn->query("SELECT COUNT(*) AS c FROM employee_tasks WHERE status='Completed'")->fetch_assoc()['c'];

$total_referrals  = $conn->query("SELECT COUNT(*) AS c FROM referrals")->fetch_assoc()['c'];
$submitted_ref    = $conn->query("SELECT COUNT(*) AS c FROM referrals WHERE status='Submitted'")->fetch_assoc()['c'];
$selected_ref     = $conn->query("SELECT COUNT(*) AS c FROM referrals WHERE status='Resume Selected'")->fetch_assoc()['c'];
$interview_ref    = $conn->query("SELECT COUNT(*) AS c FROM referrals WHERE status='Interview Scheduled'")->fetch_assoc()['c'];
$hired_ref        = $conn->query("SELECT COUNT(*) AS c FROM referrals WHERE status='Hired'")->fetch_assoc()['c'];
$rejected_ref     = $conn->query("SELECT COUNT(*) AS c FROM referrals WHERE status='Rejected'")->fetch_assoc()['c'];

$total_done       = $done_hr + $done_emp;
$total_all        = $total_hr_tasks + $total_emp_tasks;
$progress_pct     = $total_all > 0 ? round(($total_done / $total_all) * 100) : 0;

/* ── Latest records ─────────────────────────── */
$latest_hr_tasks = $conn->query("
    SELECT ht.*, h.name AS hr_name, m.name AS mgr_name, m.mgr_id
    FROM hr_tasks ht JOIN hrs h ON ht.hr_id = h.id
    JOIN managers m ON ht.manager_id = m.id
    ORDER BY ht.created_at DESC LIMIT 5");

$latest_emp_tasks = $conn->query("
    SELECT et.*, e.name AS emp_name, e.emp_id, m.name AS mgr_name
    FROM employee_tasks et JOIN employees e ON et.employee_id = e.id
    JOIN managers m ON et.manager_id = m.id
    ORDER BY et.created_at DESC LIMIT 5");

$latest_referrals = $conn->query("
    SELECT r.*, e.name AS emp_name, e.emp_id
    FROM referrals r JOIN employees e ON r.employee_id = e.id
    ORDER BY r.created_at DESC LIMIT 5");

$name_parts = explode(' ', $_SESSION['name']);
$initials = strtoupper(substr($name_parts[0], 0, 1) . (isset($name_parts[1]) ? substr($name_parts[1], 0, 1) : ''));
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>CEO Dashboard – CorpPortal</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <link href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css" rel="stylesheet">
  <link href="assets/css/portal.css" rel="stylesheet">
  <style>
    /* CEO-specific progress ring */
    .progress-ring-wrap {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      height: 100%;
    }
    .progress-ring-val {
      font-size: 42px;
      font-weight: 800;
      background: linear-gradient(135deg, var(--color-primary), #818cf8);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
    }
  </style>
</head>
<body>
<div class="portal-wrapper">
  <?php include 'includes/sidebar_ceo.php'; ?>

  <div class="main-content" id="mainContent">
    <header class="topbar">
      <div class="topbar-left">
        <button class="sidebar-toggle-btn" id="sidebarToggle"><i class="fas fa-bars"></i></button>
        <div class="topbar-breadcrumb"><strong>CEO Dashboard</strong> <span style="margin:0 6px;color:var(--color-border);">|</span> Company Overview</div>
      </div>
      <div class="topbar-right">
        <div class="topbar-icon-btn"><i class="fas fa-bell"></i></div>
        <div style="display:flex;align-items:center;gap:10px;">
          <div class="topbar-avatar" style="background:linear-gradient(135deg,#a855f7,#e879f9);"><?php echo $initials; ?></div>
          <div>
            <div class="topbar-user-name"><?php echo htmlspecialchars($_SESSION['name']); ?></div>
            <div class="topbar-user-role">CEO – <?php echo htmlspecialchars($_SESSION['ceo_id']); ?></div>
          </div>
        </div>
        <a href="logout.php" class="btn-secondary-custom" style="font-size:12px;padding:7px 14px;"><i class="fas fa-sign-out-alt"></i> Logout</a>
      </div>
    </header>

    <main class="page-body">
      <div class="page-header">
        <div class="section-chip" style="background:#faf5ff;color:#a855f7;">CEO Control Center</div>
        <h1>Company Portfolio Overview</h1>
        <p>Real-time view of your company's teams, task workflows, and talent acquisition pipeline.</p>
      </div>

      <!-- Organization Stats -->
      <div class="section-chip" style="margin-bottom:12px;">Organization Snapshot</div>
      <div class="stats-grid" style="margin-bottom:28px;">
        <div class="stat-card">
          <div class="stat-icon blue"><i class="fas fa-user-tie"></i></div>
          <div class="stat-info"><div class="stat-value"><?php echo $total_employees; ?></div><div class="stat-label">Total Employees</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon amber"><i class="fas fa-user-shield"></i></div>
          <div class="stat-info"><div class="stat-value"><?php echo $total_managers; ?></div><div class="stat-label">Managers</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon green"><i class="fas fa-users-cog"></i></div>
          <div class="stat-info"><div class="stat-value"><?php echo $total_hr; ?></div><div class="stat-label">HR Members</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon purple"><i class="fas fa-crown"></i></div>
          <div class="stat-info"><div class="stat-value"><?php echo $total_ceos; ?></div><div class="stat-label">CEO Accounts</div></div>
        </div>
      </div>

      <!-- Workflow + Charts -->
      <div class="section-chip" style="margin-bottom:12px;">Workflow Analytics</div>
      <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:18px;margin-bottom:28px;">

        <!-- HR Tasks card -->
        <div class="panel" style="margin-bottom:0;">
          <div class="panel-header"><h5><i class="fas fa-sitemap" style="color:#0ea5e9;margin-right:8px;"></i>HR → Manager Tasks</h5></div>
          <div class="panel-body">
            <div style="font-size:32px;font-weight:800;color:var(--color-text);"><?php echo $total_hr_tasks; ?></div>
            <div style="margin-top:12px;display:flex;flex-direction:column;gap:8px;">
              <div style="display:flex;justify-content:space-between;align-items:center;">
                <span class="badge-status badge-pending">Pending</span>
                <span style="font-weight:700;"><?php echo $pend_hr; ?></span>
              </div>
              <div style="display:flex;justify-content:space-between;align-items:center;">
                <span class="badge-status badge-progress">In Progress</span>
                <span style="font-weight:700;"><?php echo $prog_hr; ?></span>
              </div>
              <div style="display:flex;justify-content:space-between;align-items:center;">
                <span class="badge-status badge-completed">Completed</span>
                <span style="font-weight:700;"><?php echo $done_hr; ?></span>
              </div>
            </div>
          </div>
        </div>

        <!-- Employee Tasks card -->
        <div class="panel" style="margin-bottom:0;">
          <div class="panel-header"><h5><i class="fas fa-tasks" style="color:#f59e0b;margin-right:8px;"></i>Manager → Employee Tasks</h5></div>
          <div class="panel-body">
            <div style="font-size:32px;font-weight:800;color:var(--color-text);"><?php echo $total_emp_tasks; ?></div>
            <div style="margin-top:12px;display:flex;flex-direction:column;gap:8px;">
              <div style="display:flex;justify-content:space-between;align-items:center;">
                <span class="badge-status badge-pending">Pending</span>
                <span style="font-weight:700;"><?php echo $pend_emp; ?></span>
              </div>
              <div style="display:flex;justify-content:space-between;align-items:center;">
                <span class="badge-status badge-progress">In Progress</span>
                <span style="font-weight:700;"><?php echo $prog_emp; ?></span>
              </div>
              <div style="display:flex;justify-content:space-between;align-items:center;">
                <span class="badge-status badge-completed">Completed</span>
                <span style="font-weight:700;"><?php echo $done_emp; ?></span>
              </div>
            </div>
          </div>
        </div>

        <!-- Completion Rate -->
        <div class="panel" style="margin-bottom:0;">
          <div class="panel-header"><h5><i class="fas fa-tachometer-alt" style="color:#a855f7;margin-right:8px;"></i>Portfolio Health</h5></div>
          <div class="panel-body">
            <div class="progress-ring-wrap">
              <div class="progress-ring-val"><?php echo $progress_pct; ?>%</div>
              <div class="td-sub" style="margin-top:6px;text-align:center;">Overall task completion rate<br>(HR + Employee tasks)</div>
              <div style="width:100%;background:#f1f5f9;border-radius:999px;height:8px;margin-top:16px;">
                <div style="width:<?php echo $progress_pct; ?>%;background:linear-gradient(90deg,#6366f1,#a855f7);border-radius:999px;height:8px;transition:width 1s;"></div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Charts Row -->
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-bottom:28px;">

        <!-- Bar chart: Task breakdown -->
        <div class="panel" style="margin-bottom:0;">
          <div class="panel-header"><h5><i class="fas fa-chart-bar" style="color:#6366f1;margin-right:8px;"></i>Task Completion by Category</h5></div>
          <div class="panel-body">
            <div class="chart-container"><canvas id="taskBarChart"></canvas></div>
          </div>
        </div>

        <!-- Doughnut chart: Referral pipeline -->
        <div class="panel" style="margin-bottom:0;">
          <div class="panel-header"><h5><i class="fas fa-chart-pie" style="color:#22c55e;margin-right:8px;"></i>Referral Pipeline Breakdown</h5></div>
          <div class="panel-body">
            <div class="chart-container"><canvas id="referralDonut"></canvas></div>
          </div>
        </div>
      </div>

      <!-- Latest Tables Row -->
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-bottom:28px;">

        <!-- Latest HR Tasks -->
        <div class="panel" style="margin-bottom:0;">
          <div class="panel-header"><h5><i class="fas fa-history" style="color:#0ea5e9;margin-right:8px;"></i>Latest HR → Manager Tasks</h5></div>
          <div class="panel-body" style="padding:0;">
            <table class="portal-table">
              <thead><tr><th>#</th><th>Task</th><th>HR</th><th>Manager</th><th>Status</th></tr></thead>
              <tbody>
              <?php $i=1; while($t = $latest_hr_tasks->fetch_assoc()): ?>
                <tr>
                  <td><?php echo $i++; ?></td>
                  <td><div class="td-name"><?php echo htmlspecialchars($t['title']); ?></div></td>
                  <td><span class="td-sub"><?php echo htmlspecialchars($t['hr_name']); ?></span></td>
                  <td>
                    <div class="td-name"><?php echo htmlspecialchars($t['mgr_name']); ?></div>
                    <span class="td-sub"><?php echo htmlspecialchars($t['mgr_id']); ?></span>
                  </td>
                  <td>
                    <?php $sc = match($t['status']) { 'Completed' => 'badge-completed', 'In Progress' => 'badge-progress', default => 'badge-pending' }; ?>
                    <span class="badge-status <?php echo $sc; ?>"><?php echo $t['status']; ?></span>
                  </td>
                </tr>
              <?php endwhile; ?>
              <?php if($i==1): ?>
                <tr><td colspan="5" style="text-align:center;padding:20px;color:var(--color-muted);">No HR tasks yet.</td></tr>
              <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Latest Employee Tasks -->
        <div class="panel" style="margin-bottom:0;">
          <div class="panel-header"><h5><i class="fas fa-history" style="color:#f59e0b;margin-right:8px;"></i>Latest Manager → Employee Tasks</h5></div>
          <div class="panel-body" style="padding:0;">
            <table class="portal-table">
              <thead><tr><th>#</th><th>Task</th><th>Employee</th><th>Manager</th><th>Status</th></tr></thead>
              <tbody>
              <?php $j=1; while($et = $latest_emp_tasks->fetch_assoc()): ?>
                <tr>
                  <td><?php echo $j++; ?></td>
                  <td><div class="td-name"><?php echo htmlspecialchars($et['title']); ?></div></td>
                  <td>
                    <div class="td-name"><?php echo htmlspecialchars($et['emp_name']); ?></div>
                    <span class="td-sub"><?php echo htmlspecialchars($et['emp_id']); ?></span>
                  </td>
                  <td><span class="td-sub"><?php echo htmlspecialchars($et['mgr_name']); ?></span></td>
                  <td>
                    <?php $sc = match($et['status']) { 'Completed' => 'badge-completed', 'In Progress' => 'badge-progress', default => 'badge-pending' }; ?>
                    <span class="badge-status <?php echo $sc; ?>"><?php echo $et['status']; ?></span>
                  </td>
                </tr>
              <?php endwhile; ?>
              <?php if($j==1): ?>
                <tr><td colspan="5" style="text-align:center;padding:20px;color:var(--color-muted);">No employee tasks yet.</td></tr>
              <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Latest Referrals -->
      <div class="section-chip" style="margin-bottom:12px;">Talent &amp; Referrals</div>
      <div class="panel">
        <div class="panel-header">
          <h5><i class="fas fa-user-plus" style="color:#22c55e;margin-right:8px;"></i>Recently Referred Candidates</h5>
          <span class="td-sub"><?php echo $total_referrals; ?> total referrals</span>
        </div>
        <div class="panel-body">
          <div class="table-wrapper">
            <table class="portal-table datatable">
              <thead>
                <tr><th>#</th><th>Candidate</th><th>Phone</th><th>Position</th><th>Referred By</th><th>Status</th><th>Date</th></tr>
              </thead>
              <tbody>
              <?php $k=1; while($r = $latest_referrals->fetch_assoc()): ?>
                <tr>
                  <td><?php echo $k++; ?></td>
                  <td><div class="td-name"><?php echo htmlspecialchars($r['candidate_name']); ?></div></td>
                  <td><span class="td-sub"><?php echo htmlspecialchars($r['candidate_phone']); ?></span></td>
                  <td><span class="td-sub"><?php echo htmlspecialchars($r['position']); ?></span></td>
                  <td>
                    <div class="td-name"><?php echo htmlspecialchars($r['emp_name']); ?></div>
                    <span class="td-sub"><?php echo htmlspecialchars($r['emp_id']); ?></span>
                  </td>
                  <td>
                    <?php
                      $sc = match($r['status']) {
                        'Hired'               => 'badge-hired',
                        'Rejected'            => 'badge-rejected',
                        'Interview Scheduled' => 'badge-interview',
                        'Resume Selected'     => 'badge-selected',
                        default               => 'badge-submitted'
                      };
                    ?>
                    <span class="badge-status <?php echo $sc; ?>"><?php echo $r['status']; ?></span>
                  </td>
                  <td><span class="td-sub"><?php echo date('d M Y', strtotime($r['created_at'])); ?></span></td>
                </tr>
              <?php endwhile; ?>
              <?php if($k==1): ?>
                <tr><td colspan="7" style="text-align:center;padding:30px;color:var(--color-muted);">No referrals submitted yet.</td></tr>
              <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

    </main>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
<script src="assets/js/portal.js"></script>
<script>
// ─── Task Bar Chart ───────────────────────────────────────────
const barCtx = document.getElementById('taskBarChart').getContext('2d');
new Chart(barCtx, {
  type: 'bar',
  data: {
    labels: ['Pending', 'In Progress', 'Completed'],
    datasets: [
      {
        label: 'HR→Manager Tasks',
        data: [<?php echo $pend_hr; ?>, <?php echo $prog_hr; ?>, <?php echo $done_hr; ?>],
        backgroundColor: ['rgba(100,116,139,0.7)', 'rgba(245,158,11,0.7)', 'rgba(34,197,94,0.7)'],
        borderRadius: 8
      },
      {
        label: 'Employee Tasks',
        data: [<?php echo $pend_emp; ?>, <?php echo $prog_emp; ?>, <?php echo $done_emp; ?>],
        backgroundColor: ['rgba(100,116,139,0.4)', 'rgba(245,158,11,0.4)', 'rgba(34,197,94,0.4)'],
        borderRadius: 8
      }
    ]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { position:'top', labels:{ font:{ family:'Poppins', size:11 } } } },
    scales: {
      y: { beginAtZero: true, ticks:{ font:{ family:'Poppins', size:11 } } },
      x: { ticks:{ font:{ family:'Poppins', size:11 } } }
    }
  }
});

// ─── Referral Doughnut Chart ──────────────────────────────────
const donutCtx = document.getElementById('referralDonut').getContext('2d');
new Chart(donutCtx, {
  type: 'doughnut',
  data: {
    labels: ['Submitted', 'Resume Selected', 'Interview', 'Hired', 'Rejected'],
    datasets: [{
      data: [<?php echo $submitted_ref; ?>, <?php echo $selected_ref; ?>, <?php echo $interview_ref; ?>, <?php echo $hired_ref; ?>, <?php echo $rejected_ref; ?>],
      backgroundColor: ['#94a3b8','#0ea5e9','#f59e0b','#22c55e','#ef4444'],
      borderWidth: 0,
      hoverOffset: 8
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    cutout: '68%',
    plugins: {
      legend: { position:'right', labels:{ font:{ family:'Poppins', size:11 }, padding:14 } }
    }
  }
});
</script>
</body>
</html>
