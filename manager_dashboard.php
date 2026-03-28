<?php
session_start();
require 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'manager') {
    header("Location: manager_login.php");
    exit();
}

$manager_id = $_SESSION['mgr_db_id'];
$success    = "";
$error      = "";

/* Assign task to employee */
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['assign_emp_task'])) {
    $hr_task_id  = !empty($_POST['hr_task_id']) ? (int)$_POST['hr_task_id'] : null;
    $employee_id = (int)$_POST['employee_id'];
    $title       = trim($_POST['title']);
    $desc        = trim($_POST['description']);
    $status      = 'Pending';
    if ($employee_id && $title !== "") {
        if ($hr_task_id) {
            $stmt = $conn->prepare("INSERT INTO employee_tasks (manager_id, employee_id, hr_task_id, title, description, status) VALUES (?,?,?,?,?,?)");
            $stmt->bind_param("iiisss", $manager_id, $employee_id, $hr_task_id, $title, $desc, $status);
        } else {
            $stmt = $conn->prepare("INSERT INTO employee_tasks (manager_id, employee_id, title, description, status) VALUES (?,?,?,?,?)");
            $stmt->bind_param("iisss", $manager_id, $employee_id, $title, $desc, $status);
        }
        $success = $stmt->execute() ? "Task assigned to employee successfully." : "Failed to assign task.";
    } else {
        $error = "Please select an employee and enter a task title.";
    }
}

/* Update employee task status */
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_emp_status'])) {
    $task_id    = (int)$_POST['task_id'];
    $new_status = $_POST['status'];
    if (in_array($new_status, ['Pending','In Progress','Completed'])) {
        $stmt = $conn->prepare("UPDATE employee_tasks SET status = ? WHERE id = ? AND manager_id = ?");
        $stmt->bind_param("sii", $new_status, $task_id, $manager_id);
        $success = $stmt->execute() ? "Task status updated." : "Failed to update.";
    }
}

/* Save feedback */
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_feedback'])) {
    $task_id  = (int)$_POST['task_id'];
    $feedback = trim($_POST['manager_feedback']);
    $stmt = $conn->prepare("UPDATE employee_tasks SET manager_feedback = ? WHERE id = ? AND manager_id = ?");
    $stmt->bind_param("sii", $feedback, $task_id, $manager_id);
    $success = $stmt->execute() ? "Feedback saved." : "Failed to save feedback.";
}

/* Stats */
$hr_tasks_cnt = $conn->prepare("SELECT COUNT(*) AS c FROM hr_tasks WHERE manager_id = ?");
$hr_tasks_cnt->bind_param("i", $manager_id); $hr_tasks_cnt->execute();
$hr_cnt = $hr_tasks_cnt->get_result()->fetch_assoc()['c'];

$emp_tasks_cnt = $conn->prepare("SELECT COUNT(*) AS c FROM employee_tasks WHERE manager_id = ?");
$emp_tasks_cnt->bind_param("i", $manager_id); $emp_tasks_cnt->execute();
$emp_cnt = $emp_tasks_cnt->get_result()->fetch_assoc()['c'];

$avail_cnt = $conn->query("SELECT COUNT(*) AS c FROM employees e WHERE e.id NOT IN (SELECT employee_id FROM employee_tasks WHERE status IN ('Pending','In Progress'))")->fetch_assoc()['c'];

$pending_emp = $conn->prepare("SELECT COUNT(*) AS c FROM employee_tasks WHERE manager_id = ? AND status='Pending'");
$pending_emp->bind_param("i", $manager_id); $pending_emp->execute();
$pending_emp_cnt = $pending_emp->get_result()->fetch_assoc()['c'];

$done_emp = $conn->prepare("SELECT COUNT(*) AS c FROM employee_tasks WHERE manager_id = ? AND status='Completed'");
$done_emp->bind_param("i", $manager_id); $done_emp->execute();
$done_emp_cnt = $done_emp->get_result()->fetch_assoc()['c'];

