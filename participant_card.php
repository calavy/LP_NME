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

$docStmt = db()->prepare('SELECT file_path FROM psb_documents WHERE application_id = ? AND doc_type IN ("PHOTO", "FOTO") ORDER BY id DESC LIMIT 1');
$docStmt->execute([$id]);
$photoPath = $docStmt->fetchColumn();
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Kartu Peserta PSB</title>
  <style>
    body { font-family: Arial, sans-serif; background: #f2f2f2; margin: 0; padding: 30px; }
    .card {
      width: 700px;
      margin: auto;
      background: white;
      border: 2px solid #222;
      border-radius: 10px;
      padding: 20px;
    }
    .row { display: flex; justify-content: space-between; }
    .photo { width: 120px; height: 150px; border: 1px solid #444; object-fit: cover; }
    .meta p { margin: 6px 0; }
    .print { margin: 20px auto; display: block; padding: 10px 16px; }
    @media print {
      .print { display: none; }
      body { background: white; padding: 0; }
      .card { border: 1px solid #000; width: 100%; }
    }
  </style>
</head>
<body>
  <div class="card">
    <h2 style="margin-top:0;">Kartu Peserta PSB</h2>
    <div class="row">
      <div class="meta">
        <p><strong>No Peserta:</strong> <?= h($app['registration_no']) ?></p>
        <p><strong>Nama:</strong> <?= h($app['student_name']) ?></p>
        <p><strong>Jenis Kelamin:</strong> <?= h($app['student_gender']) ?></p>
        <p><strong>Tanggal Lahir:</strong> <?= h($app['student_birth_date']) ?></p>
        <p><strong>Jadwal Tes:</strong> <?= h($app['test_schedule'] ?: '-') ?></p>
        <p><strong>Status:</strong> <?= h($app['status']) ?></p>
      </div>
      <div>
        <?php if ($photoPath && is_file(__DIR__ . '/' . $photoPath)): ?>
          <img class="photo" src="<?= h($photoPath) ?>" alt="Foto">
        <?php else: ?>
          <div class="photo"></div>
        <?php endif; ?>
      </div>
    </div>
    <p style="margin-top:20px; font-size:12px;">Dicetak: <?= h(date('d-m-Y H:i')) ?></p>
  </div>
  <button class="print" onclick="window.print()">Cetak / Simpan PDF</button>
</body>
</html>
