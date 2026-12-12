<?php
function uploadImage($file, $subdir, $prefix) {
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['path' => null, 'error' => null];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['path' => null, 'error' => "Image upload failed. Please try again."];
    }
    if ($file['size'] > 3 * 1024 * 1024) {
        return ['path' => null, 'error' => "Image must be 3MB or smaller."];
    }
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($allowed[$mime])) {
        return ['path' => null, 'error' => "Only JPG, PNG, GIF or WEBP images are allowed."];
    }
    $dir = __DIR__ . '/../uploads/' . $subdir . '/';
    if (!is_dir($dir)) { mkdir($dir, 0777, true); }
    $name = $prefix . '_' . uniqid() . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . $name)) {
        return ['path' => null, 'error' => "Could not save the image."];
    }
    return ['path' => 'uploads/' . $subdir . '/' . $name, 'error' => null];
}
function deleteUploadedFile($path) {
    if ($path && strpos($path, 'uploads/') === 0 && strpos($path, '..') === false && strpos($path, 'sample') === false) {
        $full = __DIR__ . '/../' . $path;
        if (is_file($full)) { unlink($full); }
    }
}
