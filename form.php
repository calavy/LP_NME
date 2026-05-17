<?php
declare(strict_types=1);
require_once __DIR__ . '/lib.php';

$waliId = requireWali();
$id = (int) ($_GET['id'] ?? 0);
$step = max(1, min(5, (int) ($_GET['step'] ?? 1)));

$stmt = db()->prepare('SELECT * FROM psb_applications WHERE id = ? AND wali_id = ?');
$stmt->execute([$id, $waliId]);
$app = $stmt->fetch();
if (!$app) {
    redirect('dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fields = [];
    if ($step === 1) {
        $fields = [
            'student_name' => trim($_POST['student_name'] ?? ''),
            'student_gender' => trim($_POST['student_gender'] ?? ''),
            'student_birth_place' => trim($_POST['student_birth_place'] ?? ''),
            'student_birth_date' => trim($_POST['student_birth_date'] ?? ''),
        ];
    } elseif ($step === 2) {
        $fields = [
            'parent_father_name' => trim($_POST['parent_father_name'] ?? ''),
            'parent_mother_name' => trim($_POST['parent_mother_name'] ?? ''),
            'wali_name' => trim($_POST['wali_name'] ?? ''),
            'kafil_name' => trim($_POST['kafil_name'] ?? ''),
        ];
    } elseif ($step === 3) {
        $fields = [
            'education_last_school' => trim($_POST['education_last_school'] ?? ''),
            'health_notes' => trim($_POST['health_notes'] ?? ''),
        ];
    } elseif ($step === 4) {
        $fields = [
            'motivation' => trim($_POST['motivation'] ?? ''),
        ];
    } elseif ($step === 5 && isset($_FILES['doc_file'])) {
        $docType = trim($_POST['doc_type'] ?? 'LAINNYA');
        if ($_FILES['doc_file']['error'] === UPLOAD_ERR_OK) {
            $tmp = $_FILES['doc_file']['tmp_name'];
            $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $_FILES['doc_file']['name']);
            $dest = UPLOAD_DIR . '/' . $filename;
            move_uploaded_file($tmp, $dest);
            $ins = db()->prepare('INSERT INTO psb_documents (application_id, doc_type, file_name, file_path, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)');
            $ins->execute([$id, $docType, $filename, 'uploads/' . $filename, now(), now()]);
            updateStatus($id, 'DOCS_UPLOADED', 'Dokumen diupload wali');
        }
    }

    if ($fields) {
        $sets = [];
        $vals = [];
        foreach ($fields as $key => $val) {
            $sets[] = $key . ' = ?';
            $vals[] = $val;
        }
        $nextStep = min(5, $step + 1);
        $sets[] = 'current_step = ?';
        $vals[] = $nextStep;
        $sets[] = 'updated_at = ?';
        $vals[] = now();
        $vals[] = $id;
        $sql = 'UPDATE psb_applications SET ' . implode(', ', $sets) . ' WHERE id = ?';
        db()->prepare($sql)->execute($vals);
    } elseif ($step === 5) {
        db()->prepare('UPDATE psb_applications SET status = ?, submitted_at = ?, updated_at = ? WHERE id = ?')
            ->execute(['FORM_SUBMITTED', now(), now(), $id]);
        addStatusHistory($id, $app['status'], 'FORM_SUBMITTED', 'Form final dikirim');
    }

    if ($step < 5) {
        redirect('form.php?id=' . $id . '&step=' . ($step + 1));
    }
    redirect('form.php?id=' . $id . '&step=5');
}

$docs = db()->prepare('SELECT * FROM psb_documents WHERE application_id = ? ORDER BY id DESC');
$docs->execute([$id]);
$documents = $docs->fetchAll();
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Form PSB</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/style.css" rel="stylesheet">
</head>
<body>
<div class="container app-shell">
<p><a href="dashboard.php">← Kembali Dashboard</a></p>
<div class="card app-card p-4">
<h2 class="h4 app-title">Form PSB - Step <?= $step ?>/5</h2>
<div class="progress mb-3"><div class="progress-bar" style="width: <?= (int) (($step / 5) * 100) ?>%"></div></div>

<?php if ($step === 1): ?>
<form method="post">
  <label class="form-label">Nama Calon Santri</label><input class="form-control mb-3" name="student_name" value="<?= h($app['student_name']) ?>" required>
  <label class="form-label">Jenis Kelamin</label><select class="form-select mb-3" name="student_gender"><option>L</option><option>P</option></select>
  <label class="form-label">Tempat Lahir</label><input class="form-control mb-3" name="student_birth_place" value="<?= h($app['student_birth_place']) ?>">
  <label class="form-label">Tanggal Lahir</label><input class="form-control mb-3" type="date" name="student_birth_date" value="<?= h($app['student_birth_date']) ?>">
  <button class="btn btn-primary" type="submit">Simpan & Lanjut Step 2</button>
</form>
<?php elseif ($step === 2): ?>
<form method="post">
  <label class="form-label">Nama Ayah</label><input class="form-control mb-3" name="parent_father_name" value="<?= h($app['parent_father_name']) ?>">
  <label class="form-label">Nama Ibu</label><input class="form-control mb-3" name="parent_mother_name" value="<?= h($app['parent_mother_name']) ?>">
  <label class="form-label">Nama Wali</label><input class="form-control mb-3" name="wali_name" value="<?= h($app['wali_name']) ?>">
  <label class="form-label">Nama Kafil</label><input class="form-control mb-3" name="kafil_name" value="<?= h($app['kafil_name']) ?>">
  <button class="btn btn-primary" type="submit">Simpan & Lanjut Step 3</button>
</form>
<?php elseif ($step === 3): ?>
<form method="post">
  <label class="form-label">Asal Sekolah</label><input class="form-control mb-3" name="education_last_school" value="<?= h($app['education_last_school']) ?>">
  <label class="form-label">Catatan Kesehatan</label><textarea class="form-control mb-3" name="health_notes"><?= h($app['health_notes']) ?></textarea>
  <button class="btn btn-primary" type="submit">Simpan & Lanjut Step 4</button>
</form>
<?php elseif ($step === 4): ?>
<form method="post">
  <label class="form-label">Alasan & Motivasi</label><textarea class="form-control mb-3" name="motivation" required><?= h($app['motivation']) ?></textarea>
  <button class="btn btn-primary" type="submit">Simpan & Lanjut Step 5</button>
</form>
<?php else: ?>
<form method="post" enctype="multipart/form-data">
  <label class="form-label">Tipe Dokumen</label>
  <select class="form-select mb-3" name="doc_type">
    <option>KK</option>
    <option>AKTA</option>
    <option>IJAZAH</option>
  </select>
  <label class="form-label">Upload File</label>
  <input class="form-control mb-3" type="file" name="doc_file" required>
  <button class="btn btn-outline-primary" type="submit">Upload Dokumen</button>
</form>
<h3>Dokumen Terunggah</h3>
<ul>
  <?php foreach ($documents as $doc): ?>
    <li><?= h($doc['doc_type']) ?> - <?= h($doc['file_name']) ?> (<?= h($doc['verify_status']) ?>)</li>
  <?php endforeach; ?>
</ul>
<form method="post">
  <button class="btn btn-success" type="submit">Kirim Form Final</button>
</form>
<?php endif; ?>
</div>
</div>
</body>
</html>
