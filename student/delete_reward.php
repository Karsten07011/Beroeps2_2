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

$rewardId = intval($_POST['reward_id'] ?? 0);

if ($rewardId > 0) {
    // Verify ownership
    $stmt = $db->prepare("
        SELECT r.id 
        FROM rewards r 
        JOIN student_profiles sp ON r.student_profile_id = sp.id 
        WHERE r.id = ? AND sp.user_id = ?
    ");
    $stmt->execute([$rewardId, $user['id']]);
    $reward = $stmt->fetch();
    
    if ($reward) {
        $stmt = $db->prepare("DELETE FROM rewards WHERE id = ?");
        $stmt->execute([$rewardId]);
        flash('Reward verwijderd.', 'success');
    }
}

redirect('student/profile.php');

