<?php
session_start();
require 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'hr') {
    header("Location: hr_login.php");
    exit();
}

$success = "";
$error   = "";

/* Update referral status */
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_referral'])) {
    $ref_id             = (int)$_POST['ref_id'];
    $status             = $_POST['status'] ?? '';
    $interview_datetime = !empty($_POST['interview_datetime']) ? $_POST['interview_datetime'] : null;
    $valid_status       = ['Submitted','Resume Selected','Interview Scheduled','Hired','Rejected'];

    if (!in_array($status, $valid_status)) {
        $error = "Invalid status value.";
    } else {
        if ($interview_datetime) {
            $stmt = $conn->prepare("UPDATE referrals SET status = ?, interview_datetime = ? WHERE id = ?");
            $stmt->bind_param("ssi", $status, $interview_datetime, $ref_id);
        } else {
            $stmt = $conn->prepare("UPDATE referrals SET status = ? WHERE id = ?");
            $stmt->bind_param("si", $status, $ref_id);
        }
        $success = $stmt->execute() ? "Referral status updated successfully." : "Failed to update referral status.";
    }
}

/* Stats */
$total_ref   = $conn->query("SELECT COUNT(*) AS c FROM referrals")->fetch_assoc()['c'];
$submitted   = $conn->query("SELECT COUNT(*) AS c FROM referrals WHERE status='Submitted'")->fetch_assoc()['c'];
$selected    = $conn->query("SELECT COUNT(*) AS c FROM referrals WHERE status='Resume Selected'")->fetch_assoc()['c'];
$interview   = $conn->query("SELECT COUNT(*) AS c FROM referrals WHERE status='Interview Scheduled'")->fetch_assoc()['c'];
$hired       = $conn->query("SELECT COUNT(*) AS c FROM referrals WHERE status='Hired'")->fetch_assoc()['c'];
$rejected    = $conn->query("SELECT COUNT(*) AS c FROM referrals WHERE status='Rejected'")->fetch_assoc()['c'];

