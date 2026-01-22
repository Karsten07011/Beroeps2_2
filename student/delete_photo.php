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

$photoId = intval($_POST['photo_id'] ?? 0);

if ($photoId > 0) {
    // Verify ownership
    $stmt = $db->prepare("
        SELECT sp.id, sp.user_id, sp_photo.file_path 
        FROM student_photos sp_photo 
        JOIN student_profiles sp ON sp_photo.student_profile_id = sp.id 
        WHERE sp_photo.id = ? AND sp.user_id = ?
    ");
    $stmt->execute([$photoId, $user['id']]);
    $photo = $stmt->fetch();
    
    if ($photo) {
        // Delete file
        $filePath = __DIR__ . '/../' . $photo['file_path'];
        if (file_exists($filePath)) {
            unlink($filePath);
        }
        
        // Delete from database
        $stmt = $db->prepare("DELETE FROM student_photos WHERE id = ?");
        $stmt->execute([$photoId]);
        
        flash('Foto verwijderd.', 'success');
    }
}

redirect('student/profile.php');

