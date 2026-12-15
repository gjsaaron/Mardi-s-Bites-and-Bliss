<?php
/**
 * Admin: GET/POST /api/catalog/package_photos.php
 * Lists, uploads, or removes photos inside assets/images/packages/<slug>/ (no DB changes).
 */

require_once dirname(__DIR__, 2) . '/shared/config/config.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/response.php';
require_once dirname(__DIR__, 2) . '/shared/helpers/auth_guard.php';
require_once dirname(__DIR__, 2) . '/modules/packages/images.php';

requireAdminAuth();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function listPackageFolderPhotos(string $slug): array
{
    $dir = ROOT_PATH . '/assets/images/packages/' . $slug;
    if ($slug === '' || !is_dir($dir)) {
        return [];
    }
    $files = glob($dir . '/*.{jpg,jpeg,png,webp,JPG,JPEG,PNG,WEBP}', GLOB_BRACE) ?: [];
    natcasesort($files);

    $out = [];
    foreach ($files as $file) {
        $fname = basename($file);
        $base = strtolower(pathinfo($fname, PATHINFO_FILENAME));
        $out[] = [
            'filename' => $fname,
            'url'      => ASSETS_URL . '/images/packages/' . $slug . '/' . rawurlencode($fname) . '?t=' . (@filemtime($file) ?: 1),
            'is_hero'  => $base === 'hero',
        ];
    }
    usort($out, static fn(array $a, array $b): int => ($b['is_hero'] <=> $a['is_hero']));
    return $out;
}

try {
    if ($method === 'GET') {
        $name = trim((string) ($_GET['name'] ?? ''));
        $slug = get_package_slug($name);
        if ($slug === '') {
            jsonSuccess(['slug' => '', 'photos' => []], 'No package name provided.');
        }
        jsonSuccess(['slug' => $slug, 'photos' => listPackageFolderPhotos($slug)], 'Package photos loaded.');
    }

    if ($method !== 'POST') {
        jsonError('Method not allowed.', 405);
    }

    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($contentType, 'application/json') !== false) {
        $body = json_decode((string) file_get_contents('php://input'), true) ?: [];
        $action = (string) ($body['action'] ?? '');
        $name = trim((string) ($body['name'] ?? ''));
        $slug = get_package_slug($name);
        if ($slug === '') {
            jsonError('Package name is required.', 422);
        }

        if ($action === 'delete') {
            $filename = basename((string) ($body['filename'] ?? ''));
            if ($filename === '' || $filename === '.' || $filename === '..') {
                jsonError('Valid filename is required.', 422);
            }
            $target = ROOT_PATH . '/assets/images/packages/' . $slug . '/' . $filename;
            if (is_file($target)) {
                @unlink($target);
            }
            jsonSuccess(['slug' => $slug, 'photos' => listPackageFolderPhotos($slug)], 'Photo removed.');
        }

        jsonError('Unsupported action.', 422);
    }

    // Multipart upload
    $name = trim((string) ($_POST['name'] ?? ''));
    $role = ((string) ($_POST['role'] ?? 'gallery')) === 'hero' ? 'hero' : 'gallery';
    $slug = get_package_slug($name);
    if ($slug === '') {
        jsonError('Please enter a package name first.', 422);
    }

    if (!isset($_FILES['photo']) || !isset($_FILES['photo']['tmp_name']) || (int) ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        jsonError('Please choose a valid image file to upload.', 422);
    }

    $file = $_FILES['photo'];
    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > 5 * 1024 * 1024) {
        jsonError('Image must be under 5 MB.', 422);
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? finfo_file($finfo, (string) $file['tmp_name']) : '';
    if ($finfo) {
        finfo_close($finfo);
    }
    $extMap = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($extMap[$mime])) {
        jsonError('Only JPG, PNG, or WEBP images are allowed.', 422);
    }

    $dir = ROOT_PATH . '/assets/images/packages/' . $slug;
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        jsonError('Unable to create package photo folder.', 500);
    }

    if ($role === 'hero') {
        foreach (glob($dir . '/hero.*') ?: [] as $oldHero) {
            if (is_file($oldHero)) {
                @unlink($oldHero);
            }
        }
        $destName = 'hero.' . $extMap[$mime];
    } else {
        $destName = 'photo_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $extMap[$mime];
    }

    $destPath = $dir . '/' . $destName;
    if (!move_uploaded_file((string) $file['tmp_name'], $destPath)) {
        jsonError('Failed to save uploaded image.', 500);
    }

    jsonSuccess(['slug' => $slug, 'photos' => listPackageFolderPhotos($slug)], 'Photo uploaded.');
} catch (Throwable $e) {
    jsonError($e->getMessage(), 500);
}
