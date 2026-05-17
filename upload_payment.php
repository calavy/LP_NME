<?php
declare(strict_types=1);
require_once __DIR__ . '/lib.php';

$waliId = requireWali();
$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM psb_applications WHERE id = ? AND wali_id = ?');
$stmt->execute([$id, $waliId]);
$app = $stmt->fetch();
if (!$app) {
    redirect('dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['proof'])) {
    if ($_FILES['proof']['error'] === UPLOAD_ERR_OK) {
        $filename = time() . '_pay_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $_FILES['proof']['name']);
        $dest = UPLOAD_DIR . '/' . $filename;
        move_uploaded_file($_FILES['proof']['tmp_name'], $dest);
        $amount = (float) ($_POST['amount'] ?? 0);
        $transferDate = $_POST['transfer_date'] ?? null;

        $ins = db()->prepare('INSERT INTO psb_payments (application_id, amount, transfer_date, proof_file_path, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $ins->execute([$id, $amount, $transferDate, 'uploads/' . $filename, 'PENDING', now(), now()]);
        updateStatus($id, 'PAYMENT_PENDING', 'Bukti transfer diupload');
        flash('ok', 'Bukti pembayaran berhasil diunggah.');
        redirect('upload_payment.php?id=' . $id);
    }
}

$pay = db()->prepare('SELECT * FROM psb_payments WHERE application_id = ? ORDER BY id DESC');
$pay->execute([$id]);
$payments = $pay->fetchAll();
$ok = flash('ok');
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Pembayaran Pendaftaran</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/style.css" rel="stylesheet">
</head>
<body>
<div class="container app-shell">
<p><a href="dashboard.php">← Kembali Dashboard</a></p>
<div class="card app-card p-4">
<h2 class="h4 app-title">Pembayaran Pendaftaran</h2>
<?php if ($ok): ?><div class="alert alert-success py-2"><?= h($ok) ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data">
  <label class="form-label">Nominal</label><input class="form-control mb-3" type="number" name="amount" required>
  <label class="form-label">Tanggal Transfer</label><input class="form-control mb-3" type="date" name="transfer_date">
  <label class="form-label">Bukti Transfer</label><input class="form-control mb-3" type="file" name="proof" required>
  <button class="btn btn-primary" type="submit">Upload Bukti</button>
</form>
<h3 class="h6 mt-4">Riwayat</h3>
<ul>
  <?php foreach ($payments as $p): ?>
    <li><?= h((string) $p['amount']) ?> - <?= h($p['status']) ?></li>
  <?php endforeach; ?>
</ul>
</div>
</div>
</body>
</html>
