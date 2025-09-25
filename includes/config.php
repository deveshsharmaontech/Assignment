<?php
// Configuration values for database and application

declare(strict_types=1);

// Database credentials
const DB_HOST = '127.0.0.1';
const DB_NAME = 'ecommerce_mt';
const DB_USER = 'root';
const DB_PASS = 'helloadmin';
const DB_CHARSET = 'utf8mb4';

// Application settings
const APP_ENV = 'development';
const APP_BASE_URL = '/project';
const APP_TIMEZONE = 'UTC';

// Security settings
const SESSION_NAME = 'mt_admin_session';
const CSRF_TOKEN_KEY = 'csrf_token';
const PASSWORD_ALGO = PASSWORD_DEFAULT; // Use PASSWORD_ARGON2ID if available

date_default_timezone_set(APP_TIMEZONE);

// Error reporting based on environment
if (APP_ENV === 'development') {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT & ~E_NOTICE & ~E_WARNING);
}

// File upload settings
const UPLOAD_DIR = __DIR__ . '/../uploads/';
const UPLOAD_URL = APP_BASE_URL . '/uploads/';
const MAX_UPLOAD_SIZE_BYTES = 2 * 1024 * 1024; // 2MB
const ALLOWED_IMAGE_MIME_TYPES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

// Pagination defaults
const DEFAULT_PAGE_SIZE = 10;

// CORS for API (adjust as needed)
const CORS_ALLOWED_ORIGINS = ['*'];

?>

