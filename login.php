<?php
require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    redirect('dashboard.php');
}

$error = '';
$name  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $name = trim($_POST['username'] ?? '');
    $pass = $_POST['password'] ?? '';

    $st = db()->prepare('SELECT UID, UName, UserPassword, UserRole FROM Users WHERE UName = ?');
    $st->execute([$name]);
    $u = $st->fetch();

    $ok = false;
    if ($u) {
        $stored = $u['UserPassword'];
        if (password_get_info($stored)['algo']) {
            $ok = password_verify($pass, $stored);
        } elseif (hash_equals((string)$stored, $pass)) {
            // Existing plain-text password from the SQL file: accept once, then store it hashed.
            $ok = true;
            $up = db()->prepare('UPDATE Users SET UserPassword = ? WHERE UID = ?');
            $up->execute([password_hash($pass, PASSWORD_DEFAULT), $u['UID']]);
        }
    }

    if ($ok) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int)$u['UID'], 'name' => $u['UName'], 'role' => $u['UserRole']];
        redirect('dashboard.php');
    }
    $error = 'Incorrect username or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sign in · MediiLink</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-body">
  <div class="login-card">
    <div class="login-intro">
      <h1>MediiLink</h1>
      <p>One patient record across every hospital. Look up a patient, see their full history, and add the new visit.</p>
    </div>
    <form method="post" class="login-form">
      <h2>Sign in</h2>
      <?php if ($error): ?><div class="flash error"><?= e($error) ?></div><?php endif; ?>
      <?= csrf_field() ?>
      <div class="field">
        <label for="username">Username</label>
        <input id="username" name="username" value="<?= e($name) ?>" required autofocus autocomplete="username">
      </div>
      <div class="field">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" required autocomplete="current-password">
      </div>
      <button class="btn primary block">Sign in</button>
    </form>
  </div>
</body>
</html>
