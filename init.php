<?php

declare(strict_types=1);
require_once __DIR__ . '/lib.php';

$sql = [
    'CREATE TABLE IF NOT EXISTS wali_accounts (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        whatsapp_no TEXT NOT NULL UNIQUE,
        name TEXT NULL,
        created_at TEXT NOT NULL,
        updated_at TEXT NOT NULL
    )',
    'CREATE TABLE IF NOT EXISTS psb_applications (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        wali_id INTEGER NOT NULL,
        registration_no TEXT NOT NULL UNIQUE,
        entry_year INTEGER NOT NULL,
        status TEXT NOT NULL,
        current_step INTEGER NOT NULL DEFAULT 1,
        student_name TEXT NULL,
        student_gender TEXT NULL,
        student_birth_place TEXT NULL,
        student_birth_date TEXT NULL,
        parent_father_name TEXT NULL,
        parent_mother_name TEXT NULL,
        wali_name TEXT NULL,
        kafil_name TEXT NULL,
        education_last_school TEXT NULL,
        health_notes TEXT NULL,
        motivation TEXT NULL,
        test_schedule TEXT NULL,
        test_result TEXT NULL,
        submitted_at TEXT NULL,
        created_at TEXT NOT NULL,
        updated_at TEXT NOT NULL
    )',
    'CREATE TABLE IF NOT EXISTS psb_documents (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        application_id INTEGER NOT NULL,
        doc_type TEXT NOT NULL,
        file_name TEXT NOT NULL,
        file_path TEXT NOT NULL,
        verify_status TEXT NOT NULL DEFAULT "PENDING",
        verify_note TEXT NULL,
        verified_at TEXT NULL,
        created_at TEXT NOT NULL,
        updated_at TEXT NOT NULL
    )',
    'CREATE TABLE IF NOT EXISTS psb_payments (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        application_id INTEGER NOT NULL,
        amount REAL NOT NULL,
        transfer_date TEXT NULL,
        proof_file_path TEXT NOT NULL,
        status TEXT NOT NULL DEFAULT "PENDING",
        note TEXT NULL,
        confirmed_at TEXT NULL,
        created_at TEXT NOT NULL,
        updated_at TEXT NOT NULL
    )',
    'CREATE TABLE IF NOT EXISTS psb_status_history (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        application_id INTEGER NOT NULL,
        old_status TEXT NULL,
        new_status TEXT NOT NULL,
        reason TEXT NULL,
        created_at TEXT NOT NULL
    )',
    'CREATE TABLE IF NOT EXISTS santri_active (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        nis TEXT NOT NULL UNIQUE,
        full_name TEXT NOT NULL,
        entry_year INTEGER NOT NULL,
        source_psb_id INTEGER NOT NULL UNIQUE,
        created_at TEXT NOT NULL,
        updated_at TEXT NOT NULL
    )',
    'CREATE TABLE IF NOT EXISTS billing_invoices (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        wali_id INTEGER NOT NULL,
        santri_id INTEGER NOT NULL,
        invoice_no TEXT NOT NULL UNIQUE,
        bill_type TEXT NOT NULL,
        total_amount REAL NOT NULL,
        status TEXT NOT NULL,
        created_at TEXT NOT NULL,
        updated_at TEXT NOT NULL
    )',
    'CREATE TABLE IF NOT EXISTS disc_responses (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        application_id INTEGER NOT NULL UNIQUE,
        answers_json TEXT NOT NULL,
        submitted_at TEXT NOT NULL,
        created_at TEXT NOT NULL,
        updated_at TEXT NOT NULL
    )',
];

foreach ($sql as $query) {
    db()->exec($query);
}

echo '<h2>Inisialisasi database berhasil.</h2>';
echo '<p><a href="index.php">Lanjut ke aplikasi PSB</a></p>';
