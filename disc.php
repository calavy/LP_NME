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
if ($app['status'] !== 'ACCEPTED') {
    flash('error', 'Kuesioner DISC hanya untuk pendaftar yang diterima.');
    redirect('dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $answers = [
        'q1' => trim($_POST['q1'] ?? ''),
        'q2' => trim($_POST['q2'] ?? ''),
        'q3' => trim($_POST['q3'] ?? ''),
        'q4' => trim($_POST['q4'] ?? ''),
    ];
    $json = json_encode($answers, JSON_UNESCAPED_UNICODE);
    $existsStmt = db()->prepare('SELECT id FROM disc_responses WHERE application_id = ?');
    $existsStmt->execute([$id]);
    $exists = $existsStmt->fetch();
    if ($exists) {
        db()->prepare('UPDATE disc_responses SET answers_json = ?, submitted_at = ?, updated_at = ? WHERE application_id = ?')
            ->execute([$json, now(), now(), $id]);
    } else {
        db()->prepare('INSERT INTO disc_responses (application_id, answers_json, submitted_at, created_at, updated_at) VALUES (?, ?, ?, ?, ?)')
            ->execute([$id, $json, now(), now(), now()]);
    }
    flash('ok', 'Kuesioner DISC berhasil disimpan.');
    redirect('dashboard.php');
}

$respStmt = db()->prepare('SELECT * FROM disc_responses WHERE application_id = ?');
$respStmt->execute([$id]);
$resp = $respStmt->fetch();
$answers = ['q1' => '', 'q2' => '', 'q3' => '', 'q4' => ''];
if ($resp) {
    $decoded = json_decode((string) $resp['answers_json'], true);
    if (is_array($decoded)) {
        $answers = array_merge($answers, $decoded);
    }
}
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Kuesioner DISC</title></head>
<body style="font-family:Arial; margin:30px;">
<p><a href="dashboard.php">← Kembali Dashboard</a></p>
<h2>Kuesioner DISC (Sederhana)</h2>
<form method="post">
  <label>1. Saya senang mengambil keputusan cepat</label><br>
  <select name="q1"><option value="Ya" <?= $answers['q1'] === 'Ya' ? 'selected' : '' ?>>Ya</option><option value="Tidak" <?= $answers['q1'] === 'Tidak' ? 'selected' : '' ?>>Tidak</option></select><br><br>
  <label>2. Saya cenderung komunikatif dan mudah bergaul</label><br>
  <select name="q2"><option value="Ya" <?= $answers['q2'] === 'Ya' ? 'selected' : '' ?>>Ya</option><option value="Tidak" <?= $answers['q2'] === 'Tidak' ? 'selected' : '' ?>>Tidak</option></select><br><br>
  <label>3. Saya lebih nyaman dengan suasana stabil dan tenang</label><br>
  <select name="q3"><option value="Ya" <?= $answers['q3'] === 'Ya' ? 'selected' : '' ?>>Ya</option><option value="Tidak" <?= $answers['q3'] === 'Tidak' ? 'selected' : '' ?>>Tidak</option></select><br><br>
  <label>4. Saya teliti dan suka aturan yang jelas</label><br>
  <select name="q4"><option value="Ya" <?= $answers['q4'] === 'Ya' ? 'selected' : '' ?>>Ya</option><option value="Tidak" <?= $answers['q4'] === 'Tidak' ? 'selected' : '' ?>>Tidak</option></select><br><br>
  <button type="submit">Simpan Kuesioner</button>
</form>
</body>
</html>
