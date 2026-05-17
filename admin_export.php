<?php
declare(strict_types=1);
require_once __DIR__ . '/lib.php';
requireAdmin();

$statusFilter = trim((string) ($_GET['status'] ?? ''));
$q = trim((string) ($_GET['q'] ?? ''));

$sql = 'SELECT a.registration_no, w.whatsapp_no, a.student_name, a.status, a.current_step, a.entry_year, a.created_at
        FROM psb_applications a
        JOIN wali_accounts w ON w.id = a.wali_id
        WHERE 1=1';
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

$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$filename = 'psb_export_' . date('Ymd_His') . '.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'wb');
fwrite($out, "\xEF\xBB\xBF");
fputcsv($out, ['No Pendaftaran', 'No WhatsApp', 'Nama Santri', 'Status', 'Step', 'Tahun Masuk', 'Dibuat']);
foreach ($rows as $row) {
    fputcsv($out, [
        $row['registration_no'],
        $row['whatsapp_no'],
        $row['student_name'],
        $row['status'],
        $row['current_step'],
        $row['entry_year'],
        $row['created_at'],
    ]);
}
fclose($out);
exit;
