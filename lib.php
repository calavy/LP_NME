<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    if (DB_DRIVER === 'mysql') {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS);
    } else {
        $pdo = new PDO('sqlite:' . DB_PATH);
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    return $pdo;
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_flash'][$key] = $message;
        return null;
    }
    $msg = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);
    return $msg;
}

function waliId(): ?int
{
    return isset($_SESSION['wali_id']) ? (int) $_SESSION['wali_id'] : null;
}

function requireWali(): int
{
    $id = waliId();
    if (!$id) {
        redirect('index.php');
    }
    return $id;
}

function isAdmin(): bool
{
    return (bool) ($_SESSION['is_admin'] ?? false);
}

function requireAdmin(): void
{
    if (!isAdmin()) {
        redirect('admin_login.php');
    }
}

function appStatuses(): array
{
    return [
        'FORM_DRAFT',
        'FORM_SUBMITTED',
        'DOCS_UPLOADED',
        'DOCS_VERIFIED',
        'PAYMENT_PENDING',
        'PAYMENT_CONFIRMED',
        'TEST_SCHEDULED',
        'TEST_RESULT_FILLED',
        'ACCEPTED',
        'REJECTED',
    ];
}

function addStatusHistory(int $applicationId, ?string $oldStatus, string $newStatus, string $reason = ''): void
{
    $stmt = db()->prepare('INSERT INTO psb_status_history (application_id, old_status, new_status, reason, created_at) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$applicationId, $oldStatus, $newStatus, $reason, now()]);
}

function updateStatus(int $applicationId, string $newStatus, string $reason = ''): void
{
    $stmt = db()->prepare('SELECT status FROM psb_applications WHERE id = ?');
    $stmt->execute([$applicationId]);
    $row = $stmt->fetch();
    if (!$row) {
        return;
    }
    $oldStatus = $row['status'];
    $up = db()->prepare('UPDATE psb_applications SET status = ?, updated_at = ? WHERE id = ?');
    $up->execute([$newStatus, now(), $applicationId]);
    addStatusHistory($applicationId, $oldStatus, $newStatus, $reason);
}

function generateNis(int $entryYear): string
{
    $yy = substr((string) $entryYear, -2);
    $stmt = db()->prepare('SELECT nis FROM santri_active WHERE entry_year = ? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$entryYear]);
    $last = $stmt->fetch();
    $next = 1;
    if ($last && preg_match('/^\d{2}-(\d{4})$/', $last['nis'], $m)) {
        $next = (int) $m[1] + 1;
    }
    return sprintf('%s-%04d', $yy, $next);
}

function runAcceptedAutomation(int $applicationId): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT * FROM psb_applications WHERE id = ?');
        $stmt->execute([$applicationId]);
        $app = $stmt->fetch();
        if (!$app) {
            throw new RuntimeException('Application tidak ditemukan.');
        }

        $checkSantri = $pdo->prepare('SELECT id FROM santri_active WHERE source_psb_id = ?');
        $checkSantri->execute([$applicationId]);
        $santri = $checkSantri->fetch();
        if (!$santri) {
            $nis = generateNis((int) $app['entry_year']);
            $ins = $pdo->prepare('INSERT INTO santri_active (nis, full_name, entry_year, source_psb_id, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)');
            $ins->execute([$nis, $app['student_name'], (int) $app['entry_year'], $app['id'], now(), now()]);
            $santriId = (int) $pdo->lastInsertId();
        } else {
            $santriId = (int) $santri['id'];
        }

        $stmtWali = $pdo->prepare('SELECT wali_id FROM psb_applications WHERE id = ?');
        $stmtWali->execute([$applicationId]);
        $waliId = (int) $stmtWali->fetchColumn();

        $invCheck = $pdo->prepare("SELECT id FROM billing_invoices WHERE santri_id = ? AND bill_type = 'AWAL_TAHUN'");
        $invCheck->execute([$santriId]);
        if (!$invCheck->fetch()) {
            $invoiceNo = 'INV-AT-' . date('Ymd') . '-' . str_pad((string) $santriId, 4, '0', STR_PAD_LEFT);
            $amount = 3500000;
            $inv = $pdo->prepare('INSERT INTO billing_invoices (wali_id, santri_id, invoice_no, bill_type, total_amount, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $inv->execute([$waliId, $santriId, $invoiceNo, 'AWAL_TAHUN', $amount, 'UNPAID', now(), now()]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function progressPercent(array $app): int
{
    $score = 0;
    $total = 8;

    if (!empty($app['student_name'])) {
        $score++;
    }
    if (!empty($app['parent_father_name']) || !empty($app['parent_mother_name'])) {
        $score++;
    }
    if (!empty($app['education_last_school'])) {
        $score++;
    }
    if (!empty($app['motivation'])) {
        $score++;
    }

    $docStmt = db()->prepare('SELECT COUNT(*) FROM psb_documents WHERE application_id = ?');
    $docStmt->execute([(int) $app['id']]);
    if ((int) $docStmt->fetchColumn() > 0) {
        $score++;
    }

    $payStmt = db()->prepare('SELECT COUNT(*) FROM psb_payments WHERE application_id = ?');
    $payStmt->execute([(int) $app['id']]);
    if ((int) $payStmt->fetchColumn() > 0) {
        $score++;
    }

    if (($app['status'] ?? '') === 'ACCEPTED' || ($app['status'] ?? '') === 'REJECTED') {
        $score++;
    }

    $discStmt = db()->prepare('SELECT COUNT(*) FROM disc_responses WHERE application_id = ?');
    $discStmt->execute([(int) $app['id']]);
    if ((int) $discStmt->fetchColumn() > 0) {
        $score++;
    }

    return (int) floor(($score / $total) * 100);
}
