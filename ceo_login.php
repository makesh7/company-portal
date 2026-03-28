<?php
session_start();
require 'db.php';

$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $ceo_id   = trim($_POST['ceo_id']);
    $password = trim($_POST['password']);

    $stmt = $conn->prepare("SELECT * FROM ceos WHERE ceo_id = ? AND password = ?");
    $stmt->bind_param("ss", $ceo_id, $password);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $_SESSION['role']       = 'ceo';
        $_SESSION['ceo_id']     = $row['ceo_id'];
        $_SESSION['ceo_db_id']  = $row['id'];
        $_SESSION['name']       = $row['name'];
        header("Location: ceo_dashboard.php");
        exit();
    } else {
        $error = "Invalid CEO ID or password. Please try again.";
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>CEO Login – CorpPortal</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <link href="assets/css/portal.css" rel="stylesheet">
</head>
<body>

<div class="login-page">

  <!-- Left Branding Panel -->
  <div class="login-branding">
    <div class="brand-logo"><i class="fas fa-crown"></i></div>
    <h1>CEO Dashboard</h1>
    <p>Access your company-wide analytics, team performance, and referral metrics in one powerful control center.</p>
    <ul class="login-features">
      <li><i class="fas fa-check-circle"></i> Full company analytics & KPIs</li>
      <li><i class="fas fa-check-circle"></i> Workflow overview (HR → Manager → Employee)</li>
      <li><i class="fas fa-check-circle"></i> Real-time referral pipeline metrics</li>
      <li><i class="fas fa-check-circle"></i> Organizational headcount snapshot</li>
    </ul>
  </div>

  <!-- Right Login Form -->
  <div class="login-form-side">
    <div class="login-card">
      <div class="login-card-header">
        <span class="role-badge-login role-ceo"><i class="fas fa-crown"></i> CEO Access</span>
        <h2>Welcome Back</h2>
        <p>Sign in with your CEO credentials to continue</p>
      </div>

      <?php if ($error): ?>
        <div class="alert-custom alert-danger-custom">
          <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
        </div>
      <?php endif; ?>

      <form method="post" autocomplete="off">
        <div class="form-group">
          <label class="form-label-custom">CEO ID</label>
          <div style="position:relative;">
            <i class="fas fa-id-badge" style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--color-muted);"></i>
            <input type="text" name="ceo_id" id="ceoId" class="form-control-custom" placeholder="e.g. CEO001" required
                   style="padding-left:40px;" value="<?php echo isset($_POST['ceo_id']) ? htmlspecialchars($_POST['ceo_id']) : ''; ?>">
          </div>
        </div>

        <div class="form-group">
          <label class="form-label-custom">Password</label>
          <div class="input-password-wrapper" style="position:relative;">
            <i class="fas fa-lock" style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--color-muted);z-index:1;"></i>
            <input type="password" name="password" id="ceoPassword" class="form-control-custom" placeholder="Enter your password" required
                   style="padding-left:40px;">
            <button type="button" class="toggle-password" data-target="ceoPassword">
              <i class="fas fa-eye"></i>
            </button>
          </div>
        </div>

        <button type="submit" class="login-submit-btn">
          <i class="fas fa-sign-in-alt"></i> Sign In to CEO Dashboard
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
