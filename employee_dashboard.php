<?php
session_start();
require 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'employee') {
    header("Location: employee_login.php");
    exit();
}

$employee_id = $_SESSION['emp_db_id'];
$success = "";
$error   = "";

/* Update task status */
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_my_status'])) {
    $task_id    = (int)$_POST['task_id'];
    $new_status = $_POST['status'];

    if (in_array($new_status, ['Pending','In Progress','Completed'])) {
        $stmt = $conn->prepare("UPDATE employee_tasks SET status = ? WHERE id = ? AND employee_id = ?");
        $stmt->bind_param("sii", $new_status, $task_id, $employee_id);
        if ($stmt->execute()) {
            $success = "Task status updated successfully.";
        } else {
            $error = "Failed to update task status.";
        }
    } else {
        $error = "Invalid status option.";
    }
}

/* Fetch stats */
$total_tasks     = $conn->prepare("SELECT COUNT(*) AS c FROM employee_tasks WHERE employee_id = ?");
$total_tasks->bind_param("i", $employee_id);
$total_tasks->execute();
$total_tasks_count = $total_tasks->get_result()->fetch_assoc()['c'];

$pending_stmt = $conn->prepare("SELECT COUNT(*) AS c FROM employee_tasks WHERE employee_id = ? AND status='Pending'");
$pending_stmt->bind_param("i", $employee_id);
$pending_stmt->execute();
$pending_count = $pending_stmt->get_result()->fetch_assoc()['c'];

$progress_stmt = $conn->prepare("SELECT COUNT(*) AS c FROM employee_tasks WHERE employee_id = ? AND status='In Progress'");
$progress_stmt->bind_param("i", $employee_id);
$progress_stmt->execute();
$progress_count = $progress_stmt->get_result()->fetch_assoc()['c'];

$completed_stmt = $conn->prepare("SELECT COUNT(*) AS c FROM employee_tasks WHERE employee_id = ? AND status='Completed'");
$completed_stmt->bind_param("i", $employee_id);
$completed_stmt->execute();
$completed_count = $completed_stmt->get_result()->fetch_assoc()['c'];

$ref_stmt = $conn->prepare("SELECT COUNT(*) AS c FROM referrals WHERE employee_id = ?");
$ref_stmt->bind_param("i", $employee_id);
$ref_stmt->execute();
$ref_count = $ref_stmt->get_result()->fetch_assoc()['c'];

/* Fetch tasks */
$sql = "SELECT et.*, m.name AS manager_name, m.mgr_id
        FROM employee_tasks et
        JOIN managers m ON et.manager_id = m.id
        WHERE et.employee_id = ?
        ORDER BY et.created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $employee_id);
$stmt->execute();
$tasks = $stmt->get_result();

/* Avatar initials */
$name_parts = explode(' ', $_SESSION['name']);
$initials = strtoupper(substr($name_parts[0], 0, 1) . (isset($name_parts[1]) ? substr($name_parts[1], 0, 1) : ''));
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Employee Dashboard – CorpPortal</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <link href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css" rel="stylesheet">
  <link href="assets/css/portal.css" rel="stylesheet">
