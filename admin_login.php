<?php
declare(strict_types=1);
require_once __DIR__ . '/lib.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = $_POST['username'] ?? '';
    $p = $_POST['password'] ?? '';
    if ($u === ADMIN_USERNAME && $p === ADMIN_PASSWORD) {
        $_SESSION['is_admin'] = true;
        redirect('admin.php');
    }
    flash('error', 'Login admin gagal.');
    redirect('admin_login.php');
}
$error = flash('error');
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin Login</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/style.css" rel="stylesheet">
</head>
<body>
<div class="container app-shell">
  <div class="row justify-content-center">
    <div class="col-md-5">
      <div class="card app-card p-4">
        <h2 class="h4 app-title">Admin PSB</h2>
        <?php if ($error): ?><div class="alert alert-danger py-2"><?= h($error) ?></div><?php endif; ?>
        <form method="post">
          <label class="form-label">Username</label><input class="form-control mb-3" name="username" required>
          <label class="form-label">Password</label><input class="form-control mb-3" type="password" name="password" required>
          <button class="btn btn-primary w-100" type="submit">Masuk</button>
        </form>
      </div>
    </div>
  </div>
</div>
</body>
</html>
