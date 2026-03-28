<?php
session_start();
require 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'employee') {
    header("Location: employee_login.php");
    exit();
}

$employee_id = $_SESSION['emp_db_id'];
$result_rows = [];
$error       = "";
$info        = "";
$searched    = false;

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['check_status'])) {
    $searched = true;
    $phone = trim($_POST['candidate_phone']);
    if ($phone == "") {
        $error = "Please enter a candidate phone number to search.";
    } else {
        $stmt = $conn->prepare("SELECT * FROM referrals WHERE employee_id = ? AND candidate_phone = ? ORDER BY created_at DESC");
        $stmt->bind_param("is", $employee_id, $phone);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res->num_rows > 0) {
            while ($row = $res->fetch_assoc()) { $result_rows[] = $row; }
        } else {
            $info = "No referrals found for phone number <strong>" . htmlspecialchars($phone) . "</strong>. Please check and try again.";
        }
    }
}

$name_parts = explode(' ', $_SESSION['name']);
$initials = strtoupper(substr($name_parts[0], 0, 1) . (isset($name_parts[1]) ? substr($name_parts[1], 0, 1) : ''));
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Track Referral Status – CorpPortal</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <link href="assets/css/portal.css" rel="stylesheet">
</head>
<body>
<div class="portal-wrapper">
  <?php include 'includes/sidebar_employee.php'; ?>

  <div class="main-content" id="mainContent">
    <header class="topbar">
      <div class="topbar-left">
        <button class="sidebar-toggle-btn" id="sidebarToggle"><i class="fas fa-bars"></i></button>
        <div class="topbar-breadcrumb"><strong>Employee Portal</strong> <span style="margin:0 6px;color:var(--color-border);">|</span> Track Referral Status</div>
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
        <h1>Track Referral Status</h1>
        <p>Enter the candidate's phone number to look up referral details and current hiring status.</p>
      </div>

      <?php if ($error): ?>
        <div class="alert-custom alert-danger-custom"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
      <?php endif; ?>
      <?php if ($info): ?>
        <div class="alert-custom alert-info-custom"><i class="fas fa-info-circle"></i> <?php echo $info; ?></div>
      <?php endif; ?>

      <div style="display:grid; grid-template-columns: 340px 1fr; gap:24px; align-items:start;">

        <!-- Search Card -->
        <div class="panel" style="margin-bottom:0;">
          <div class="panel-header"><h5><i class="fas fa-search" style="color:var(--color-primary);margin-right:8px;"></i>Search by Phone</h5></div>
          <div class="panel-body">
            <p style="font-size:13px;color:var(--color-muted);margin-bottom:16px;">
              Use the same phone number you provided when submitting the referral.
            </p>
            <form method="post">
              <div class="form-group">
                <label class="form-label-custom">Candidate Phone Number</label>
                <div style="position:relative;">
                  <i class="fas fa-phone" style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--color-muted);"></i>
                  <input type="text" name="candidate_phone" class="form-control-custom" placeholder="e.g. +91 98765 43210" required
                         style="padding-left:40px;" value="<?php echo isset($_POST['candidate_phone']) ? htmlspecialchars($_POST['candidate_phone']) : ''; ?>">
                </div>
              </div>
              <button type="submit" name="check_status" class="btn-primary-custom" style="width:100%;justify-content:center;">
                <i class="fas fa-search"></i> Check Referral Status
              </button>
            </form>

            <div style="margin-top:20px; padding-top:16px; border-top:1px solid var(--color-border);">
              <a href="employee_referral.php" class="btn-secondary-custom" style="width:100%;justify-content:center;font-size:12px;">
                <i class="fas fa-arrow-left"></i> Back to Referrals
              </a>
            </div>
          </div>
        </div>

        <!-- Results -->
        <div>
          <?php if ($searched && count($result_rows) > 0): ?>
            <?php foreach ($result_rows as $r): ?>
              <?php
                $statusMap = [
                  'Submitted'           => ['class' => 'badge-submitted',   'icon' => 'fa-paper-plane',     'step' => 1],
                  'Resume Selected'     => ['class' => 'badge-selected',    'icon' => 'fa-file-alt',        'step' => 2],
                  'Interview Scheduled' => ['class' => 'badge-interview',   'icon' => 'fa-calendar-check',  'step' => 3],
                  'Hired'               => ['class' => 'badge-hired',       'icon' => 'fa-user-check',      'step' => 4],
                  'Rejected'            => ['class' => 'badge-rejected',    'icon' => 'fa-user-times',      'step' => 0],
                ];
                $sInfo = $statusMap[$r['status']] ?? ['class' => 'badge-submitted', 'icon' => 'fa-question', 'step' => 1];
              ?>
              <div class="panel" style="margin-bottom:16px;">
                <div class="panel-header">
                  <h5><i class="fas fa-user-circle" style="color:var(--color-primary);margin-right:8px;"></i><?php echo htmlspecialchars($r['candidate_name']); ?></h5>
                  <span class="badge-status <?php echo $sInfo['class']; ?>">
                    <i class="fas <?php echo $sInfo['icon']; ?>" style="margin-right:4px;font-size:10px;"></i>
                    <?php echo $r['status']; ?>
                  </span>
                </div>
                <div class="panel-body">
                  <!-- Pipeline progress strip -->
                  <?php if ($r['status'] !== 'Rejected'): ?>
                  <div style="margin-bottom:24px;">
                    <div style="display:flex;align-items:center;gap:0;">
                      <?php
                      $steps = ['Submitted','Resume Selected','Interview Scheduled','Hired'];
                      $currentStep = $sInfo['step'];
                      foreach ($steps as $idx => $step):
                        $stepNum = $idx + 1;
                        $isDone = $currentStep >= $stepNum;
                        $isActive = $currentStep === $stepNum;
                      ?>
                        <div style="display:flex;flex-direction:column;align-items:center;flex:1;">
                          <div style="width:32px;height:32px;border-radius:50%;background:<?php echo $isDone ? 'var(--color-primary)' : 'var(--color-border)'; ?>;
                               color:<?php echo $isDone ? '#fff' : 'var(--color-muted)'; ?>;
                               display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;
                               box-shadow:<?php echo $isActive ? '0 0 0 4px rgba(79,70,229,0.2)' : 'none'; ?>">
                            <?php echo $isDone ? '<i class="fas fa-check" style="font-size:11px;"></i>' : $stepNum; ?>
                          </div>
                          <span style="font-size:10px;margin-top:5px;text-align:center;color:<?php echo $isDone ? 'var(--color-primary)' : 'var(--color-muted)'; ?>;font-weight:<?php echo $isDone ? '600' : '400'; ?>;">
                            <?php echo $step; ?>
                          </span>
                        </div>
                        <?php if ($idx < count($steps) - 1): ?>
                          <div style="height:2px;flex:1;background:<?php echo $currentStep > $stepNum ? 'var(--color-primary)' : 'var(--color-border)'; ?>;margin-bottom:18px;"></div>
                        <?php endif; ?>
                      <?php endforeach; ?>
                    </div>
                  </div>
                  <?php else: ?>
                    <div class="alert-custom alert-danger-custom" style="margin-bottom:20px;">
                      <i class="fas fa-times-circle"></i> This candidate's application has been <strong>Rejected</strong>.
                    </div>
                  <?php endif; ?>

                  <!-- Details Grid -->
                  <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;">
                    <div>
                      <div class="form-label-custom">Phone</div>
                      <div style="font-size:14px;font-weight:500;"><?php echo htmlspecialchars($r['candidate_phone']); ?></div>
                    </div>
                    <div>
                      <div class="form-label-custom">Email</div>
                      <div style="font-size:14px;font-weight:500;"><?php echo $r['candidate_email'] ? htmlspecialchars($r['candidate_email']) : '—'; ?></div>
                    </div>
                    <div>
                      <div class="form-label-custom">Position</div>
                      <div style="font-size:14px;font-weight:500;"><?php echo $r['position'] ? htmlspecialchars($r['position']) : '—'; ?></div>
                    </div>
                    <div>
                      <div class="form-label-custom">Submitted</div>
                      <div style="font-size:14px;font-weight:500;"><?php echo date('d M Y', strtotime($r['created_at'])); ?></div>
                    </div>
                    <div>
                      <div class="form-label-custom">Interview Date</div>
                      <div style="font-size:14px;font-weight:500;">
                        <?php echo $r['interview_datetime'] ? date('d M Y, h:i A', strtotime($r['interview_datetime'])) : '—'; ?>
                      </div>
                    </div>
                    <div>
                      <div class="form-label-custom">Resume</div>
                      <div>
                        <?php if (!empty($r['resume_path'])): ?>
                          <a href="<?php echo htmlspecialchars($r['resume_path']); ?>" target="_blank" class="btn-primary-custom" style="padding:5px 12px;font-size:11px;">
                            <i class="fas fa-file-pdf"></i> View
                          </a>
                        <?php else: ?>
                          <span style="font-size:14px;color:var(--color-muted);">Not uploaded</span>
                        <?php endif; ?>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>

          <?php elseif (!$searched): ?>
            <div class="panel" style="margin-bottom:0;">
              <div class="panel-body" style="text-align:center;padding:60px;">
                <i class="fas fa-search" style="font-size:48px;color:var(--color-border);display:block;margin-bottom:16px;"></i>
                <h5 style="color:var(--color-muted);font-weight:500;">Enter a phone number to search</h5>
                <p class="td-sub">Use the form on the left to look up any referral by candidate phone number.</p>
              </div>
            </div>
          <?php endif; ?>
        </div>

      </div>
    </main>
  </div>
</div>

<script src="assets/js/portal.js"></script>
</body>
</html>
