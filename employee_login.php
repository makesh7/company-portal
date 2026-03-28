<?php
session_start();
require 'db.php';

$error = "";

if (isset($_SESSION['role']) && $_SESSION['role'] === 'employee') {
    header("Location: employee_dashboard.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $emp_id   = trim($_POST['emp_id']);
    $password = trim($_POST['password']);

    $stmt = $conn->prepare("SELECT * FROM employees WHERE emp_id = ? AND password = ?");
    $stmt->bind_param("ss", $emp_id, $password);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $_SESSION['role']      = 'employee';
        $_SESSION['emp_id']    = $row['emp_id'];
        $_SESSION['emp_db_id'] = $row['id'];
        $_SESSION['name']      = $row['name'];
        header("Location: employee_dashboard.php");
        exit();
    } else {
        $error = "Invalid Employee ID or password. Please try again.";
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Employee Login – CorpPortal</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <link href="assets/css/portal.css" rel="stylesheet">
</head>
<body>

<div class="login-page">
  <div class="login-branding">
    <div class="brand-logo"><i class="fas fa-user-tie"></i></div>
    <h1>Employee Portal</h1>
    <p>Track your assigned tasks, submit candidate referrals, and monitor your referral pipeline status.</p>
    <ul class="login-features">
      <li><i class="fas fa-check-circle"></i> View & update your assigned tasks</li>
      <li><i class="fas fa-check-circle"></i> Submit referrals for candidates</li>
      <li><i class="fas fa-check-circle"></i> Track referral hiring status</li>
      <li><i class="fas fa-check-circle"></i> Receive manager feedback on tasks</li>
    </ul>
  </div>

  <div class="login-form-side">
    <div class="login-card">
      <div class="login-card-header">
        <span class="role-badge-login role-employee"><i class="fas fa-user-tie"></i> Employee Access</span>
        <h2>Welcome Back</h2>
        <p>Sign in with your Employee credentials to continue</p>
      </div>

      <?php if ($error): ?>
        <div class="alert-custom alert-danger-custom">
          <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
        </div>
      <?php endif; ?>

      <form method="post" autocomplete="off">
        <div class="form-group">
          <label class="form-label-custom">Employee ID</label>
          <div style="position:relative;">
            <i class="fas fa-id-badge" style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--color-muted);"></i>
            <input type="text" name="emp_id" class="form-control-custom" placeholder="e.g. EMP001" required
                   style="padding-left:40px;" value="<?php echo isset($_POST['emp_id']) ? htmlspecialchars($_POST['emp_id']) : ''; ?>">
          </div>
        </div>

        <div class="form-group">
          <label class="form-label-custom">Password</label>
          <div class="input-password-wrapper" style="position:relative;">
            <i class="fas fa-lock" style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--color-muted);z-index:1;"></i>
            <input type="password" name="password" id="empPassword" class="form-control-custom" placeholder="Enter your password" required
                   style="padding-left:40px;">
            <button type="button" class="toggle-password" data-target="empPassword">
              <i class="fas fa-eye"></i>
            </button>
          </div>
        </div>

        <button type="submit" class="login-submit-btn">
          <i class="fas fa-sign-in-alt"></i> Sign In to Employee Portal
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
