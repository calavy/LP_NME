<?php
declare(strict_types=1);
require_once __DIR__ . '/lib.php';
requireAdmin();

if (isset($_GET['logout'])) {
    unset($_SESSION['is_admin']);
    redirect('admin_login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $appId = (int) ($_POST['application_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($action === 'verify_docs') {
        $status = $_POST['verify_status'] ?? 'APPROVED';
        $note = trim($_POST['verify_note'] ?? '');
        db()->prepare('UPDATE psb_documents SET verify_status = ?, verify_note = ?, verified_at = ?, updated_at = ? WHERE application_id = ?')
            ->execute([$status, $note, now(), now(), $appId]);
        updateStatus($appId, $status === 'APPROVED' ? 'DOCS_VERIFIED' : 'FORM_DRAFT', 'Verifikasi dokumen admin');
    } elseif ($action === 'confirm_payment') {
        $payStatus = $_POST['payment_status'] ?? 'CONFIRMED';
        db()->prepare('UPDATE psb_payments SET status = ?, confirmed_at = ?, updated_at = ? WHERE application_id = ?')
            ->execute([$payStatus, now(), now(), $appId]);
        updateStatus($appId, $payStatus === 'CONFIRMED' ? 'PAYMENT_CONFIRMED' : 'PAYMENT_PENDING', 'Konfirmasi pembayaran admin');
    } elseif ($action === 'save_test') {
        $schedule = trim($_POST['test_schedule'] ?? '');
        $result = trim($_POST['test_result'] ?? '');
        db()->prepare('UPDATE psb_applications SET test_schedule = ?, test_result = ?, updated_at = ? WHERE id = ?')
            ->execute([$schedule, $result, now(), $appId]);
        updateStatus($appId, 'TEST_RESULT_FILLED', 'Hasil tes diinput admin');
    } elseif ($action === 'decision') {
        $decision = $_POST['decision'] ?? 'REJECTED';
        updateStatus($appId, $decision, 'Keputusan admin');
        if ($decision === 'ACCEPTED') {
            runAcceptedAutomation($appId);
        }
    }
    redirect('admin.php');
}

$statusFilter = trim((string) ($_GET['status'] ?? ''));
$q = trim((string) ($_GET['q'] ?? ''));

$sql = 'SELECT a.*, w.whatsapp_no FROM psb_applications a JOIN wali_accounts w ON w.id = a.wali_id WHERE 1=1';
$params = [];
if ($statusFilter !== '') {
    $sql .= ' AND a.status = ?';
    $params[] = $statusFilter;
}
if ($q !== '') {
    $sql .= ' AND (a.registration_no LIKE ? OR a.student_name LIKE ? OR w.whatsapp_no LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
$sql .= ' ORDER BY a.id DESC';
$stmtApps = db()->prepare($sql);
$stmtApps->execute($params);
$apps = $stmtApps->fetchAll();
$statuses = appStatuses();

$summaryRows = db()->query('SELECT status, COUNT(*) AS total FROM psb_applications GROUP BY status')->fetchAll();
$summaryMap = [];
foreach ($summaryRows as $row) {
    $summaryMap[$row['status']] = (int) $row['total'];
}
$summaryLabels = [];
$summaryData = [];
foreach ($statuses as $status) {
    $summaryLabels[] = $status;
    $summaryData[] = $summaryMap[$status] ?? 0;
}
$totalApplications = (int) db()->query('SELECT COUNT(*) FROM psb_applications')->fetchColumn();
$totalAccepted = (int) ($summaryMap['ACCEPTED'] ?? 0);
$totalRejected = (int) ($summaryMap['REJECTED'] ?? 0);
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Admin Dashboard PSB</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/style.css" rel="stylesheet">
</head>
<body>
  <div class="container-fluid app-shell">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="h4 app-title mb-0">Dashboard Admin PSB</h2>
    <a class="btn btn-outline-secondary btn-sm" href="admin.php?logout=1">Logout Admin</a>
  </div>
  <div class="row g-3 mb-3">
    <div class="col-md-4">
      <div class="card app-card p-3">
        <small class="text-muted">Total Pendaftar</small>
        <div class="h4 mb-0"><?= $totalApplications ?></div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card app-card p-3">
        <small class="text-muted">Diterima</small>
        <div class="h4 mb-0 text-success"><?= $totalAccepted ?></div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card app-card p-3">
        <small class="text-muted">Ditolak</small>
        <div class="h4 mb-0 text-danger"><?= $totalRejected ?></div>
      </div>
    </div>
  </div>
  <div class="card app-card p-3 mb-3">
    <h3 class="h6">Grafik Status Pendaftar</h3>
    <canvas id="statusChart" height="90"></canvas>
  </div>
  <div class="card app-card p-3">
  <form method="get" class="row g-2 mb-3">
    <div class="col-md-3">
      <select name="status" class="form-select form-select-sm">
        <option value="">Semua Status</option>
        <?php foreach ($statuses as $status): ?>
          <option value="<?= h($status) ?>" <?= $statusFilter === $status ? 'selected' : '' ?>><?= h($status) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-4">
      <input name="q" class="form-control form-control-sm" placeholder="Cari no daftar / nama / WA" value="<?= h($q) ?>">
    </div>
    <div class="col-md-2">
      <button class="btn btn-primary btn-sm w-100" type="submit">Filter</button>
    </div>
    <div class="col-md-2">
      <a class="btn btn-outline-secondary btn-sm w-100" href="admin.php">Reset</a>
    </div>
    <div class="col-md-1">
      <a class="btn btn-success btn-sm w-100" href="admin_export.php?status=<?= urlencode($statusFilter) ?>&q=<?= urlencode($q) ?>">Export</a>
    </div>
  </form>
  <div class="table-responsive">
  <table class="table table-bordered table-sm align-middle">
    <tr>
      <th>No Daftar</th>
      <th>WA</th>
      <th>Nama Santri</th>
      <th>Status</th>
      <th>Aksi Cepat</th>
    </tr>
    <?php foreach ($apps as $app): ?>
    <tr>
      <td><?= h($app['registration_no']) ?></td>
      <td><?= h($app['whatsapp_no']) ?></td>
      <td><?= h($app['student_name']) ?></td>
      <td><?= h($app['status']) ?></td>
      <td>
        <form method="post" style="margin-bottom:6px;">
          <input type="hidden" name="application_id" value="<?= (int) $app['id'] ?>">
          <input type="hidden" name="action" value="verify_docs">
          <select name="verify_status"><option>APPROVED</option><option>REJECTED</option></select>
          <input name="verify_note" placeholder="Catatan verifikasi">
          <button type="submit">Verifikasi Berkas</button>
        </form>
        <form method="post" style="margin-bottom:6px;">
          <input type="hidden" name="application_id" value="<?= (int) $app['id'] ?>">
          <input type="hidden" name="action" value="confirm_payment">
          <select name="payment_status"><option>CONFIRMED</option><option>REJECTED</option></select>
          <button type="submit">Konfirmasi Bayar</button>
        </form>
        <form method="post" style="margin-bottom:6px;">
          <input type="hidden" name="application_id" value="<?= (int) $app['id'] ?>">
          <input type="hidden" name="action" value="save_test">
          <input name="test_schedule" placeholder="Jadwal tes">
          <input name="test_result" placeholder="Hasil tes">
          <button type="submit">Simpan Tes</button>
        </form>
        <form method="post">
          <input type="hidden" name="application_id" value="<?= (int) $app['id'] ?>">
          <input type="hidden" name="action" value="decision">
          <select name="decision"><option>ACCEPTED</option><option>REJECTED</option></select>
          <button type="submit">Putuskan</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
  </div>
  </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
  <script>
    const labels = <?= json_encode($summaryLabels, JSON_UNESCAPED_UNICODE) ?>;
    const data = <?= json_encode($summaryData, JSON_UNESCAPED_UNICODE) ?>;
    const ctx = document.getElementById('statusChart');
    if (ctx) {
      new Chart(ctx, {
        type: 'bar',
        data: {
          labels: labels,
          datasets: [{
            label: 'Jumlah Pendaftar',
            data: data,
            backgroundColor: '#4f46e5'
          }]
        },
        options: {
          responsive: true,
          plugins: { legend: { display: false } },
          scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
      });
    }
  </script>
</body>
</html>
