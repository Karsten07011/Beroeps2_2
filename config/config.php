<?php
// Application configuration
session_start();

// Base URL - adjust if needed
define('BASE_URL', 'http://localhost/Beroeps2_2/');

// File upload paths
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('UPLOAD_PHOTOS', UPLOAD_DIR . 'photos/');
define('UPLOAD_VIDEOS', UPLOAD_DIR . 'videos/');

// Create upload directories if they don't exist
if (!file_exists(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}
if (!file_exists(UPLOAD_PHOTOS)) {
    mkdir(UPLOAD_PHOTOS, 0755, true);
}
if (!file_exists(UPLOAD_VIDEOS)) {
    mkdir(UPLOAD_VIDEOS, 0755, true);
}

// Max file sizes (in bytes)
define('MAX_PHOTO_SIZE', 5 * 1024 * 1024); // 5MB
define('MAX_VIDEO_SIZE', 50 * 1024 * 1024); // 50MB

// Allowed file types
define('ALLOWED_PHOTO_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
define('ALLOWED_VIDEO_TYPES', ['video/mp4', 'video/webm', 'video/ogg']);

// Include database
require_once __DIR__ . '/database.php';
?>

