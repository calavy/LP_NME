<?php
declare(strict_types=1);
require_once __DIR__ . '/lib.php';

if (isset($_GET['logout'])) {
    session_destroy();
    redirect('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $wa = trim($_POST['whatsapp_no'] ?? '');
    $name = trim($_POST['name'] ?? '');
    if ($wa === '') {
        flash('error', 'Nomor WhatsApp wajib diisi.');
        redirect('index.php');
    }

    $stmt = db()->prepare('SELECT * FROM wali_accounts WHERE whatsapp_no = ?');
    $stmt->execute([$wa]);
    $wali = $stmt->fetch();

    if (!$wali) {
        $ins = db()->prepare('INSERT INTO wali_accounts (whatsapp_no, name, created_at, updated_at) VALUES (?, ?, ?, ?)');
        $ins->execute([$wa, $name ?: 'Wali', now(), now()]);
        $waliId = (int) db()->lastInsertId();
    } else {
        $waliId = (int) $wali['id'];
    }

    $_SESSION['wali_id'] = $waliId;
    redirect('dashboard.php');
}

$error = flash('error');
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title><?= h(APP_NAME) ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/style.css" rel="stylesheet">
</head>
<body>
  <div class="container app-shell">
    <div class="row justify-content-center">
      <div class="col-md-7">
        <div class="card app-card p-4">
          <h1 class="app-title h3">PSB Online</h1>
          <p class="text-muted mb-2">Portal pendaftaran santri baru.</p>
          <p class="mb-4"><a href="admin_login.php">Masuk sebagai Admin</a></p>
          <h3 class="h5">Login / Daftar Wali</h3>
          <?php if ($error): ?><div class="alert alert-danger py-2"><?= h($error) ?></div><?php endif; ?>
          <form method="post">
            <label class="form-label">Nomor WhatsApp</label>
            <input class="form-control mb-3" name="whatsapp_no" placeholder="62812xxxx" required>
            <label class="form-label">Nama Wali</label>
            <input class="form-control mb-3" name="name" placeholder="Nama wali">
            <button class="btn btn-primary w-100" type="submit">Lanjut</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
