<?php
session_start();
require 'db.php';

$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $hr_id    = trim($_POST['hr_id']);
    $password = trim($_POST['password']);

    $stmt = $conn->prepare("SELECT * FROM hrs WHERE hr_id = ? AND password = ?");
    $stmt->bind_param("ss", $hr_id, $password);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $_SESSION['role']      = 'hr';
        $_SESSION['hr_id']     = $row['hr_id'];
        $_SESSION['hr_db_id']  = $row['id'];
        $_SESSION['name']      = $row['name'];
        header("Location: hr_dashboard.php");
        exit();
    } else {
        $error = "Invalid HR ID or password. Please try again.";
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>HR Login – CorpPortal</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <link href="assets/css/portal.css" rel="stylesheet">
  <style>
    .login-branding { background: linear-gradient(145deg, #052e16 0%, #14532d 50%, #166534 100%); }
    .login-branding::before { background: radial-gradient(circle, rgba(34,197,94,0.3), transparent 70%); }
    .login-branding::after  { background: radial-gradient(circle, rgba(74,222,128,0.2), transparent 70%); }
    .login-branding .brand-logo { background: linear-gradient(135deg, #22c55e, #4ade80); box-shadow: 0 20px 40px rgba(34,197,94,0.4); }
    .login-submit-btn { background: linear-gradient(135deg, #16a34a, #22c55e); box-shadow: 0 4px 16px rgba(22,163,74,0.35); }
    .login-submit-btn:hover { box-shadow: 0 8px 24px rgba(22,163,74,0.45); }
  </style>
</head>
<body>

<div class="login-page">
  <div class="login-branding">
    <div class="brand-logo"><i class="fas fa-users-cog"></i></div>
    <h1>HR Dashboard</h1>
    <p>Manage referral pipelines, coordinate manager tasks, and drive efficient recruitment processes.</p>
    <ul class="login-features">
      <li><i class="fas fa-check-circle"></i> Review & update candidate referrals</li>
      <li><i class="fas fa-check-circle"></i> Assign strategic tasks to managers</li>
      <li><i class="fas fa-check-circle"></i> Track interview & hiring pipeline</li>
      <li><i class="fas fa-check-circle"></i> Full recruitment workflow visibility</li>
    </ul>
  </div>

  <div class="login-form-side">
    <div class="login-card">
      <div class="login-card-header">
        <span class="role-badge-login role-hr"><i class="fas fa-users-cog"></i> HR Access</span>
        <h2>Welcome Back</h2>
        <p>Sign in with your HR credentials to continue</p>
      </div>

      <?php if ($error): ?>
        <div class="alert-custom alert-danger-custom">
          <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
        </div>
      <?php endif; ?>

      <form method="post" autocomplete="off">
        <div class="form-group">
          <label class="form-label-custom">HR ID</label>
          <div style="position:relative;">
            <i class="fas fa-id-badge" style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--color-muted);"></i>
            <input type="text" name="hr_id" class="form-control-custom" placeholder="e.g. HR001" required
                   style="padding-left:40px;" value="<?php echo isset($_POST['hr_id']) ? htmlspecialchars($_POST['hr_id']) : ''; ?>">
          </div>
        </div>

        <div class="form-group">
          <label class="form-label-custom">Password</label>
          <div class="input-password-wrapper" style="position:relative;">
            <i class="fas fa-lock" style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--color-muted);z-index:1;"></i>
            <input type="password" name="password" id="hrPassword" class="form-control-custom" placeholder="Enter your password" required
                   style="padding-left:40px;">
            <button type="button" class="toggle-password" data-target="hrPassword">
              <i class="fas fa-eye"></i>
            </button>
          </div>
        </div>

        <button type="submit" class="login-submit-btn">
          <i class="fas fa-sign-in-alt"></i> Sign In to HR Dashboard
        </button>
      </form>

      <div class="login-back-link">
        <a href="portal_login.php"><i class="fas fa-arrow-left"></i> Back to Role Selection</a>
      </div>
    </div>
  </div>
</div>

<script src="assets/js/portal.js"></script>
</body>
</html>
