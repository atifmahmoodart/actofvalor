<?php
require_once __DIR__ . '/auth.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim($_POST['username'] ?? '');
    $pass = trim($_POST['password'] ?? '');

    if (authenticateAdmin($user, $pass)) {
        header('Location: dashboard.php');
        exit;
    } else {
        $error = 'Invalid credentials. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login | Act of Valor</title>
  <link rel="icon" type="image/png" href="/assets/images/logo.png">
  <link rel="stylesheet" href="/styles.css">
  <style>
    :root {
      --hacker-bg: #050910;
      --hacker-panel: rgba(12, 18, 32, 0.82);
      --hacker-border: rgba(0, 255, 170, 0.28);
      --hacker-glow: 0 0 25px rgba(0, 255, 170, 0.25);
      --hacker-text: #e8f5ff;
      --hacker-accent: #00ffaa;
      --hacker-muted: #7ea0b8;
    }

    body {
      margin: 0;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background: radial-gradient(circle at 20% 20%, rgba(0,255,170,0.08), transparent 32%),
                  radial-gradient(circle at 80% 10%, rgba(0,130,255,0.12), transparent 30%),
                  linear-gradient(135deg, #050910 0%, #0a1220 50%, #050910 100%);
      color: var(--hacker-text);
      font-family: 'Inter', system-ui, -apple-system, sans-serif;
      position: relative;
      overflow: hidden;
    }

    /* subtle grid overlay */
    body::before {
      content: '';
      position: absolute;
      inset: 0;
      background-image:
        linear-gradient(rgba(0, 255, 170, 0.05) 1px, transparent 1px),
        linear-gradient(90deg, rgba(0, 255, 170, 0.05) 1px, transparent 1px);
      background-size: 48px 48px;
      pointer-events: none;
      opacity: 0.4;
    }

    .login-shell {
      position: relative;
      width: 420px;
      max-width: 92vw;
      padding: 2px;
      border-radius: 20px;
      background: linear-gradient(135deg, rgba(0,255,170,0.35), rgba(0,153,255,0.25));
      box-shadow: var(--hacker-glow);
    }

    .login-card {
      position: relative;
      z-index: 1;
      background: var(--hacker-panel);
      border-radius: 18px;
      padding: 28px;
      border: 1px solid var(--hacker-border);
      box-shadow: 0 25px 60px rgba(0,0,0,0.35), inset 0 1px 0 rgba(255,255,255,0.04);
      backdrop-filter: blur(14px);
      -webkit-backdrop-filter: blur(14px);
    }

    .login-card h1 {
      margin: 0 0 6px;
      font-size: 22px;
      color: var(--hacker-text);
      letter-spacing: 0.5px;
    }

    .login-card p {
      margin: 0 0 18px;
      color: var(--hacker-muted);
      font-size: 14px;
    }

    .form-group {
      display: flex;
      flex-direction: column;
      gap: 6px;
      margin-bottom: 14px;
    }

    label {
      font-size: 12px;
      font-weight: 700;
      color: #00ffaa !important;
      text-transform: uppercase;
      letter-spacing: 0.6px;
    }

    input {
      padding: 12px 14px;
      border-radius: 10px;
      border: 1px solid rgba(0, 255, 170, 0.25);
      background: rgba(10, 18, 32, 0.9);
      color: var(--hacker-text);
      font-size: 15px;
      transition: all 0.2s ease;
      box-shadow: inset 0 1px 0 rgba(255,255,255,0.04);
    }

    input:focus {
      outline: none;
      border-color: var(--hacker-accent);
      box-shadow: 0 0 0 3px rgba(0,255,170,0.18), inset 0 1px 0 rgba(255,255,255,0.08);
      background: rgba(12, 24, 40, 0.95);
    }

    .btn {
      width: 100%;
      justify-content: center;
      background: linear-gradient(135deg, rgba(0,255,170,0.9), rgba(0,153,255,0.85));
      color: #031018;
      border: 1px solid rgba(255,255,255,0.2);
      box-shadow: 0 12px 28px rgba(0,255,170,0.25);
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    .btn:hover {
      transform: translateY(-1px);
      box-shadow: 0 16px 32px rgba(0,255,170,0.3);
    }

    .error {
      margin: 10px 0 0;
      color: #f87171;
      font-weight: 700;
      text-align: center;
    }

    .back-link {
      display: inline-block;
      margin-top: 14px;
      color: var(--hacker-accent);
      font-weight: 600;
      text-decoration: none;
    }

    .back-link:hover {
      text-decoration: underline;
    }
  </style>
</head>
<body>
  <div class="login-card">
    <h1>Admin Login</h1>
    <p>Enter your admin credentials.</p>
    <form method="POST">
      <div class="form-group">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" required>
      </div>
      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required>
      </div>
      <button class="btn btn-primary" type="submit">Login</button>
      <?php if ($error): ?>
        <div class="error"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>
    </form>
    <a class="back-link" href="/">← Back to site</a>
  </div>
</body>
</html>

