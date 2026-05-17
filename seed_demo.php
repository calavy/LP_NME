<?php
declare(strict_types=1);
require_once __DIR__ . '/lib.php';

$pdo = db();

$check = $pdo->query('SELECT COUNT(*) FROM wali_accounts')->fetchColumn();
if ((int) $check > 0) {
    echo "Data sudah ada. Seed dibatalkan.";
    exit;
}

$pdo->beginTransaction();
try {
    $pdo->prepare('INSERT INTO wali_accounts (whatsapp_no, name, created_at, updated_at) VALUES (?, ?, ?, ?)')
        ->execute(['6281234567890', 'Wali Demo', now(), now()]);
    $waliId = (int) $pdo->lastInsertId();

    $regNo = 'PSB-' . date('Y') . '-0001';
    $pdo->prepare('INSERT INTO psb_applications (wali_id, registration_no, entry_year, status, current_step, student_name, student_gender, student_birth_place, student_birth_date, parent_father_name, parent_mother_name, education_last_school, motivation, submitted_at, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([
            $waliId,
            $regNo,
            (int) date('Y'),
            'FORM_SUBMITTED',
            5,
            'Santri Demo',
            'L',
            'Jakarta',
            '2012-01-01',
            'Ayah Demo',
            'Ibu Demo',
            'SD Demo',
            'Ingin mondok dan belajar agama',
            now(),
            now(),
            now(),
        ]);
    $appId = (int) $pdo->lastInsertId();
    addStatusHistory($appId, null, 'FORM_SUBMITTED', 'Seed demo');

    $pdo->prepare('INSERT INTO psb_payments (application_id, amount, transfer_date, proof_file_path, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)')
        ->execute([$appId, 300000, date('Y-m-d'), 'uploads/demo-proof.jpg', 'PENDING', now(), now()]);

    $pdo->prepare('INSERT INTO psb_documents (application_id, doc_type, file_name, file_path, verify_status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)')
        ->execute([$appId, 'KK', 'demo-kk.jpg', 'uploads/demo-kk.jpg', 'PENDING', now(), now()]);

    $pdo->commit();
    echo "Seed demo berhasil. Login wali: 6281234567890";
} catch (Throwable $e) {
    $pdo->rollBack();
    echo "Seed gagal: " . $e->getMessage();
}
