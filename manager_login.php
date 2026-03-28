<?php
session_start();
require 'db.php';

$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $mgr_id   = trim($_POST['mgr_id']);
    $password = trim($_POST['password']);

    $stmt = $conn->prepare("SELECT * FROM managers WHERE mgr_id = ? AND password = ?");
    $stmt->bind_param("ss", $mgr_id, $password);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $_SESSION['role']      = 'manager';
        $_SESSION['mgr_id']    = $row['mgr_id'];
        $_SESSION['mgr_db_id'] = $row['id'];
        $_SESSION['name']      = $row['name'];
        header("Location: manager_dashboard.php");
        exit();
    } else {
        $error = "Invalid Manager ID or password. Please try again.";
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Manager Login – CorpPortal</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <link href="assets/css/portal.css" rel="stylesheet">
  <style>
    .login-branding { background: linear-gradient(145deg, #431407 0%, #7c2d12 50%, #9a3412 100%); }
    .login-branding::before { background: radial-gradient(circle, rgba(249,115,22,0.3), transparent 70%); }
    .login-branding::after  { background: radial-gradient(circle, rgba(251,146,60,0.2), transparent 70%); }
    .login-branding .brand-logo { background: linear-gradient(135deg, #f97316, #fb923c); box-shadow: 0 20px 40px rgba(249,115,22,0.4); }
    .login-submit-btn { background: linear-gradient(135deg, #ea580c, #f97316); box-shadow: 0 4px 16px rgba(234,88,12,0.35); }
    .login-submit-btn:hover { box-shadow: 0 8px 24px rgba(234,88,12,0.45); }
  </style>
</head>
<body>

<div class="login-page">
  <div class="login-branding">
    <div class="brand-logo"><i class="fas fa-user-shield"></i></div>
    <h1>Manager Dashboard</h1>
    <p>View tasks from HR, manage your team's assignments, track progress, and give employee feedback.</p>
    <ul class="login-features">
      <li><i class="fas fa-check-circle"></i> View tasks assigned by HR</li>
      <li><i class="fas fa-check-circle"></i> Assign work to available employees</li>
      <li><i class="fas fa-check-circle"></i> Track employee task completion</li>
      <li><i class="fas fa-check-circle"></i> Provide detailed feedback per task</li>
    </ul>
  </div>

  <div class="login-form-side">
    <div class="login-card">
      <div class="login-card-header">
        <span class="role-badge-login role-manager"><i class="fas fa-user-shield"></i> Manager Access</span>
        <h2>Welcome Back</h2>
        <p>Sign in with your Manager credentials to continue</p>
      </div>

      <?php if ($error): ?>
        <div class="alert-custom alert-danger-custom">
          <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
        </div>
      <?php endif; ?>

      <form method="post" autocomplete="off">
        <div class="form-group">
          <label class="form-label-custom">Manager ID</label>
          <div style="position:relative;">
            <i class="fas fa-id-badge" style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--color-muted);"></i>
            <input type="text" name="mgr_id" class="form-control-custom" placeholder="e.g. MGR001" required
                   style="padding-left:40px;" value="<?php echo isset($_POST['mgr_id']) ? htmlspecialchars($_POST['mgr_id']) : ''; ?>">
          </div>
        </div>

        <div class="form-group">
          <label class="form-label-custom">Password</label>
          <div class="input-password-wrapper" style="position:relative;">
            <i class="fas fa-lock" style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--color-muted);z-index:1;"></i>
            <input type="password" name="password" id="mgrPassword" class="form-control-custom" placeholder="Enter your password" required
                   style="padding-left:40px;">
            <button type="button" class="toggle-password" data-target="mgrPassword">
              <i class="fas fa-eye"></i>
            </button>
          </div>
        </div>

        <button type="submit" class="login-submit-btn">
          <i class="fas fa-sign-in-alt"></i> Sign In to Manager Dashboard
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