/* Fetch all referrals */
$referrals = $conn->query("SELECT r.*, e.emp_id, e.name AS employee_name
    FROM referrals r JOIN employees e ON r.employee_id = e.id ORDER BY r.created_at DESC");

$name_parts = explode(' ', $_SESSION['name']);
$initials = strtoupper(substr($name_parts[0], 0, 1) . (isset($name_parts[1]) ? substr($name_parts[1], 0, 1) : ''));
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>HR Referrals – CorpPortal</title>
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
    <header class="topbar">
      <div class="topbar-left">
        <button class="sidebar-toggle-btn" id="sidebarToggle"><i class="fas fa-bars"></i></button>
        <div class="topbar-breadcrumb"><strong>HR Portal</strong> <span style="margin:0 6px;color:var(--color-border);">|</span> Referrals Management</div>
      </div>
      <div class="topbar-right">
        <div class="topbar-icon-btn"><i class="fas fa-bell"></i></div>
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
        <div class="section-chip" style="background:#f0fdf4;color:#22c55e;">HR Portal</div>
        <h1>Referrals Dashboard</h1>
        <p>Review candidate referrals from employees and update their recruitment pipeline status.</p>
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
          <div class="stat-icon blue"><i class="fas fa-users"></i></div>
          <div class="stat-info"><div class="stat-value"><?php echo $total_ref; ?></div><div class="stat-label">Total Referrals</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon sky"><i class="fas fa-paper-plane"></i></div>
          <div class="stat-info"><div class="stat-value"><?php echo $submitted; ?></div><div class="stat-label">Submitted</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon indigo"><i class="fas fa-file-alt"></i></div>
          <div class="stat-info"><div class="stat-value"><?php echo $selected; ?></div><div class="stat-label">Resume Selected</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon amber"><i class="fas fa-calendar-check"></i></div>
          <div class="stat-info"><div class="stat-value"><?php echo $interview; ?></div><div class="stat-label">Interview Scheduled</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon green"><i class="fas fa-user-check"></i></div>
          <div class="stat-info"><div class="stat-value"><?php echo $hired; ?></div><div class="stat-label">Hired</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon red"><i class="fas fa-user-times"></i></div>
          <div class="stat-info"><div class="stat-value"><?php echo $rejected; ?></div><div class="stat-label">Rejected</div></div>
        </div>
      </div>

      <!-- Referrals Table -->
      <div class="panel">
        <div class="panel-header">
          <h5><i class="fas fa-users" style="color:#22c55e;margin-right:8px;"></i>All Candidate Referrals</h5>
          <span class="td-sub"><?php echo $total_ref; ?> total referrals</span>
        </div>
        <div class="panel-body">
          <div class="table-wrapper">
            <table class="portal-table datatable">
              <thead>
                <tr>
                  <th>#</th><th>Employee</th><th>Candidate</th><th>Contact</th><th>Position</th><th>Resume</th><th>Status</th><th>Interview</th><th>Update</th>
                </tr>
              </thead>
              <tbody>
              <?php $i = 1; while($r = $referrals->fetch_assoc()): ?>
                <tr>
                  <td><?php echo $i++; ?></td>
                  <td>
                    <div class="td-name"><?php echo htmlspecialchars($r['employee_name']); ?></div>
                    <div class="td-sub"><?php echo htmlspecialchars($r['emp_id']); ?></div>
                  </td>
                  <td><div class="td-name"><?php echo htmlspecialchars($r['candidate_name']); ?></div></td>
                  <td>
                    <div class="td-sub"><?php echo htmlspecialchars($r['candidate_phone']); ?></div>
                    <div class="td-sub"><?php echo htmlspecialchars($r['candidate_email']); ?></div>
                  </td>
                  <td><span class="td-sub"><?php echo htmlspecialchars($r['position']); ?></span></td>
                  <td>
                    <?php if (!empty($r['resume_path'])): ?>
                      <a href="<?php echo htmlspecialchars($r['resume_path']); ?>" target="_blank" class="btn-primary-custom" style="padding:5px 10px;font-size:11px;">
                        <i class="fas fa-file-pdf"></i> View
                      </a>
                    <?php else: ?>
                      <span class="td-sub">Not uploaded</span>
                    <?php endif; ?>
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
                  <td>
                    <?php if ($r['interview_datetime']): ?>
                      <span class="td-sub"><?php echo date('d M Y H:i', strtotime($r['interview_datetime'])); ?></span>
                    <?php else: ?>
                      <span class="td-sub">Not set</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <button class="btn-icon" title="Update status"
                            data-bs-toggle="modal" data-bs-target="#updateRefModal"
                            data-ref-id="<?php echo $r['id']; ?>"
                            data-status="<?php echo htmlspecialchars($r['status']); ?>"
                            data-interview="<?php echo $r['interview_datetime'] ? date('Y-m-d\TH:i', strtotime($r['interview_datetime'])) : ''; ?>">
                      <i class="fas fa-edit"></i>
                    </button>
                  </td>
                </tr>
              <?php endwhile; ?>
              <?php if ($i == 1): ?>
                <tr><td colspan="9" style="text-align:center;padding:40px;color:var(--color-muted);">
                  <i class="fas fa-inbox" style="font-size:32px;display:block;margin-bottom:8px;"></i>
                  No referrals submitted yet.
                </td></tr>
              <?php endif; ?>
              </tbody>
            </table>
          </div>
          <div style="margin-top:10px;">
            <span class="td-sub"><i class="fas fa-info-circle"></i> Status changes are immediately visible to the referring employee.</span>
          </div>
        </div>
      </div>
    </main>
  </div>
</div>

<!-- Update Referral Modal -->
<div class="modal fade modal-custom" id="updateRefModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header" style="background:linear-gradient(135deg,#16a34a,#22c55e);">
        <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Update Referral Status</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="post">
        <div class="modal-body">
          <input type="hidden" name="ref_id" id="modalRefId">
          <div class="form-group">
            <label class="form-label-custom">Status</label>
            <select name="status" id="modalRefStatus" class="form-select-custom" required>
              <option value="Submitted">Submitted</option>
              <option value="Resume Selected">Resume Selected</option>
              <option value="Interview Scheduled">Interview Scheduled</option>
              <option value="Hired">Hired</option>
              <option value="Rejected">Rejected</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label-custom">Interview Date & Time <span style="font-weight:400;text-transform:none;">(optional)</span></label>
            <input type="datetime-local" name="interview_datetime" id="modalInterview" class="form-control-custom">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-secondary-custom" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" name="update_referral" class="btn-primary-custom" style="background:linear-gradient(135deg,#16a34a,#22c55e);box-shadow:0 4px 14px rgba(22,163,74,.3);">
            <i class="fas fa-save"></i> Save Changes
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
<script>
// Populate modal from data attributes
document.getElementById('updateRefModal').addEventListener('show.bs.modal', function(e) {
  const btn = e.relatedTarget;
  document.getElementById('modalRefId').value    = btn.dataset.refId;
  document.getElementById('modalRefStatus').value = btn.dataset.status;
  document.getElementById('modalInterview').value = btn.dataset.interview || '';
});
</script>
<?php if ($success): ?>
<script>document.addEventListener('DOMContentLoaded', function(){ showToast('<?php echo addslashes($success); ?>', 'success'); });</script>
<?php endif; ?>
<?php if ($error): ?>
<script>document.addEventListener('DOMContentLoaded', function(){ showToast('<?php echo addslashes($error); ?>', 'error'); });</script>
<?php endif; ?>
</body>
</html>
