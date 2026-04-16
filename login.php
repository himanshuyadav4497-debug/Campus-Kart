<?php
require_once 'config.php';
if (auth()) { header('Location: index.php'); exit; }

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    $stmt = db()->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($pass, $user['password'])) {
        $_SESSION['user'] = [
            'id'    => $user['id'],
            'name'  => $user['name'],
            'email' => $user['email'],
            'role'  => $user['role'],
        ];
        session_regenerate_id(true);
        $redir = $_SESSION['redirect_after_login'] ?? 'index.php';
        unset($_SESSION['redirect_after_login']);
        header("Location: $redir"); exit;
    } else {
        $error = 'Invalid email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Login — Campus Kart</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    .password-wrap { position: relative; }
    .password-wrap input { padding-right: 46px; }
    .toggle-pass {
      position: absolute; right: 14px; top: 50%;
      transform: translateY(-50%);
      background: none; border: none; cursor: pointer;
      color: var(--text3); padding: 0; display: flex;
      align-items: center; transition: color .2s;
    }
    .toggle-pass:hover { color: var(--text); }
  </style>
</head>
<body>
<div class="auth-wrap">
  <div class="auth-box">
    <div class="nav-logo" style="margin-bottom:28px;justify-content:center;font-size:1.5rem">
      &#128717; <span style="color:var(--accent)">Campus</span>Kart
    </div>
    <div class="auth-title">Welcome back</div>
    <p class="auth-sub">Log in to buy, sell, and connect</p>

    <?php if ($error): ?>
      <div class="alert alert-error">&#10060; <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">

      <div class="form-group">
        <label>Email <span>*</span></label>
        <input class="form-control" type="email" name="email"
               value="<?php echo htmlspecialchars($email); ?>"
               placeholder="you@college.edu" required autofocus>
      </div>

      <div class="form-group">
        <label>Password <span>*</span></label>
        <div class="password-wrap">
          <input class="form-control" type="password" name="password"
                 id="passwordInput" placeholder="Your password" required>
          <button type="button" class="toggle-pass" id="toggleBtn" onclick="togglePassword()">
            <!-- Eye icon (show) -->
            <svg id="eyeIcon" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
              <circle cx="12" cy="12" r="3"/>
            </svg>
            <!-- Eye-off icon (hide) -->
            <svg id="eyeOffIcon" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="display:none">
              <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
              <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
              <line x1="1" y1="1" x2="23" y2="23"/>
            </svg>
          </button>
        </div>
      </div>

      <button class="btn btn-primary btn-block" type="submit">Log In</button>
    </form>

    <div class="auth-footer">Don't have an account? <a href="register.php">Register</a></div>
  </div>
</div>

<script>
function togglePassword() {
  var input   = document.getElementById('passwordInput');
  var eyeOn   = document.getElementById('eyeIcon');
  var eyeOff  = document.getElementById('eyeOffIcon');

  if (input.type === 'password') {
    input.type     = 'text';
    eyeOn.style.display  = 'none';
    eyeOff.style.display = 'block';
  } else {
    input.type     = 'password';
    eyeOn.style.display  = 'block';
    eyeOff.style.display = 'none';
  }
}
</script>
</body>
</html>
