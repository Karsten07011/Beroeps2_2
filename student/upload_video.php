<?php
require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireRole('student');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('student/profile.php');
}

$user = getCurrentUser();
$db = getDB();

// Get student profile
$stmt = $db->prepare("SELECT id FROM student_profiles WHERE user_id = ?");
$stmt->execute([$user['id']]);
$profile = $stmt->fetch();

if (!$profile) {
    flash('Maak eerst je profiel aan.', 'error');
    redirect('student/profile.php');
}

if (!isset($_FILES['video']) || $_FILES['video']['error'] !== UPLOAD_ERR_OK) {
    flash('Er is een fout opgetreden bij het uploaden van de video.', 'error');
    redirect('student/profile.php');
}

$file = $_FILES['video'];

// Validate file type
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if (!in_array($mimeType, ALLOWED_VIDEO_TYPES)) {
    flash('Ongeldig bestandstype. Alleen MP4, WebM en OGG zijn toegestaan.', 'error');
    redirect('student/profile.php');
}

// Validate file size
if ($file['size'] > MAX_VIDEO_SIZE) {
    flash('Video is te groot. Maximum grootte is 50MB.', 'error');
    redirect('student/profile.php');
}

// Generate unique filename
$extension = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = uniqid('video_') . '.' . $extension;
$filepath = UPLOAD_VIDEOS . $filename;
$relativePath = 'uploads/videos/' . $filename;

if (move_uploaded_file($file['tmp_name'], $filepath)) {
    $stmt = $db->prepare("UPDATE student_profiles SET video_url = ?, video_filename = ? WHERE id = ?");
    $stmt->execute([$relativePath, $file['name'], $profile['id']]);
    
    flash('Video succesvol geüpload!', 'success');
} else {
    flash('Fout bij het opslaan van de video.', 'error');
}

redirect('student/profile.php');

