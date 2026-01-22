<?php
require_once 'config/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$pageTitle = 'Home';
$db = getDB();

// Get approved student profiles
$stmt = $db->query("
    SELECT sp.*, u.username 
    FROM student_profiles sp 
    JOIN users u ON sp.user_id = u.id 
    WHERE sp.status = 'approved' 
    ORDER BY sp.created_at DESC
");
$students = $stmt->fetchAll();

// Get first photo for each student
foreach ($students as &$student) {
    $photoStmt = $db->prepare("SELECT filename, file_path FROM student_photos WHERE student_profile_id = ? LIMIT 1");
    $photoStmt->execute([$student['id']]);
    $student['photo'] = $photoStmt->fetch();
}

include 'includes/header.php';
?>

<h1>Fotografie Studenten</h1>
<p>Steun onze fotografie studenten bij hun expositie. Bekijk hun werk en doneer!</p>

<?php if (empty($students)): ?>
    <div class="card">
        <p>Er zijn nog geen goedgekeurde student profielen beschikbaar.</p>
    </div>
<?php else: ?>
    <div class="grid">
        <?php foreach ($students as $student): ?>
            <div class="student-card">
                <?php if ($student['photo']): ?>
                    <img src="<?php echo BASE_URL . htmlspecialchars($student['photo']['file_path']); ?>" alt="<?php echo htmlspecialchars($student['name']); ?>">
                <?php else: ?>
                    <div style="height: 200px; background-color: #ecf0f1; display: flex; align-items: center; justify-content: center; color: #95a5a6;">
                        Geen foto
                    </div>
                <?php endif; ?>
                <div class="student-card-content">
                    <h3><?php echo htmlspecialchars($student['name']); ?></h3>
                    <p><?php echo htmlspecialchars(substr($student['description'], 0, 100)); ?><?php echo strlen($student['description']) > 100 ? '...' : ''; ?></p>
                    <a href="<?php echo BASE_URL; ?>student/view.php?id=<?php echo $student['id']; ?>" class="btn">Bekijk Profiel</a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>