</head>
<body>
<div class="portal-wrapper">

  <?php include 'includes/sidebar_employee.php'; ?>

  <div class="main-content" id="mainContent">

    <!-- Topbar -->
    <header class="topbar">
      <div class="topbar-left">
        <button class="sidebar-toggle-btn" id="sidebarToggle"><i class="fas fa-bars"></i></button>
        <div class="topbar-breadcrumb">
          <strong>Employee Dashboard</strong>
          <span style="margin:0 6px; color:var(--color-border);">|</span>
          My Tasks &amp; Referrals
        </div>
      </div>
      <div class="topbar-right">
        <div class="topbar-icon-btn" title="Notifications">
          <i class="fas fa-bell"></i>
          <?php if ($pending_count > 0): ?>
            <span class="badge-dot"></span>
          <?php endif; ?>
        </div>
        <div style="display:flex; align-items:center; gap:10px;">
          <div class="topbar-avatar"><?php echo $initials; ?></div>
          <div>
            <div class="topbar-user-name"><?php echo htmlspecialchars($_SESSION['name']); ?></div>
            <div class="topbar-user-role">Employee &mdash; <?php echo htmlspecialchars($_SESSION['emp_id']); ?></div>
          </div>
        </div>
        <a href="logout.php" class="btn-secondary-custom" style="font-size:12px; padding:7px 14px;">
          <i class="fas fa-sign-out-alt"></i> Logout
        </a>
      </div>
    </header>

    <main class="page-body">
      <!-- Page Header -->
      <div class="page-header">
        <div class="section-chip">Employee Portal</div>
        <h1>My Dashboard</h1>
        <p>Track your assigned tasks, view manager feedback, and manage your referrals.</p>
      </div>

      <!-- Alerts -->
      <?php if ($success): ?>
        <div class="alert-custom alert-success-custom">
          <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
        </div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="alert-custom alert-danger-custom">
          <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
        </div>
      <?php endif; ?>

      <!-- Stats Row -->
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-icon blue"><i class="fas fa-tasks"></i></div>
          <div class="stat-info">
            <div class="stat-value"><?php echo $total_tasks_count; ?></div>
            <div class="stat-label">Total Tasks</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon amber"><i class="fas fa-clock"></i></div>
          <div class="stat-info">
            <div class="stat-value"><?php echo $pending_count; ?></div>
            <div class="stat-label">Pending</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon indigo"><i class="fas fa-spinner"></i></div>
          <div class="stat-info">
            <div class="stat-value"><?php echo $progress_count; ?></div>
            <div class="stat-label">In Progress</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
          <div class="stat-info">
            <div class="stat-value"><?php echo $completed_count; ?></div>
            <div class="stat-label">Completed</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon purple"><i class="fas fa-user-plus"></i></div>
          <div class="stat-info">
            <div class="stat-value"><?php echo $ref_count; ?></div>
            <div class="stat-label">My Referrals</div>
          </div>
        </div>
      </div>

      <!-- Tasks Panel -->
      <div class="panel">
        <div class="panel-header">
          <h5><i class="fas fa-clipboard-list" style="color:var(--color-primary);margin-right:8px;"></i>My Assigned Tasks</h5>
          <a href="employee_referral.php" class="btn-primary-custom" style="font-size:12px; padding:7px 14px;">
            <i class="fas fa-user-plus"></i> Submit Referral
          </a>
        </div>
        <div class="panel-body">
          <div class="table-wrapper">
            <table class="portal-table datatable" id="tasksTable">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Task Title</th>
                  <th>Manager</th>
                  <th>Status</th>
                  <th>Update Status</th>
                  <th>Feedback</th>
                  <th>Assigned</th>
                </tr>
              </thead>
              <tbody>
              <?php $i = 1; while($t = $tasks->fetch_assoc()): ?>
                <tr>
                  <td><?php echo $i++; ?></td>
                  <td>
                    <div class="td-name"><?php echo htmlspecialchars($t['title']); ?></div>
                    <div class="td-sub"><?php echo nl2br(htmlspecialchars(substr($t['description'] ?? '', 0, 80))); ?></div>
                  </td>
                  <td>
                    <div class="td-name"><?php echo htmlspecialchars($t['manager_name']); ?></div>
                    <div class="td-sub"><?php echo htmlspecialchars($t['mgr_id']); ?></div>
                  </td>
                  <td>
                    <?php
                      $statusClass = match($t['status']) {
                        'Completed'  => 'badge-completed',
                        'In Progress'=> 'badge-progress',
                        default      => 'badge-pending'
                      };
                    ?>
                    <span class="badge-status <?php echo $statusClass; ?>"><?php echo $t['status']; ?></span>
                  </td>
                  <td>
                    <form method="post" style="display:flex; gap:8px; align-items:center;">
                      <input type="hidden" name="task_id" value="<?php echo $t['id']; ?>">
                      <select name="status" class="form-select-custom" style="width:140px; padding:7px 28px 7px 10px;">
                        <option value="Pending"     <?php if($t['status']=='Pending')      echo 'selected'; ?>>Pending</option>
                        <option value="In Progress" <?php if($t['status']=='In Progress')  echo 'selected'; ?>>In Progress</option>
                        <option value="Completed"   <?php if($t['status']=='Completed')    echo 'selected'; ?>>Completed</option>
                      </select>
                      <button type="submit" name="update_my_status" class="btn-primary-custom" style="padding:7px 14px; font-size:12px;">
                        <i class="fas fa-save"></i>
                      </button>
                    </form>
                  </td>
                  <td>
                    <?php if (!empty($t['manager_feedback'])): ?>
                      <span style="font-size:12px; color:var(--color-text);"><?php echo nl2br(htmlspecialchars($t['manager_feedback'])); ?></span>
                    <?php else: ?>
                      <span class="td-sub">No feedback yet</span>
                    <?php endif; ?>
                  </td>
                  <td><span class="td-sub"><?php echo date('d M Y', strtotime($t['created_at'])); ?></span></td>
                </tr>
              <?php endwhile; ?>
              <?php if ($i == 1): ?>
                <tr><td colspan="7" style="text-align:center; padding:40px; color:var(--color-muted);">
                  <i class="fas fa-inbox" style="font-size:32px; display:block; margin-bottom:8px;"></i>
                  No tasks assigned yet. Check back soon!
                </td></tr>
              <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

    </main>
  </div><!-- main-content -->
</div><!-- portal-wrapper -->

<div id="toastContainer" class="toast-container-custom"></div>

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script src="assets/js/portal.js"></script>
<?php if ($success): ?>
<script>document.addEventListener('DOMContentLoaded', function(){ showToast('<?php echo addslashes($success); ?>', 'success'); });</script>
<?php endif; ?>
<?php if ($error): ?>
<script>document.addEventListener('DOMContentLoaded', function(){ showToast('<?php echo addslashes($error); ?>', 'error'); });</script>
<?php endif; ?>
</body>
</html>
