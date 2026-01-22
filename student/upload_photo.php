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

if (!isset($_FILES['photo']) || $_FILES['photo']['error'][0] === UPLOAD_ERR_NO_FILE) {
    flash('Geen foto\'s geselecteerd.', 'error');
    redirect('student/profile.php');
}

$uploaded = 0;
$errors = [];

foreach ($_FILES['photo']['tmp_name'] as $key => $tmpName) {
    if ($_FILES['photo']['error'][$key] !== UPLOAD_ERR_OK) {
        continue;
    }
    
    $file = [
        'tmp_name' => $tmpName,
        'name' => $_FILES['photo']['name'][$key],
        'size' => $_FILES['photo']['size'][$key],
        'type' => $_FILES['photo']['type'][$key]
    ];
    
    // Validate file type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mimeType, ALLOWED_PHOTO_TYPES)) {
        $errors[] = $file['name'] . ': Ongeldig bestandstype.';
        continue;
    }
    
    // Validate file size
    if ($file['size'] > MAX_PHOTO_SIZE) {
        $errors[] = $file['name'] . ': Bestand is te groot.';
        continue;
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('photo_') . '.' . $extension;
    $filepath = UPLOAD_PHOTOS . $filename;
    $relativePath = 'uploads/photos/' . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        $stmt = $db->prepare("INSERT INTO student_photos (student_profile_id, filename, original_filename, file_path) VALUES (?, ?, ?, ?)");
        $stmt->execute([$profile['id'], $filename, $file['name'], $relativePath]);
        $uploaded++;
    } else {
        $errors[] = $file['name'] . ': Fout bij opslaan.';
    }
}

if ($uploaded > 0) {
    flash($uploaded . ' foto(s) succesvol geüpload!', 'success');
}

if (!empty($errors)) {
    flash('Fouten: ' . implode(' ', $errors), 'error');
}

redirect('student/profile.php');

