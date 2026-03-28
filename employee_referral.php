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

/* Submit referral */
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_referral'])) {
    $candidate_name  = trim($_POST['candidate_name']);
    $candidate_email = trim($_POST['candidate_email']);
    $candidate_phone = trim($_POST['candidate_phone']);
    $position        = trim($_POST['position']);
    $resume_path     = null;

    if ($candidate_name == "" || $candidate_phone == "") {
        $error = "Please enter candidate name and phone number.";
    } else {
        if (isset($_FILES['resume']) && $_FILES['resume']['error'] == UPLOAD_ERR_OK) {
            $uploadDir = "uploads/resumes/";
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            $ext      = pathinfo(basename($_FILES['resume']['name']), PATHINFO_EXTENSION);
            $newName  = "resume_" . time() . "_" . rand(1000, 9999) . "." . $ext;
            $destPath = $uploadDir . $newName;
            if (move_uploaded_file($_FILES['resume']['tmp_name'], $destPath)) {
                $resume_path = $destPath;
            } else {
                $error = "Failed to upload resume file.";
            }
        }

        if ($error == "") {
            $stmt = $conn->prepare("INSERT INTO referrals (employee_id, candidate_name, candidate_email, candidate_phone, position, resume_path) VALUES (?,?,?,?,?,?)");
            $stmt->bind_param("isssss", $employee_id, $candidate_name, $candidate_email, $candidate_phone, $position, $resume_path);
            $success = $stmt->execute() ? "Referral submitted successfully! HR will review and update the status." : "Failed to submit referral.";
        }
    }
}

/* Stats */
$total_refs  = $conn->prepare("SELECT COUNT(*) AS c FROM referrals WHERE employee_id = ?");
$total_refs->bind_param("i", $employee_id); $total_refs->execute();
$total_ref_cnt = $total_refs->get_result()->fetch_assoc()['c'];

$hired_stmt  = $conn->prepare("SELECT COUNT(*) AS c FROM referrals WHERE employee_id = ? AND status='Hired'");
$hired_stmt->bind_param("i", $employee_id); $hired_stmt->execute();
$hired_cnt = $hired_stmt->get_result()->fetch_assoc()['c'];

$pending_ref = $conn->prepare("SELECT COUNT(*) AS c FROM referrals WHERE employee_id = ? AND status='Submitted'");
$pending_ref->bind_param("i", $employee_id); $pending_ref->execute();
$pending_ref_cnt = $pending_ref->get_result()->fetch_assoc()['c'];

/* Fetch my referrals */
$ref_stmt = $conn->prepare("SELECT * FROM referrals WHERE employee_id = ? ORDER BY created_at DESC");
$ref_stmt->bind_param("i", $employee_id);
$ref_stmt->execute();
$my_referrals = $ref_stmt->get_result();

