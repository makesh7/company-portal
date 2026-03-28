<?php
session_start();
require 'db.php';

// Auto-create contact_messages table if it doesn't exist
$conn->query("
  CREATE TABLE IF NOT EXISTS `contact_messages` (
    `id`         INT(11) NOT NULL AUTO_INCREMENT,
    `name`       VARCHAR(100) NOT NULL,
    `email`      VARCHAR(100) NOT NULL,
    `message`    TEXT NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
");

// Handle Quick Message form submission
$msg_status = null; // null | 'success' | 'error'
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['contact_submit'])) {
    $name    = trim($_POST['contact_name'] ?? '');
    $email   = trim($_POST['contact_email'] ?? '');
    $message = trim($_POST['contact_message'] ?? '');

    if ($name !== '' && $email !== '' && $message !== '') {
        $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, message) VALUES (?, ?, ?)");
        $stmt->bind_param('sss', $name, $email, $message);
        $msg_status = $stmt->execute() ? 'success' : 'error';
        $stmt->close();
    } else {
        $msg_status = 'empty';
    }
}

$total_employees = $conn->query("SELECT COUNT(*) AS c FROM employees")->fetch_assoc()['c'];
$total_managers  = $conn->query("SELECT COUNT(*) AS c FROM managers")->fetch_assoc()['c'];
$total_hr        = $conn->query("SELECT COUNT(*) AS c FROM hrs")->fetch_assoc()['c'];
$total_ceo       = $conn->query("SELECT COUNT(*) AS c FROM ceos")->fetch_assoc()['c'];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>SalesForce Pro – Product Sales & Employee Referral Management</title>
  <meta name="description" content="Enterprise-grade Product Sales Management and Employee Referral System powering smarter teams and faster growth.">
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <!-- Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
  <!-- Font Awesome -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <!-- Bootstrap -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

  <style>
    :root {
      --primary: #6366f1;
      --primary-dark: #4f46e5;
      --accent: #06b6d4;
      --accent2: #10b981;
      --dark: #0f0f1a;
      --dark2: #14142b;
      --card-bg: rgba(255,255,255,0.04);
      --border: rgba(255,255,255,0.09);
      --text-muted: rgba(255,255,255,0.5);
    }

    * { box-sizing: border-box; margin: 0; padding: 0; }

    html { scroll-behavior: smooth; }

    body {
      font-family: 'Inter', sans-serif;
      background: var(--dark);
      color: #fff;
      overflow-x: hidden;
    }

    /* ──────── SCROLLBAR ──────── */
    ::-webkit-scrollbar { width: 5px; }
    ::-webkit-scrollbar-thumb { background: var(--primary); border-radius: 10px; }

    /* ──────── NAVBAR ──────── */
    .navbar-main {
      position: fixed;
      top: 0; left: 0; right: 0;
      z-index: 999;
      padding: 16px 0;
      background: rgba(15,15,26,0.82);
      backdrop-filter: blur(18px);
      border-bottom: 1px solid var(--border);
      transition: padding 0.3s;
    }

    .navbar-main .brand {
      font-size: 1.3rem;
      font-weight: 800;
      background: linear-gradient(90deg, var(--primary), var(--accent));
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      text-decoration: none;
    }

    .navbar-main .nav-links {
      list-style: none;
      display: flex;
      align-items: center;
      gap: 8px;
      margin: 0;
    }

    .navbar-main .nav-links a {
      color: rgba(255,255,255,0.7);
      text-decoration: none;
      font-size: 0.875rem;
      font-weight: 500;
      padding: 6px 14px;
      border-radius: 8px;
      transition: all 0.25s;
    }

    .navbar-main .nav-links a:hover {
      color: #fff;
      background: rgba(99,102,241,0.15);
    }

    .btn-portal {
      background: linear-gradient(135deg, var(--primary), var(--primary-dark));
      color: #fff !important;
      padding: 8px 22px !important;
      border-radius: 10px !important;
      font-weight: 600 !important;
      font-size: 0.875rem !important;
      box-shadow: 0 4px 18px rgba(99,102,241,0.35);
      transition: all 0.25s !important;
      border: none !important;
    }

    .btn-portal:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 28px rgba(99,102,241,0.5) !important;
    }

    .navbar-toggler-main {
      display: none;
      background: none;
      border: 1px solid var(--border);
      color: #fff;
      padding: 6px 12px;
      border-radius: 8px;
      cursor: pointer;
    }

    @media (max-width: 768px) {
      .navbar-toggler-main { display: block; }
      .nav-collapse { display: none; flex-direction: column; gap: 6px; width: 100%; padding-top: 12px; }
      .nav-collapse.open { display: flex; }
      .navbar-main .nav-links { flex-direction: column; align-items: flex-start; }
    }

    /* ──────── HERO ──────── */
    .hero {
      min-height: 100vh;
      display: flex;
      align-items: center;
      position: relative;
      overflow: hidden;
      padding: 120px 0 80px;
    }

    .hero-bg {
      position: absolute;
      inset: 0;
      background: radial-gradient(ellipse 80% 60% at 60% 40%, rgba(99,102,241,0.18) 0%, transparent 70%),
                  radial-gradient(ellipse 50% 50% at 10% 80%, rgba(6,182,212,0.12) 0%, transparent 60%),
                  var(--dark);
    }

    .hero-grid {
      position: absolute;
      inset: 0;
      background-image:
        linear-gradient(rgba(255,255,255,0.03) 1px, transparent 1px),
        linear-gradient(90deg, rgba(255,255,255,0.03) 1px, transparent 1px);
      background-size: 60px 60px;
    }

    .hero-badge {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      background: rgba(99,102,241,0.15);
      border: 1px solid rgba(99,102,241,0.35);
      border-radius: 999px;
      padding: 6px 16px;
      font-size: 0.78rem;
      font-weight: 600;
      color: #a5b4fc;
      margin-bottom: 28px;
      animation: fadeInDown 0.8s ease both;
    }

    .hero-badge .dot {
      width: 7px; height: 7px;
      border-radius: 50%;
      background: #10b981;
      box-shadow: 0 0 8px #10b981;
      animation: pulse 1.8s infinite;
    }

    .hero-title {
      font-size: clamp(2.2rem, 5vw, 3.8rem);
      font-weight: 900;
      line-height: 1.1;
      letter-spacing: -1.5px;
      animation: fadeInUp 0.9s ease both;
      animation-delay: 0.1s;
    }

    .hero-title .highlight {
      background: linear-gradient(90deg, var(--primary), var(--accent));
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
    }

    .hero-sub {
      margin-top: 20px;
      font-size: 1.05rem;
      line-height: 1.75;
      color: var(--text-muted);
      max-width: 520px;
      animation: fadeInUp 1s ease both;
      animation-delay: 0.2s;
    }

    .hero-actions {
      margin-top: 36px;
      display: flex;
      gap: 14px;
      flex-wrap: wrap;
      animation: fadeInUp 1s ease both;
      animation-delay: 0.3s;
    }

    .btn-primary-hero {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      background: linear-gradient(135deg, var(--primary), var(--primary-dark));
      color: #fff;
      padding: 14px 30px;
      border-radius: 12px;
      font-weight: 700;
      font-size: 0.95rem;
      text-decoration: none;
      box-shadow: 0 6px 24px rgba(99,102,241,0.4);
      transition: all 0.3s;
    }

    .btn-primary-hero:hover {
      color: #fff;
      transform: translateY(-3px);
      box-shadow: 0 12px 32px rgba(99,102,241,0.55);
    }

    .btn-ghost-hero {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      border: 1px solid var(--border);
      background: rgba(255,255,255,0.05);
      color: rgba(255,255,255,0.8);
      padding: 14px 28px;
      border-radius: 12px;
      font-weight: 600;
      font-size: 0.95rem;
      text-decoration: none;
      transition: all 0.3s;
    }

    .btn-ghost-hero:hover {
      color: #fff;
      background: rgba(255,255,255,0.1);
      border-color: rgba(255,255,255,0.25);
    }

    /* Hero stats card */
    .hero-stats-card {
      background: rgba(255,255,255,0.04);
      border: 1px solid var(--border);
      border-radius: 24px;
      padding: 28px;
      backdrop-filter: blur(12px);
      animation: floatY 5s ease-in-out infinite;
    }

    .hero-stats-card .stat-box {
      background: rgba(255,255,255,0.05);
      border: 1px solid var(--border);
      border-radius: 14px;
      padding: 18px 16px;
      text-align: center;
    }

    .hero-stats-card .stat-box .num {
      font-size: 2rem;
      font-weight: 800;
      background: linear-gradient(135deg, var(--primary), var(--accent));
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
    }

    .hero-stats-card .stat-box .label {
      font-size: 0.75rem;
      color: var(--text-muted);
      margin-top: 2px;
    }

    .chip-bar {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
      margin-top: 18px;
    }

    .chip-bar .chip {
      background: rgba(99,102,241,0.13);
      border: 1px solid rgba(99,102,241,0.25);
      color: #a5b4fc;
      font-size: 0.72rem;
      font-weight: 600;
      padding: 4px 12px;
      border-radius: 999px;
    }

    /* ──────── SECTION SHARED ──────── */
    .section-wrap { padding: 90px 0; }
    .section-wrap.alt { background: rgba(255,255,255,0.018); }

    .sect-label {
      font-size: 0.72rem;
      font-weight: 700;
      letter-spacing: 3px;
      text-transform: uppercase;
      background: linear-gradient(90deg, var(--primary), var(--accent));
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      margin-bottom: 10px;
    }

    .sect-title {
      font-size: clamp(1.7rem, 3.5vw, 2.5rem);
      font-weight: 800;
      letter-spacing: -0.5px;
      margin-bottom: 14px;
    }

    .sect-desc {
      color: var(--text-muted);
      font-size: 0.97rem;
      line-height: 1.75;
      max-width: 600px;
      margin: 0 auto 50px;
      text-align: center;
    }

    /* ──────── GLASS CARDS ──────── */
    .g-card {
      background: var(--card-bg);
      border: 1px solid var(--border);
      border-radius: 20px;
      padding: 28px 24px;
      transition: all 0.35s ease;
      position: relative;
      overflow: hidden;
    }

    .g-card::before {
      content: '';
      position: absolute;
      top: 0; left: 0; right: 0;
      height: 2px;
      background: linear-gradient(90deg, var(--primary), var(--accent));
      opacity: 0;
      transition: opacity 0.35s;
    }

    .g-card:hover {
      transform: translateY(-6px);
      border-color: rgba(99,102,241,0.3);
      box-shadow: 0 20px 50px rgba(0,0,0,0.4), 0 0 0 1px rgba(99,102,241,0.1);
    }

    .g-card:hover::before { opacity: 1; }

    .g-card .icon-wrap {
      width: 52px; height: 52px;
      border-radius: 14px;
      display: flex; align-items: center; justify-content: center;
      font-size: 1.3rem;
      margin-bottom: 18px;
    }

    .g-card h5 {
      font-size: 1.05rem;
      font-weight: 700;
      margin-bottom: 10px;
    }

    .g-card p {
      font-size: 0.87rem;
      color: var(--text-muted);
      line-height: 1.7;
    }

    /* ──────── ROLE CARDS ──────── */
    .role-card {
      background: var(--card-bg);
      border: 1px solid var(--border);
      border-radius: 20px;
      padding: 32px 20px;
      text-align: center;
      transition: all 0.35s;
      text-decoration: none;
      color: inherit;
      display: block;
    }

    .role-card:hover {
      transform: translateY(-8px);
      color: inherit;
    }

    .role-icon {
      width: 64px; height: 64px;
      border-radius: 18px;
      display: flex; align-items: center; justify-content: center;
      font-size: 1.5rem;
      margin: 0 auto 16px;
    }

    .role-card h6 { font-weight: 700; font-size: 1rem; margin-bottom: 8px; }
    .role-card p { font-size: 0.8rem; color: var(--text-muted); line-height: 1.6; }

    /* ──────── REFERRAL SECTION ──────── */
    .referral-banner {
      background: linear-gradient(135deg, rgba(99,102,241,0.2) 0%, rgba(6,182,212,0.12) 100%);
      border: 1px solid rgba(99,102,241,0.25);
      border-radius: 28px;
      padding: 52px 40px;
      position: relative;
      overflow: hidden;
    }

    .referral-banner::after {
      content: '';
      position: absolute;
      width: 320px; height: 320px;
      border-radius: 50%;
      background: rgba(99,102,241,0.08);
      right: -80px; top: -80px;
      pointer-events: none;
    }

    .referral-step {
      display: flex;
      align-items: flex-start;
      gap: 14px;
      padding: 14px 0;
      border-bottom: 1px solid var(--border);
    }

    .referral-step:last-child { border-bottom: none; }

    .step-num {
      width: 30px; height: 30px;
      border-radius: 50%;
      background: linear-gradient(135deg, var(--primary), var(--accent));
      display: flex; align-items: center; justify-content: center;
      font-size: 0.75rem;
      font-weight: 700;
      flex-shrink: 0;
    }

    /* ──────── PRODUCTS SECTION ──────── */
    .product-tag {
      font-size: 0.68rem;
      font-weight: 700;
      letter-spacing: 1.5px;
      text-transform: uppercase;
      padding: 3px 10px;
      border-radius: 6px;
      display: inline-block;
      margin-bottom: 12px;
    }

    /* ──────── CONTACT ──────── */
    .contact-card {
      background: var(--card-bg);
      border: 1px solid var(--border);
      border-radius: 20px;
      padding: 32px;
    }

    .form-control-dark {
      background: rgba(255,255,255,0.05);
      border: 1px solid var(--border);
      color: #fff;
      border-radius: 10px;
      padding: 10px 14px;
      font-size: 0.875rem;
      width: 100%;
      outline: none;
      transition: border-color 0.25s;
      font-family: 'Inter', sans-serif;
    }

    .form-control-dark::placeholder { color: rgba(255,255,255,0.3); }
    .form-control-dark:focus { border-color: var(--primary); background: rgba(99,102,241,0.06); }

    .btn-send {
      background: linear-gradient(135deg, var(--primary), var(--primary-dark));
      color: #fff;
      border: none;
      padding: 11px 26px;
      border-radius: 10px;
      font-weight: 600;
      font-size: 0.875rem;
      cursor: pointer;
      transition: all 0.25s;
      font-family: 'Inter', sans-serif;
    }

    .btn-send:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(99,102,241,0.4);
    }

    /* ──────── FOOTER ──────── */
    footer {
      background: #080810;
      border-top: 1px solid var(--border);
      padding: 28px 0;
      color: var(--text-muted);
      font-size: 0.85rem;
    }

    footer .brand-foot {
      font-weight: 800;
      background: linear-gradient(90deg, var(--primary), var(--accent));
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
    }

    footer a { color: var(--text-muted); text-decoration: none; transition: color 0.2s; }
    footer a:hover { color: #fff; }

    /* ──────── KEYFRAMES ──────── */
    @keyframes fadeInDown {
      from { opacity: 0; transform: translateY(-20px); }
      to { opacity: 1; transform: translateY(0); }
    }

    @keyframes fadeInUp {
      from { opacity: 0; transform: translateY(30px); }
      to { opacity: 1; transform: translateY(0); }
    }

    @keyframes floatY {
      0%,100% { transform: translateY(0); }
      50% { transform: translateY(-12px); }
    }

    @keyframes pulse {
      0%,100% { transform: scale(1); opacity: 1; }
      50% { transform: scale(1.6); opacity: 0.5; }
    }

    /* Scroll fade */
    .reveal {
      opacity: 0;
      transform: translateY(36px);
      transition: opacity 0.7s ease, transform 0.7s ease;
    }
    .reveal.show { opacity: 1; transform: translateY(0); }
    .reveal-delay-1 { transition-delay: 0.1s; }
    .reveal-delay-2 { transition-delay: 0.2s; }
    .reveal-delay-3 { transition-delay: 0.3s; }
  </style>
</head>
<body>

<!-- ── NAVBAR ── -->
<nav class="navbar-main">
  <div class="container d-flex align-items-center justify-content-between flex-wrap gap-2">
    <a href="#hero" class="brand">SalesForce<span style="-webkit-text-fill-color:#06b6d4">Pro</span></a>
    <button class="navbar-toggler-main" onclick="document.getElementById('navMenu').classList.toggle('open')">
      <i class="fas fa-bars"></i>
    </button>
    <div class="nav-collapse" id="navMenu">
      <ul class="nav-links">
        <li><a href="#about">About</a></li>
        <li><a href="#products">Products</a></li>
        <li><a href="#roles">Roles</a></li>
        <li><a href="#referral">Referral</a></li>
        <li><a href="#contact">Contact</a></li>
        <li><a href="portal_login.php" class="btn-portal">Login to Portal &nbsp;<i class="fas fa-sign-in-alt"></i></a></li>
      </ul>
    </div>
  </div>
</nav>

<!-- ── HERO ── -->
<section class="hero" id="hero">
  <div class="hero-bg"></div>
  <div class="hero-grid"></div>
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-6">
        <div class="hero-badge">
          <div class="dot"></div>
          Product Sales Management &amp; Employee Referral System
        </div>
        <h1 class="hero-title">
          Smarter Sales.<br>
          <span class="highlight">Stronger Teams.</span><br>
          Seamless Referrals.
        </h1>
        <p class="hero-sub">
          An enterprise-grade portal connecting <strong>Employees</strong>, <strong>Managers</strong>,
          <strong>HR</strong> and the <strong>CEO</strong> — streamlining product sales tracking and
          talent acquisition through intelligent employee referrals.
        </p>
        <div class="hero-actions">
          <a href="portal_login.php" class="btn-primary-hero">
            <i class="fas fa-rocket"></i> Access Portal
          </a>
          <a href="#about" class="btn-ghost-hero">
            <i class="fas fa-info-circle"></i> Learn More
          </a>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="hero-stats-card">
          <p style="font-size:0.78rem;color:var(--text-muted);font-weight:600;letter-spacing:2px;text-transform:uppercase;margin-bottom:18px;">
            📊 Live Company Snapshot
          </p>
          <div class="row g-3">
            <div class="col-6">
              <div class="stat-box">
                <div class="num"><?php echo $total_employees; ?></div>
                <div class="label"><i class="fas fa-user-tie me-1"></i>Employees</div>
              </div>
            </div>
            <div class="col-6">
              <div class="stat-box">
                <div class="num"><?php echo $total_managers; ?></div>
                <div class="label"><i class="fas fa-user-shield me-1"></i>Managers</div>
              </div>
            </div>
            <div class="col-6">
              <div class="stat-box">
                <div class="num"><?php echo $total_hr; ?></div>
                <div class="label"><i class="fas fa-users-cog me-1"></i>HR Members</div>
              </div>
            </div>
            <div class="col-6">
              <div class="stat-box">
                <div class="num"><?php echo $total_ceo; ?></div>
                <div class="label"><i class="fas fa-crown me-1"></i>Executives</div>
              </div>
            </div>
          </div>
          <div class="chip-bar">
            <span class="chip">Sales Tracking</span>
            <span class="chip">Employee Referral</span>
            <span class="chip">HR Pipeline</span>
            <span class="chip">CEO Analytics</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ── ABOUT ── -->
<section class="section-wrap" id="about">
  <div class="container">
    <div class="text-center reveal">
      <div class="sect-label">About</div>
      <h2 class="sect-title">Built for Modern Enterprises</h2>
      <p class="sect-desc">
        SalesForce Pro is a unified internal portal that brings together product sales management
        and employee referral workflows under one roof — transparent, scalable, and role-aware.
      </p>
    </div>
    <div class="row g-4">
      <div class="col-md-4 reveal">
        <div class="g-card h-100">
          <div class="icon-wrap" style="background:rgba(99,102,241,0.15);color:#818cf8;">
            <i class="fas fa-chart-line"></i>
          </div>
          <h5>Sales Intelligence</h5>
          <p>Track product performance, revenue pipeline, and team sales metrics in real-time with intuitive dashboards customised per role.</p>
        </div>
      </div>
      <div class="col-md-4 reveal reveal-delay-1">
        <div class="g-card h-100">
          <div class="icon-wrap" style="background:rgba(6,182,212,0.15);color:#22d3ee;">
            <i class="fas fa-people-arrows"></i>
          </div>
          <h5>Smart Referral Engine</h5>
          <p>Employees refer top talent through the portal. HR reviews, updates status, and managers track hiring pipeline — all automated.</p>
        </div>
      </div>
      <div class="col-md-4 reveal reveal-delay-2">
        <div class="g-card h-100">
          <div class="icon-wrap" style="background:rgba(16,185,129,0.15);color:#34d399;">
            <i class="fas fa-shield-alt"></i>
          </div>
          <h5>Role-Based Security</h5>
          <p>Every user sees only what they need. Dedicated dashboards for Employee, Manager, HR, and CEO ensure focus and data integrity.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ── PRODUCTS ── -->
<section class="section-wrap alt" id="products">
  <div class="container">
    <div class="text-center reveal">
      <div class="sect-label">Products &amp; Services</div>
      <h2 class="sect-title">What We Deliver</h2>
      <p class="sect-desc">Enterprise software products built to automate, scale, and simplify operations across every department.</p>
    </div>
    <div class="row g-4">
      <div class="col-md-4 reveal">
        <div class="g-card h-100">
          <span class="product-tag" style="background:rgba(99,102,241,0.15);color:#a5b4fc;">HR TECH</span>
          <h5>TalentFlow</h5>
          <p>Complete HR management platform — employee referrals, interview tracking, hiring workflow, and offer management in one place.</p>
        </div>
      </div>
      <div class="col-md-4 reveal reveal-delay-1">
        <div class="g-card h-100">
          <span class="product-tag" style="background:rgba(6,182,212,0.15);color:#67e8f9;">ANALYTICS</span>
          <h5>InsightBoard</h5>
          <p>Real-time sales dashboards for Managers and the CEO — monitor product usage, team performance, revenue and satisfaction metrics.</p>
        </div>
      </div>
      <div class="col-md-4 reveal reveal-delay-2">
        <div class="g-card h-100">
          <span class="product-tag" style="background:rgba(16,185,129,0.15);color:#6ee7b7;">OPERATIONS</span>
          <h5>OpsDesk</h5>
          <p>Workflow automation tool to coordinate tasks between Employees, Managers and HR — eliminating manual back-and-forth.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ── ROLES ── -->
<section class="section-wrap" id="roles">
  <div class="container">
    <div class="text-center reveal">
      <div class="sect-label">Portal Access</div>
      <h2 class="sect-title">Roles in the System</h2>
      <p class="sect-desc">Each role has a dedicated, tailored dashboard inside the portal. Login using your assigned credentials.</p>
    </div>
    <div class="row g-4 justify-content-center">
      <div class="col-md-3 col-sm-6 reveal">
        <a href="employee_login.php" class="role-card">
          <div class="role-icon" style="background:rgba(59,130,246,0.15);color:#60a5fa;">
            <i class="fas fa-user-tie"></i>
          </div>
          <h6>Employee</h6>
          <p>View your dashboard, submit referrals, and track your referral pipeline status.</p>
          <div style="margin-top:16px;font-size:0.78rem;color:var(--primary);font-weight:600;">
            Login &rarr;
          </div>
        </a>
      </div>
      <div class="col-md-3 col-sm-6 reveal reveal-delay-1">
        <a href="manager_login.php" class="role-card">
          <div class="role-icon" style="background:rgba(249,115,22,0.15);color:#fb923c;">
            <i class="fas fa-user-shield"></i>
          </div>
          <h6>Manager</h6>
          <p>Manage your team, view HR assigned tasks, track performance and sales targets.</p>
          <div style="margin-top:16px;font-size:0.78rem;color:#fb923c;font-weight:600;">
            Login &rarr;
          </div>
        </a>
      </div>
      <div class="col-md-3 col-sm-6 reveal reveal-delay-2">
        <a href="hr_login.php" class="role-card">
          <div class="role-icon" style="background:rgba(34,197,94,0.15);color:#4ade80;">
            <i class="fas fa-users-cog"></i>
          </div>
          <h6>HR</h6>
          <p>Manage referral pipelines, schedule interviews, assign tasks to managers.</p>
          <div style="margin-top:16px;font-size:0.78rem;color:#4ade80;font-weight:600;">
            Login &rarr;
          </div>
        </a>
      </div>
      <div class="col-md-3 col-sm-6 reveal reveal-delay-3">
        <a href="ceo_login.php" class="role-card">
          <div class="role-icon" style="background:rgba(168,85,247,0.15);color:#c084fc;">
            <i class="fas fa-crown"></i>
          </div>
          <h6>CEO</h6>
          <p>Full-company analytics — employees, sales performance, workflows, and referrals.</p>
          <div style="margin-top:16px;font-size:0.78rem;color:#c084fc;font-weight:600;">
            Login &rarr;
          </div>
        </a>
      </div>
    </div>
  </div>
</section>

<!-- ── REFERRAL ── -->
<section class="section-wrap alt" id="referral">
  <div class="container">
    <div class="text-center reveal">
      <div class="sect-label">Referral Program</div>
      <h2 class="sect-title">Employee Referral System</h2>
    </div>
    <div class="referral-banner reveal">
      <div class="row align-items-center g-5">
        <div class="col-md-6">
          <span style="font-size:0.72rem;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:#a5b4fc;">
            🌟 Refer. Track. Hire.
          </span>
          <h3 style="font-size:1.9rem;font-weight:800;margin:14px 0 12px;letter-spacing:-0.5px;">
            Bring the best talent <br>into our company
          </h3>
          <p style="color:var(--text-muted);font-size:0.9rem;line-height:1.75;margin-bottom:24px;">
            Employees can refer talented friends directly through their dashboard. HR reviews each
            referral, updates the pipeline, and the CEO monitors outcomes — all in real time.
          </p>
          <a href="employee_referral_status.php" class="btn-primary-hero" style="padding:12px 26px;font-size:0.88rem;">
            <i class="fas fa-search"></i> Check Referral Status
          </a>
        </div>
        <div class="col-md-6">
          <div class="referral-step">
            <div class="step-num">1</div>
            <div>
              <div style="font-weight:600;font-size:0.9rem;">Employee submits referral</div>
              <div style="color:var(--text-muted);font-size:0.82rem;">Fills referral form with candidate details from their portal</div>
            </div>
          </div>
          <div class="referral-step">
            <div class="step-num">2</div>
            <div>
              <div style="font-weight:600;font-size:0.9rem;">HR reviews &amp; updates status</div>
              <div style="color:var(--text-muted);font-size:0.82rem;">Submitted → Resume Selected → Interview Scheduled → Hired / Rejected</div>
            </div>
          </div>
          <div class="referral-step">
            <div class="step-num">3</div>
            <div>
              <div style="font-weight:600;font-size:0.9rem;">Manager monitors pipeline</div>
              <div style="color:var(--text-muted);font-size:0.82rem;">Tracks team workload and upcoming hires from their dashboard</div>
            </div>
          </div>
          <div class="referral-step">
            <div class="step-num">4</div>
            <div>
              <div style="font-weight:600;font-size:0.9rem;">CEO sees the full picture</div>
              <div style="color:var(--text-muted);font-size:0.82rem;">Full company portfolio analytics — referrals, sales, headcount</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ── CONTACT ── -->
<section class="section-wrap" id="contact">
  <div class="container">
    <div class="text-center reveal">
      <div class="sect-label">Contact</div>
      <h2 class="sect-title">Get in Touch</h2>
      <p class="sect-desc">Reach out for demo access, technical support, or partnership inquiries.</p>
    </div>
    <div class="row g-4 justify-content-center">
      <div class="col-md-5 reveal">
        <div class="contact-card h-100">
          <h5 style="font-weight:700;margin-bottom:20px;">Head Office</h5>
          <p style="color:var(--text-muted);font-size:0.875rem;line-height:2;">
            <i class="fas fa-building me-2" style="color:var(--primary);"></i>SalesForce Pro Pvt. Ltd.<br>
            <i class="fas fa-map-marker-alt me-2" style="color:var(--primary);"></i>#123, Tech Park Road, Chennai<br>
            <i class="fas fa-envelope me-2" style="color:var(--primary);"></i>contact@salesforcepro.com<br>
            <i class="fas fa-phone me-2" style="color:var(--primary);"></i>+91-98765-43210<br>
            <i class="fas fa-globe me-2" style="color:var(--primary);"></i>www.salesforcepro-demo.com
          </p>
        </div>
      </div>
      <div class="col-md-6 reveal reveal-delay-1">
        <div class="contact-card h-100">
          <h5 style="font-weight:700;margin-bottom:20px;">Quick Message</h5>

          <?php if ($msg_status === 'success'): ?>
            <div style="background:rgba(16,185,129,0.15);border:1px solid rgba(16,185,129,0.35);color:#6ee7b7;padding:12px 16px;border-radius:10px;font-size:0.86rem;margin-bottom:18px;">
              <i class="fas fa-check-circle me-2"></i>Your message has been sent successfully! We'll get back to you soon.
            </div>
          <?php elseif ($msg_status === 'error'): ?>
            <div style="background:rgba(239,68,68,0.15);border:1px solid rgba(239,68,68,0.35);color:#fca5a5;padding:12px 16px;border-radius:10px;font-size:0.86rem;margin-bottom:18px;">
              <i class="fas fa-exclamation-circle me-2"></i>Something went wrong. Please try again.
            </div>
          <?php elseif ($msg_status === 'empty'): ?>
            <div style="background:rgba(245,158,11,0.15);border:1px solid rgba(245,158,11,0.35);color:#fcd34d;padding:12px 16px;border-radius:10px;font-size:0.86rem;margin-bottom:18px;">
              <i class="fas fa-exclamation-triangle me-2"></i>Please fill in all fields before sending.
            </div>
          <?php endif; ?>

          <form method="POST" action="#contact">
            <div class="mb-3">
              <label style="font-size:0.8rem;color:var(--text-muted);margin-bottom:6px;display:block;">Your Name</label>
              <input type="text" name="contact_name" class="form-control-dark" placeholder="Enter your name"
                     value="<?php echo htmlspecialchars($_POST['contact_name'] ?? ''); ?>" required>
            </div>
            <div class="mb-3">
              <label style="font-size:0.8rem;color:var(--text-muted);margin-bottom:6px;display:block;">Email Address</label>
              <input type="email" name="contact_email" class="form-control-dark" placeholder="Enter your email"
                     value="<?php echo htmlspecialchars($_POST['contact_email'] ?? ''); ?>" required>
            </div>
            <div class="mb-3">
              <label style="font-size:0.8rem;color:var(--text-muted);margin-bottom:6px;display:block;">Message</label>
              <textarea name="contact_message" class="form-control-dark" rows="3" placeholder="How can we help you?" required><?php echo htmlspecialchars($_POST['contact_message'] ?? ''); ?></textarea>
            </div>
            <button type="submit" name="contact_submit" class="btn-send">
              <i class="fas fa-paper-plane me-2"></i>Send Message
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ── FOOTER ── -->
<footer>
  <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
    <div>
      <span class="brand-foot">SalesForce Pro</span>
      <span style="margin-left:10px;">&copy; <?php echo date('Y'); ?> All Rights Reserved.</span>
    </div>
    <div class="d-flex gap-4">
      <a href="#hero"><i class="fas fa-arrow-up me-1"></i>Back to top</a>
      <a href="portal_login.php"><i class="fas fa-sign-in-alt me-1"></i>Login to Portal</a>
    </div>
  </div>
</footer>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
  // Scroll reveal
  const revealEls = document.querySelectorAll('.reveal');
  function onScroll() {
    revealEls.forEach(el => {
      if (el.getBoundingClientRect().top < window.innerHeight - 80) {
        el.classList.add('show');
      }
    });
  }
  window.addEventListener('scroll', onScroll);
  window.addEventListener('load', onScroll);
</script>

</body>
</html>
