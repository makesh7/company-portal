<?php
session_start();
require 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'hr') {
    header("Location: hr_login.php");
    exit();
}

$hr_id   = $_SESSION['hr_db_id'];
$success = "";
$error   = "";

/* Assign task to Manager */
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_task'])) {
    $manager_id = (int)$_POST['manager_id'];
    $title      = trim($_POST['title']);
    $desc       = trim($_POST['description']);
    if ($manager_id && $title !== "") {
        $stmt = $conn->prepare("INSERT INTO hr_tasks (hr_id, manager_id, title, description) VALUES (?,?,?,?)");
        $stmt->bind_param("iiss", $hr_id, $manager_id, $title, $desc);
        $success = $stmt->execute() ? "Task assigned to manager successfully." : "Failed to assign task.";
    } else {
        $error = "Please select a manager and enter a title.";
    }
}

/* Update HR task status */
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_hr_status'])) {
    $task_id    = (int)$_POST['task_id'];
    $new_status = $_POST['status'];
    if (in_array($new_status, ['Pending','In Progress','Completed'])) {
        $stmt = $conn->prepare("UPDATE hr_tasks SET status = ? WHERE id = ? AND hr_id = ?");
        $stmt->bind_param("sii", $new_status, $task_id, $hr_id);
        $success = $stmt->execute() ? "Task status updated." : "Failed to update status.";
    } else {
        $error = "Invalid status value.";
    }
}

/* Stats */
$total_tasks_q = $conn->prepare("SELECT COUNT(*) AS c FROM hr_tasks WHERE hr_id = ?");
$total_tasks_q->bind_param("i", $hr_id); $total_tasks_q->execute();
$total_tasks_count = $total_tasks_q->get_result()->fetch_assoc()['c'];

$pend_q = $conn->prepare("SELECT COUNT(*) AS c FROM hr_tasks WHERE hr_id = ? AND status='Pending'");
$pend_q->bind_param("i", $hr_id); $pend_q->execute();
$pend_count = $pend_q->get_result()->fetch_assoc()['c'];

$prog_q = $conn->prepare("SELECT COUNT(*) AS c FROM hr_tasks WHERE hr_id = ? AND status='In Progress'");
$prog_q->bind_param("i", $hr_id); $prog_q->execute();
$prog_count = $prog_q->get_result()->fetch_assoc()['c'];

$done_q = $conn->prepare("SELECT COUNT(*) AS c FROM hr_tasks WHERE hr_id = ? AND status='Completed'");
$done_q->bind_param("i", $hr_id); $done_q->execute();
$done_count = $done_q->get_result()->fetch_assoc()['c'];

$total_ref_count = $conn->query("SELECT COUNT(*) AS c FROM referrals")->fetch_assoc()['c'];

/* Managers list */
$managers = $conn->query("SELECT id, mgr_id, name FROM managers ORDER BY name");

