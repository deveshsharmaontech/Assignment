<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void {
    header('Location: ' . $path);
    exit;
}

function current_url_path(): string {
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $qpos = strpos($uri, '?');
    return $qpos === false ? $uri : substr($uri, 0, $qpos);
}

function is_post(): bool { return strtoupper($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }
function is_get(): bool { return strtoupper($_SERVER['REQUEST_METHOD'] ?? '') === 'GET'; }

/**
 * Simple pagination helper returning [offset, limit, page, perPage]
 */
function paginate(int $total, int $page, int $perPage = DEFAULT_PAGE_SIZE): array {
    $page = max(1, $page);
    $perPage = max(1, $perPage);
    $pages = max(1, (int)ceil($total / $perPage));
    if ($page > $pages) { $page = $pages; }
    $offset = ($page - 1) * $perPage;
    return [$offset, $perPage, $page, $pages];
}

/** Random filename generator preserving extension */
function random_filename(string $originalName): string {
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    return bin2hex(random_bytes(16)) . ($ext ? ('.' . $ext) : '');
}

/** Validate uploaded image file; returns [bool isValid, string error] */
function validate_uploaded_image(array $file): array {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return [false, 'Upload failed'];
    }
    if (($file['size'] ?? 0) > MAX_UPLOAD_SIZE_BYTES) {
        return [false, 'File too large'];
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!in_array($mime, ALLOWED_IMAGE_MIME_TYPES, true)) {
        return [false, 'Invalid image type'];
    }
    return [true, ''];
}

?>

