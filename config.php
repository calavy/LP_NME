<?php

declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

const APP_NAME = 'PSB Online MVP';
const DB_DRIVER = 'mysql'; // sqlite | mysql
const DB_PATH = __DIR__ . '/storage/psb.sqlite';
const DB_HOST = '127.0.0.1';
const DB_PORT = '3306';
const DB_NAME = 'psb_online';
const DB_USER = 'root';
const DB_PASS = '';
const UPLOAD_DIR = __DIR__ . '/uploads';

const ADMIN_USERNAME = 'admin';
const ADMIN_PASSWORD = 'admin123';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!is_dir(__DIR__ . '/storage')) {
    mkdir(__DIR__ . '/storage', 0777, true);
}

if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0777, true);
}