/* Tasks list */
$tasks_stmt = $conn->prepare("SELECT ht.*, m.name AS manager_name, m.mgr_id
    FROM hr_tasks ht JOIN managers m ON ht.manager_id = m.id
    WHERE ht.hr_id = ? ORDER BY ht.created_at DESC");
$tasks_stmt->bind_param("i", $hr_id);
$tasks_stmt->execute();
$tasks = $tasks_stmt->get_result();

$name_parts = explode(' ', $_SESSION['name']);
$initials = strtoupper(substr($name_parts[0], 0, 1) . (isset($name_parts[1]) ? substr($name_parts[1], 0, 1) : ''));
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>HR Dashboard – CorpPortal</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <link href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/css/portal.css" rel="stylesheet">
</head>
<body>
<div class="portal-wrapper">

  <?php include 'includes/sidebar_hr.php'; ?>

  <div class="main-content" id="mainContent">
    <!-- Topbar -->
    <header class="topbar">
      <div class="topbar-left">
        <button class="sidebar-toggle-btn" id="sidebarToggle"><i class="fas fa-bars"></i></button>
        <div class="topbar-breadcrumb"><strong>HR Dashboard</strong> <span style="margin:0 6px;color:var(--color-border);">|</span> Task Management</div>
      </div>
      <div class="topbar-right">
        <div class="topbar-icon-btn"><i class="fas fa-bell"></i><?php if($pend_count): ?><span class="badge-dot"></span><?php endif; ?></div>
        <div style="display:flex;align-items:center;gap:10px;">
          <div class="topbar-avatar" style="background:linear-gradient(135deg,#22c55e,#4ade80);"><?php echo $initials; ?></div>
          <div>
            <div class="topbar-user-name"><?php echo htmlspecialchars($_SESSION['name']); ?></div>
            <div class="topbar-user-role">HR – <?php echo htmlspecialchars($_SESSION['hr_id']); ?></div>
          </div>
        </div>
        <a href="logout.php" class="btn-secondary-custom" style="font-size:12px;padding:7px 14px;"><i class="fas fa-sign-out-alt"></i> Logout</a>
      </div>
    </header>

    <main class="page-body">
      <div class="page-header">
        <div class="section-chip">HR Portal</div>
        <h1>HR Dashboard</h1>
        <p>Assign tasks to managers and track progress across your team's workflows.</p>
      </div>

      <?php if ($success): ?>
        <div class="alert-custom alert-success-custom"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?></div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="alert-custom alert-danger-custom"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>

      <!-- Stats -->
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-icon green"><i class="fas fa-clipboard-list"></i></div>
          <div class="stat-info"><div class="stat-value"><?php echo $total_tasks_count; ?></div><div class="stat-label">Total Tasks</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon amber"><i class="fas fa-clock"></i></div>
          <div class="stat-info"><div class="stat-value"><?php echo $pend_count; ?></div><div class="stat-label">Pending</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon indigo"><i class="fas fa-spinner"></i></div>
          <div class="stat-info"><div class="stat-value"><?php echo $prog_count; ?></div><div class="stat-label">In Progress</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
          <div class="stat-info"><div class="stat-value"><?php echo $done_count; ?></div><div class="stat-label">Completed</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon purple"><i class="fas fa-users"></i></div>
          <div class="stat-info"><div class="stat-value"><?php echo $total_ref_count; ?></div><div class="stat-label">Total Referrals</div></div>
        </div>
      </div>

      <!-- Tasks Panel -->
      <div class="panel">
        <div class="panel-header">
          <h5><i class="fas fa-tasks" style="color:#22c55e;margin-right:8px;"></i>Tasks Assigned by You</h5>
          <button class="btn-primary-custom" style="background:linear-gradient(135deg,#16a34a,#22c55e);box-shadow:0 4px 14px rgba(22,163,74,.3);font-size:12px;padding:7px 14px;"
                  data-bs-toggle="modal" data-bs-target="#assignTaskModal">
            <i class="fas fa-plus"></i> Assign Task to Manager
          </button>
        </div>
        <div class="panel-body">
          <div class="table-wrapper">
            <table class="portal-table datatable">
              <thead>
                <tr>
                  <th>#</th><th>Manager</th><th>Task Title</th><th>Description</th><th>Status</th><th>Update</th><th>Date</th>
                </tr>
              </thead>
              <tbody>
              <?php $i = 1; while($t = $tasks->fetch_assoc()): ?>
                <tr>
                  <td><?php echo $i++; ?></td>
                  <td>
                    <div class="td-name"><?php echo htmlspecialchars($t['manager_name']); ?></div>
                    <div class="td-sub"><?php echo htmlspecialchars($t['mgr_id']); ?></div>
                  </td>
                  <td><div class="td-name"><?php echo htmlspecialchars($t['title']); ?></div></td>
                  <td><span class="td-sub"><?php echo htmlspecialchars(substr($t['description'] ?? '', 0, 80)); ?></span></td>
                  <td>
                    <?php $sc = match($t['status']) { 'Completed' => 'badge-completed', 'In Progress' => 'badge-progress', default => 'badge-pending' }; ?>
                    <span class="badge-status <?php echo $sc; ?>"><?php echo $t['status']; ?></span>
                  </td>
                  <td>
                    <form method="post" style="display:flex;gap:6px;align-items:center;">
                      <input type="hidden" name="task_id" value="<?php echo $t['id']; ?>">
                      <select name="status" class="form-select-custom" style="width:130px;padding:7px 28px 7px 10px;">
                        <option value="Pending"     <?php if($t['status']=='Pending') echo 'selected'; ?>>Pending</option>
                        <option value="In Progress" <?php if($t['status']=='In Progress') echo 'selected'; ?>>In Progress</option>
                        <option value="Completed"   <?php if($t['status']=='Completed') echo 'selected'; ?>>Completed</option>
                      </select>
                      <button type="submit" name="update_hr_status" class="btn-primary-custom" style="background:linear-gradient(135deg,#16a34a,#22c55e);box-shadow:none;padding:7px 12px;font-size:12px;">
                        <i class="fas fa-save"></i>
                      </button>
                    </form>
                  </td>
                  <td><span class="td-sub"><?php echo date('d M Y', strtotime($t['created_at'])); ?></span></td>
                </tr>
              <?php endwhile; ?>
              <?php if ($i == 1): ?>
                <tr><td colspan="7" style="text-align:center;padding:40px;color:var(--color-muted);">
                  <i class="fas fa-inbox" style="font-size:32px;display:block;margin-bottom:8px;"></i>
                  No tasks assigned yet. Use "Assign Task to Manager" to get started.
                </td></tr>
              <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

    </main>
  </div>
</div>

<!-- Assign Task Modal -->
<div class="modal fade modal-custom" id="assignTaskModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-clipboard-check me-2"></i>Assign Task to Manager</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="post">
        <div class="modal-body">
          <div class="form-group">
            <label class="form-label-custom">Select Manager</label>
            <select name="manager_id" class="form-select-custom" required>
              <option value="">-- Choose Manager --</option>
              <?php
              // Re-query managers since cursor moved
              $mgrs = $conn->query("SELECT id, mgr_id, name FROM managers ORDER BY name");
              while($m = $mgrs->fetch_assoc()):
              ?>
                <option value="<?php echo $m['id']; ?>">
                  <?php echo htmlspecialchars($m['name']); ?> (<?php echo htmlspecialchars($m['mgr_id']); ?>)
                </option>
              <?php endwhile; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label-custom">Task Title *</label>
            <input type="text" name="title" class="form-control-custom" placeholder="e.g. Product release planning" required>
          </div>
          <div class="form-group">
            <label class="form-label-custom">Task Description</label>
            <textarea name="description" class="form-control-custom" rows="4" placeholder="Explain the work for the manager..."></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-secondary-custom" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" name="add_task" class="btn-primary-custom" style="background:linear-gradient(135deg,#16a34a,#22c55e);box-shadow:0 4px 14px rgba(22,163,74,.3);">
            <i class="fas fa-paper-plane"></i> Assign Task
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<div id="toastContainer" class="toast-container-custom"></div>
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/portal.js"></script>
<?php if ($success): ?>
<script>document.addEventListener('DOMContentLoaded', function(){ showToast('<?php echo addslashes($success); ?>', 'success'); });</script>
<?php endif; ?>
<?php if ($error): ?>
<script>document.addEventListener('DOMContentLoaded', function(){ showToast('<?php echo addslashes($error); ?>', 'error'); });</script>
<?php endif; ?>
</body>
</html>
