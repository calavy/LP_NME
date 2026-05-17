<?php
declare(strict_types=1);
require_once __DIR__ . '/lib.php';

$waliId = requireWali();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_application'])) {
    $year = (int) date('Y');
    $regNo = 'PSB-' . $year . '-' . str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
    $stmt = db()->prepare('INSERT INTO psb_applications (wali_id, registration_no, entry_year, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute([$waliId, $regNo, $year, 'FORM_DRAFT', now(), now()]);
    $appId = (int) db()->lastInsertId();
    addStatusHistory($appId, null, 'FORM_DRAFT', 'Draft dibuat');
    redirect('form.php?id=' . $appId . '&step=1');
}

$appsStmt = db()->prepare('SELECT * FROM psb_applications WHERE wali_id = ? ORDER BY id DESC');
$appsStmt->execute([$waliId]);
$apps = $appsStmt->fetchAll();
$error = flash('error');
$ok = flash('ok');
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Dashboard Wali</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/style.css" rel="stylesheet">
</head>
<body>
  <div class="container app-shell">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h2 class="app-title h4 mb-0">Dashboard Wali</h2>
      <a class="btn btn-outline-secondary btn-sm" href="index.php?logout=1">Logout</a>
    </div>
    <?php if ($error): ?><div class="alert alert-danger py-2"><?= h($error) ?></div><?php endif; ?>
    <?php if ($ok): ?><div class="alert alert-success py-2"><?= h($ok) ?></div><?php endif; ?>
    <form method="post" class="mb-3">
      <button class="btn btn-primary" name="new_application" value="1">+ Buat Pendaftaran Baru</button>
    </form>
    <div class="card app-card p-3">
    <h3 class="h5">Daftar Pendaftaran</h3>
    <div class="table-responsive">
    <table class="table table-hover align-middle">
    <tr>
      <th>No Pendaftaran</th>
      <th>Status</th>
      <th>Step</th>
      <th>Progress</th>
      <th>Aksi</th>
    </tr>
    <?php foreach ($apps as $app): ?>
    <?php $progress = progressPercent($app); ?>
    <tr>
      <td><?= h($app['registration_no']) ?></td>
      <td><span class="status-badge"><?= h($app['status']) ?></span></td>
      <td><?= (int) $app['current_step'] ?>/5</td>
      <td>
        <div class="progress"><div class="progress-bar" style="width: <?= $progress ?>%"></div></div>
        <small><?= $progress ?>%</small>
      </td>
      <td>
        <a href="form.php?id=<?= (int) $app['id'] ?>&step=<?= (int) $app['current_step'] ?>">Lanjut Form</a> |
        <a href="upload_payment.php?id=<?= (int) $app['id'] ?>">Pembayaran</a> |
        <a href="participant_card.php?id=<?= (int) $app['id'] ?>" target="_blank">Kartu Peserta</a>
        <?php if ($app['status'] === 'ACCEPTED'): ?>
          | <a href="disc.php?id=<?= (int) $app['id'] ?>">Kuesioner DISC</a>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
    </table>
    </div>
    </div>
  </div>
</body>
</html>
