<?php


declare(strict_types=1);


const DB_HOST = '127.0.0.1';
const DB_NAME = 'ecommerce_mt';
const DB_USER = 'root';
const DB_PASS = 'helloadmin';
const DB_CHARSET = 'utf8mb4';


const APP_ENV = 'development';
const APP_BASE_URL = '';
const APP_TIMEZONE = 'UTC';


const SESSION_NAME = 'mt_admin_session';
const CSRF_TOKEN_KEY = 'csrf_token';
const PASSWORD_ALGO = PASSWORD_DEFAULT; 

date_default_timezone_set(APP_TIMEZONE);


if (APP_ENV === 'development') {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT & ~E_NOTICE & ~E_WARNING);
}


const UPLOAD_DIR = __DIR__ . '/../uploads/';
const UPLOAD_URL = APP_BASE_URL . '/uploads/';
const MAX_UPLOAD_SIZE_BYTES = 2 * 1024 * 1024; 
const ALLOWED_IMAGE_MIME_TYPES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];


const DEFAULT_PAGE_SIZE = 10;


const CORS_ALLOWED_ORIGINS = ['*'];

?>

