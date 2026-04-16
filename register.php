<?php
require_once 'config.php';
if (auth()) { header('Location: index.php'); exit; }

$errors = [];
$vals   = ['name'=>'','email'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $name  = trim($_POST['name']  ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password']   ?? '';
    $pass2 = $_POST['password2']  ?? '';
    $phone = trim($_POST['phone'] ?? '');
    $vals  = ['name'=>$name,'email'=>$email,'phone'=>$phone];

    if ($name  === '') $errors[] = 'Name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if (strlen($pass) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($pass !== $pass2)  $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        $exists = db()->prepare("SELECT id FROM users WHERE email = ?");
        $exists->execute([$email]);
        if ($exists->fetch()) {
            $errors[] = 'That email is already registered.';
        } else {
            $hash = password_hash($pass, PASSWORD_BCRYPT);
            $ins  = db()->prepare("INSERT INTO users (name,email,password,phone) VALUES (?,?,?,?)");
            $ins->execute([$name, $email, $hash, $phone ?: null]);
            $uid = db()->lastInsertId();
            $_SESSION['user'] = ['id'=>$uid,'name'=>$name,'email'=>$email,'role'=>'student'];
            flash('Welcome to Campus Kart, '.$name.'!');
            header('Location: index.php'); exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Register — Campus Kart</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="auth-wrap">
  <div class="auth-box">
    <div class="nav-logo" style="margin-bottom:28px;justify-content:center;font-size:1.5rem">
      🛍️ <span style="color:var(--accent)">Campus</span>Kart
    </div>
    <div class="auth-title">Create account</div>
    <p class="auth-sub">Join your campus kart</p>

    <?php foreach ($errors as $e): ?>
      <div class="alert alert-error">❌ <?= htmlspecialchars($e) ?></div>
    <?php endforeach; ?>

    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

      <div class="form-group">
        <label>Full Name <span>*</span></label>
        <input class="form-control" type="text" name="name"
               value="<?= htmlspecialchars($vals['name']) ?>" placeholder="Your full name" required>
      </div>
      <div class="form-group">
        <label>College Email <span>*</span></label>
        <input class="form-control" type="email" name="email"
               value="<?= htmlspecialchars($vals['email']) ?>" placeholder="you@college.edu" required>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Password <span>*</span></label>
          <input class="form-control" type="password" name="password" placeholder="Min 6 characters" required>
        </div>
        <div class="form-group">
          <label>Confirm Password <span>*</span></label>
          <input class="form-control" type="password" name="password2" placeholder="Repeat password" required>
        </div>
      </div>
      <div class="form-group">
        <label>Phone / WhatsApp</label>
        <input class="form-control" type="text" name="phone"
               value="<?= htmlspecialchars($vals['phone'] ?? '') ?>" placeholder="+91 99999 00000 (optional)">
        <div class="form-hint">Buyers can use this to contact you directly.</div>
      </div>

      <button class="btn btn-primary btn-block" type="submit">Create Account</button>
    </form>

    <div class="auth-footer">Already have an account? <a href="login.php">Log in</a></div>
  </div>
</div>
</body>
</html>