$name_parts = explode(' ', $_SESSION['name']);
$initials = strtoupper(substr($name_parts[0], 0, 1) . (isset($name_parts[1]) ? substr($name_parts[1], 0, 1) : ''));
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Submit Referral – CorpPortal</title>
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
  <?php include 'includes/sidebar_employee.php'; ?>

  <div class="main-content" id="mainContent">
    <header class="topbar">
      <div class="topbar-left">
        <button class="sidebar-toggle-btn" id="sidebarToggle"><i class="fas fa-bars"></i></button>
        <div class="topbar-breadcrumb"><strong>Employee Portal</strong> <span style="margin:0 6px;color:var(--color-border);">|</span> Referral Management</div>
      </div>
      <div class="topbar-right">
        <div class="topbar-icon-btn"><i class="fas fa-bell"></i></div>
        <div style="display:flex;align-items:center;gap:10px;">
          <div class="topbar-avatar"><?php echo $initials; ?></div>
          <div>
            <div class="topbar-user-name"><?php echo htmlspecialchars($_SESSION['name']); ?></div>
            <div class="topbar-user-role">Employee – <?php echo htmlspecialchars($_SESSION['emp_id']); ?></div>
          </div>
        </div>
        <a href="logout.php" class="btn-secondary-custom" style="font-size:12px;padding:7px 14px;"><i class="fas fa-sign-out-alt"></i> Logout</a>
      </div>
    </header>

    <main class="page-body">
      <div class="page-header">
        <div class="section-chip">Employee Portal</div>
        <h1>Referral Management</h1>
        <p>Refer a candidate to HR. Track the status of all your referrals below.</p>
      </div>

      <?php if ($success): ?>
        <div class="alert-custom alert-success-custom"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?></div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="alert-custom alert-danger-custom"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>

      <!-- Stats -->
      <div class="stats-grid" style="grid-template-columns: repeat(3,1fr);">
        <div class="stat-card">
          <div class="stat-icon purple"><i class="fas fa-user-plus"></i></div>
          <div class="stat-info"><div class="stat-value"><?php echo $total_ref_cnt; ?></div><div class="stat-label">Total Referrals</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon amber"><i class="fas fa-clock"></i></div>
          <div class="stat-info"><div class="stat-value"><?php echo $pending_ref_cnt; ?></div><div class="stat-label">Submitted / Pending</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon green"><i class="fas fa-user-check"></i></div>
          <div class="stat-info"><div class="stat-value"><?php echo $hired_cnt; ?></div><div class="stat-label">Hired</div></div>
        </div>
      </div>

      <!-- Action + Table -->
      <div style="display:flex;justify-content:flex-end;margin-bottom:16px;">
        <button class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#submitRefModal">
          <i class="fas fa-user-plus"></i> Submit New Referral
        </button>
      </div>

      <!-- My Referrals Table -->
      <div class="panel">
        <div class="panel-header">
          <h5><i class="fas fa-list-ul" style="color:var(--color-primary);margin-right:8px;"></i>My Referrals</h5>
          <a href="employee_referral_status.php" class="btn-secondary-custom" style="font-size:12px;padding:7px 14px;">
            <i class="fas fa-search"></i> Track by Phone
          </a>
        </div>
        <div class="panel-body">
          <div class="table-wrapper">
            <table class="portal-table datatable">
              <thead>
                <tr><th>#</th><th>Candidate</th><th>Phone</th><th>Email</th><th>Position</th><th>Status</th><th>Interview</th><th>Submitted</th></tr>
              </thead>
              <tbody>
              <?php $i=1; while($r = $my_referrals->fetch_assoc()): ?>
                <tr>
                  <td><?php echo $i++; ?></td>
                  <td><div class="td-name"><?php echo htmlspecialchars($r['candidate_name']); ?></div></td>
                  <td><span class="td-sub"><?php echo htmlspecialchars($r['candidate_phone']); ?></span></td>
                  <td><span class="td-sub"><?php echo htmlspecialchars($r['candidate_email']); ?></span></td>
                  <td><span class="td-sub"><?php echo htmlspecialchars($r['position']); ?></span></td>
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
                  <td>
                    <?php if ($r['interview_datetime']): ?>
                      <span class="td-sub"><?php echo date('d M Y H:i', strtotime($r['interview_datetime'])); ?></span>
                    <?php else: ?>
                      <span class="td-sub">Not set</span>
                    <?php endif; ?>
                  </td>
                  <td><span class="td-sub"><?php echo date('d M Y', strtotime($r['created_at'])); ?></span></td>
                </tr>
              <?php endwhile; ?>
              <?php if ($i == 1): ?>
                <tr><td colspan="8" style="text-align:center;padding:40px;color:var(--color-muted);">
                  <i class="fas fa-user-friends" style="font-size:32px;display:block;margin-bottom:8px;"></i>
                  No referrals yet. Click "Submit New Referral" to get started!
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

<!-- Submit Referral Modal -->
<div class="modal fade modal-custom" id="submitRefModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-user-plus me-2"></i>Refer a Candidate</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="post" enctype="multipart/form-data">
        <div class="modal-body">
          <div class="form-group">
            <label class="form-label-custom">Candidate Name *</label>
            <input type="text" name="candidate_name" class="form-control-custom" placeholder="Full Name" required>
          </div>
          <div class="form-group">
            <label class="form-label-custom">Candidate Phone *</label>
            <input type="text" name="candidate_phone" class="form-control-custom" placeholder="e.g. +91 98765 43210" required>
            <small style="color:var(--color-muted);font-size:11px;">Use this number later to track referral status.</small>
          </div>
          <div class="form-group">
            <label class="form-label-custom">Candidate Email</label>
            <input type="email" name="candidate_email" class="form-control-custom" placeholder="candidate@email.com">
          </div>
          <div class="form-group">
            <label class="form-label-custom">Position / Role Applied For</label>
            <input type="text" name="position" class="form-control-custom" placeholder="e.g. Software Developer">
          </div>
          <div class="form-group">
            <label class="form-label-custom">Upload Resume (optional)</label>
            <input type="file" name="resume" class="form-control-custom" accept=".pdf,.doc,.docx,.jpg,.png"
                   style="padding:8px; cursor:pointer;">
            <small style="color:var(--color-muted);font-size:11px;">Supported: PDF, DOC, DOCX, images</small>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-secondary-custom" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" name="submit_referral" class="btn-primary-custom">
            <i class="fas fa-paper-plane"></i> Submit Referral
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
<script>document.addEventListener('DOMContentLoaded', function(){ showToast('Referral submitted!', 'success'); });</script>
<?php endif; ?>
<?php if ($error): ?>
<script>document.addEventListener('DOMContentLoaded', function(){ showToast('<?php echo addslashes($error); ?>', 'error'); });</script>
<?php endif; ?>
</body>
</html>