/* Fetch HR tasks */
$hr_tasks_stmt = $conn->prepare("SELECT * FROM hr_tasks WHERE manager_id = ? ORDER BY created_at DESC");
$hr_tasks_stmt->bind_param("i", $manager_id); $hr_tasks_stmt->execute();
$hr_tasks = $hr_tasks_stmt->get_result();

/* Available employees */
$available_emps = $conn->query("SELECT e.id, e.emp_id, e.name FROM employees e WHERE e.id NOT IN (SELECT employee_id FROM employee_tasks WHERE status IN ('Pending','In Progress')) ORDER BY e.name");

/* Employee tasks for this manager */
$emp_tasks_stmt = $conn->prepare("SELECT et.*, e.emp_id, e.name AS emp_name, ht.title AS hr_title
    FROM employee_tasks et JOIN employees e ON et.employee_id = e.id
    LEFT JOIN hr_tasks ht ON et.hr_task_id = ht.id
    WHERE et.manager_id = ? ORDER BY et.created_at DESC");
$emp_tasks_stmt->bind_param("i", $manager_id); $emp_tasks_stmt->execute();
$emp_tasks = $emp_tasks_stmt->get_result();

$name_parts = explode(' ', $_SESSION['name']);
$initials = strtoupper(substr($name_parts[0], 0, 1) . (isset($name_parts[1]) ? substr($name_parts[1], 0, 1) : ''));
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Manager Dashboard – CorpPortal</title>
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
  <?php include 'includes/sidebar_manager.php'; ?>

  <div class="main-content" id="mainContent">
    <header class="topbar">
      <div class="topbar-left">
        <button class="sidebar-toggle-btn" id="sidebarToggle"><i class="fas fa-bars"></i></button>
        <div class="topbar-breadcrumb"><strong>Manager Dashboard</strong> <span style="margin:0 6px;color:var(--color-border);">|</span> Team Management</div>
      </div>
      <div class="topbar-right">
        <div class="topbar-icon-btn"><i class="fas fa-bell"></i><?php if($pending_emp_cnt): ?><span class="badge-dot"></span><?php endif; ?></div>
        <div style="display:flex;align-items:center;gap:10px;">
          <div class="topbar-avatar" style="background:linear-gradient(135deg,#f97316,#fb923c);"><?php echo $initials; ?></div>
          <div>
            <div class="topbar-user-name"><?php echo htmlspecialchars($_SESSION['name']); ?></div>
            <div class="topbar-user-role">Manager – <?php echo htmlspecialchars($_SESSION['mgr_id']); ?></div>
          </div>
        </div>
        <a href="logout.php" class="btn-secondary-custom" style="font-size:12px;padding:7px 14px;"><i class="fas fa-sign-out-alt"></i> Logout</a>
      </div>
    </header>

    <main class="page-body">
      <div class="page-header">
        <div class="section-chip" style="background:#fff7ed;color:#f97316;">Manager Portal</div>
        <h1>Manager Dashboard</h1>
        <p>View HR-assigned tasks, assign work to available employees, update progress, and provide feedback.</p>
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
          <div class="stat-icon sky"><i class="fas fa-clipboard-check"></i></div>
          <div class="stat-info"><div class="stat-value"><?php echo $hr_cnt; ?></div><div class="stat-label">HR Tasks (Assigned to Me)</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon indigo"><i class="fas fa-tasks"></i></div>
          <div class="stat-info"><div class="stat-value"><?php echo $emp_cnt; ?></div><div class="stat-label">Employee Tasks Created</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon amber"><i class="fas fa-clock"></i></div>
          <div class="stat-info"><div class="stat-value"><?php echo $pending_emp_cnt; ?></div><div class="stat-label">Pending Tasks</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
          <div class="stat-info"><div class="stat-value"><?php echo $done_emp_cnt; ?></div><div class="stat-label">Completed Tasks</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon teal"><i class="fas fa-user-friends"></i></div>
          <div class="stat-info"><div class="stat-value"><?php echo $avail_cnt; ?></div><div class="stat-label">Available Employees</div></div>
        </div>
      </div>

      <!-- HR Tasks Table -->
      <div class="panel">
        <div class="panel-header">
          <h5><i class="fas fa-clipboard-list" style="color:#0ea5e9;margin-right:8px;"></i>Tasks Assigned by HR</h5>
          <span class="td-sub"><?php echo $hr_cnt; ?> task(s) from HR</span>
        </div>
        <div class="panel-body">
          <div class="table-wrapper">
            <table class="portal-table datatable">
              <thead>
                <tr><th>#</th><th>Task Title</th><th>Description</th><th>Status</th><th>Date</th></tr>
              </thead>
              <tbody>
              <?php
              // Re-run HR tasks query to allow DataTables
              $hr_tasks_stmt->execute();
              $hr_tasks2 = $hr_tasks_stmt->get_result();
              $i = 1; while($t = $hr_tasks2->fetch_assoc()):
              ?>
                <tr>
                  <td><?php echo $i++; ?></td>
                  <td><div class="td-name"><?php echo htmlspecialchars($t['title']); ?></div></td>
                  <td><span class="td-sub"><?php echo htmlspecialchars(substr($t['description'] ?? '', 0, 80)); ?></span></td>
                  <td>
                    <?php $sc = match($t['status']) { 'Completed' => 'badge-completed', 'In Progress' => 'badge-progress', default => 'badge-pending' }; ?>
                    <span class="badge-status <?php echo $sc; ?>"><?php echo $t['status']; ?></span>
                  </td>
                  <td><span class="td-sub"><?php echo date('d M Y', strtotime($t['created_at'])); ?></span></td>
                </tr>
              <?php endwhile; ?>
              <?php if ($i == 1): ?>
                <tr><td colspan="5" style="text-align:center;padding:30px;color:var(--color-muted);">No HR tasks assigned yet.</td></tr>
              <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Employee Tasks Panel -->
      <div class="panel">
        <div class="panel-header">
          <h5><i class="fas fa-users" style="color:#f97316;margin-right:8px;"></i>Employee Tasks (Your Team)</h5>
          <button class="btn-primary-custom" style="background:linear-gradient(135deg,#ea580c,#f97316);box-shadow:0 4px 14px rgba(234,88,12,.3);font-size:12px;padding:7px 14px;"
                  data-bs-toggle="modal" data-bs-target="#assignEmpModal">
            <i class="fas fa-plus"></i> Assign to Employee
          </button>
        </div>
        <div class="panel-body">
          <div class="table-wrapper">
            <table class="portal-table datatable">
              <thead>
                <tr><th>#</th><th>Employee</th><th>Task</th><th>HR Task</th><th>Status</th><th>Update Status</th><th>Feedback</th></tr>
              </thead>
              <tbody>
              <?php $j = 1; while($et = $emp_tasks->fetch_assoc()): ?>
                <tr>
                  <td><?php echo $j++; ?></td>
                  <td>
                    <div class="td-name"><?php echo htmlspecialchars($et['emp_name']); ?></div>
                    <div class="td-sub"><?php echo htmlspecialchars($et['emp_id']); ?></div>
                  </td>
                  <td>
                    <div class="td-name"><?php echo htmlspecialchars($et['title']); ?></div>
                    <div class="td-sub"><?php echo htmlspecialchars(substr($et['description'] ?? '', 0, 60)); ?></div>
                    <div class="td-sub">Assigned: <?php echo date('d M Y', strtotime($et['created_at'])); ?></div>
                  </td>
                  <td><span class="td-sub"><?php echo $et['hr_title'] ? htmlspecialchars($et['hr_title']) : '—'; ?></span></td>
                  <td>
                    <?php $sc = match($et['status']) { 'Completed' => 'badge-completed', 'In Progress' => 'badge-progress', default => 'badge-pending' }; ?>
                    <span class="badge-status <?php echo $sc; ?>"><?php echo $et['status']; ?></span>
                  </td>
                  <td>
                    <form method="post" style="display:flex;gap:6px;align-items:center;">
                      <input type="hidden" name="task_id" value="<?php echo $et['id']; ?>">
                      <select name="status" class="form-select-custom" style="width:130px;padding:7px 28px 7px 10px;">
                        <option value="Pending"     <?php if($et['status']=='Pending') echo 'selected'; ?>>Pending</option>
                        <option value="In Progress" <?php if($et['status']=='In Progress') echo 'selected'; ?>>In Progress</option>
                        <option value="Completed"   <?php if($et['status']=='Completed') echo 'selected'; ?>>Completed</option>
                      </select>
                      <button type="submit" name="update_emp_status" class="btn-primary-custom" style="background:linear-gradient(135deg,#ea580c,#f97316);box-shadow:none;padding:7px 12px;font-size:12px;">
                        <i class="fas fa-save"></i>
                      </button>
                    </form>
                  </td>
                  <td>
                    <form method="post" style="display:flex;gap:6px;align-items:center;">
                      <input type="hidden" name="task_id" value="<?php echo $et['id']; ?>">
                      <input type="text" name="manager_feedback" class="form-control-custom"
                             style="width:160px;padding:7px 10px;"
                             placeholder="Write feedback..."
                             value="<?php echo htmlspecialchars($et['manager_feedback'] ?? ''); ?>">
                      <button type="submit" name="save_feedback" class="btn-secondary-custom" style="padding:7px 12px;font-size:12px;">
                        <i class="fas fa-save"></i>
                      </button>
                    </form>
                  </td>
                </tr>
              <?php endwhile; ?>
              <?php if ($j == 1): ?>
                <tr><td colspan="7" style="text-align:center;padding:40px;color:var(--color-muted);">
                  <i class="fas fa-inbox" style="font-size:32px;display:block;margin-bottom:8px;"></i>
                  No employee tasks assigned yet.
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

<!-- Assign Employee Task Modal -->
<div class="modal fade modal-custom" id="assignEmpModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header" style="background:linear-gradient(135deg,#ea580c,#f97316);">
        <h5 class="modal-title"><i class="fas fa-user-plus me-2"></i>Assign Work to Employee</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="post">
        <div class="modal-body">
          <div class="form-group">
            <label class="form-label-custom">Related HR Task (optional)</label>
            <select name="hr_task_id" class="form-select-custom">
              <option value="">-- Not linked to HR task --</option>
              <?php
              $hr_tasks_stmt->execute();
              $hr_for_modal = $hr_tasks_stmt->get_result();
              while($t = $hr_for_modal->fetch_assoc()):
              ?>
                <option value="<?php echo $t['id']; ?>"><?php echo htmlspecialchars($t['title']); ?></option>
              <?php endwhile; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label-custom">Select Available Employee *</label>
            <select name="employee_id" class="form-select-custom" required>
              <option value="">-- Choose Employee --</option>
              <?php
              $avail_for_modal = $conn->query("SELECT e.id, e.emp_id, e.name FROM employees e WHERE e.id NOT IN (SELECT employee_id FROM employee_tasks WHERE status IN ('Pending','In Progress')) ORDER BY e.name");
              while($e = $avail_for_modal->fetch_assoc()):
              ?>
                <option value="<?php echo $e['id']; ?>"><?php echo htmlspecialchars($e['name']); ?> (<?php echo htmlspecialchars($e['emp_id']); ?>)</option>
              <?php endwhile; ?>
            </select>
            <small style="color:var(--color-muted);font-size:11px;">Only employees without Pending/In Progress tasks are listed.</small>
          </div>
          <div class="form-group">
            <label class="form-label-custom">Task Title *</label>
            <input type="text" name="title" class="form-control-custom" placeholder="e.g. API module implementation" required>
          </div>
          <div class="form-group">
            <label class="form-label-custom">Task Description</label>
            <textarea name="description" class="form-control-custom" rows="4" placeholder="Explain the work to be done..."></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-secondary-custom" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" name="assign_emp_task" class="btn-primary-custom" style="background:linear-gradient(135deg,#ea580c,#f97316);box-shadow:0 4px 14px rgba(234,88,12,.3);">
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
