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

$title = sanitize($_POST['title'] ?? '');
$description = sanitize($_POST['description'] ?? '');
$amount = floatval($_POST['amount'] ?? 0);

if (empty($title) || $amount <= 0) {
    flash('Vul alle verplichte velden correct in.', 'error');
    redirect('student/profile.php');
}

$stmt = $db->prepare("INSERT INTO rewards (student_profile_id, title, description, amount) VALUES (?, ?, ?, ?)");
if ($stmt->execute([$profile['id'], $title, $description, $amount])) {
    flash('Reward toegevoegd!', 'success');
} else {
    flash('Fout bij toevoegen van reward.', 'error');
}

redirect('student/profile.php');

