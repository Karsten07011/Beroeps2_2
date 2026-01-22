<?php
require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireRole('admin');
$pageTitle = 'Bekijk Profiel';

$db = getDB();

$profileId = intval($_GET['id'] ?? 0);

if ($profileId <= 0) {
    redirect('admin/dashboard.php');
}

// Get profile
$stmt = $db->prepare("
    SELECT sp.*, u.username, u.email 
    FROM student_profiles sp 
    JOIN users u ON sp.user_id = u.id 
    WHERE sp.id = ?
");
$stmt->execute([$profileId]);
$profile = $stmt->fetch();

if (!$profile) {
    flash('Profiel niet gevonden.', 'error');
    redirect('admin/dashboard.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'approve') {
        $stmt = $db->prepare("UPDATE student_profiles SET status = 'approved', rejection_reason = NULL WHERE id = ?");
        $stmt->execute([$profileId]);
        flash('Profiel goedgekeurd!', 'success');
        redirect('admin/view_profile.php?id=' . $profileId);
    } elseif ($action === 'reject') {
        $rejectionReason = sanitize($_POST['rejection_reason'] ?? '');
        if (empty($rejectionReason)) {
            $error = 'Geef een reden op voor afwijzing.';
        } else {
            $stmt = $db->prepare("UPDATE student_profiles SET status = 'rejected', rejection_reason = ? WHERE id = ?");
            $stmt->execute([$rejectionReason, $profileId]);
            flash('Profiel afgewezen.', 'success');
            redirect('admin/view_profile.php?id=' . $profileId);
        }
    }
}

// Get photos
$stmt = $db->prepare("SELECT * FROM student_photos WHERE student_profile_id = ? ORDER BY uploaded_at DESC");
$stmt->execute([$profileId]);
$photos = $stmt->fetchAll();

// Get rewards
$stmt = $db->prepare("SELECT * FROM rewards WHERE student_profile_id = ? ORDER BY amount ASC");
$stmt->execute([$profileId]);
$rewards = $stmt->fetchAll();

include '../includes/header.php';
?>

<h1>Profiel: <?php echo htmlspecialchars($profile['name']); ?></h1>

<div class="card">
    <h2>Informatie</h2>
    <p><strong>Student:</strong> <?php echo htmlspecialchars($profile['username']); ?></p>
    <p><strong>E-mail:</strong> <?php echo htmlspecialchars($profile['email']); ?></p>
    <p><strong>Status:</strong> 
        <span class="badge badge-<?php echo $profile['status']; ?>">
            <?php echo ucfirst($profile['status']); ?>
        </span>
    </p>
    
    <?php if ($profile['description']): ?>
        <h3 style="margin-top: 1rem;">Beschrijving</h3>
        <p><?php echo nl2br(htmlspecialchars($profile['description'])); ?></p>
    <?php endif; ?>
    
    <?php if ($profile['video_filename']): ?>
        <h3 style="margin-top: 1rem;">Video</h3>
        <video controls style="max-width: 100%;">
            <source src="<?php echo BASE_URL . htmlspecialchars($profile['video_url']); ?>" type="video/mp4">
        </video>
    <?php endif; ?>
    
    <?php if (!empty($photos)): ?>
        <h3 style="margin-top: 1rem;">Foto's</h3>
        <div class="photo-gallery">
            <?php foreach ($photos as $photo): ?>
                <div class="photo-item">
                    <img src="<?php echo BASE_URL . htmlspecialchars($photo['file_path']); ?>" alt="Foto">
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($rewards)): ?>
        <h3 style="margin-top: 1rem;">Tegenprestaties</h3>
        <table>
            <thead>
                <tr>
                    <th>Titel</th>
                    <th>Beschrijving</th>
                    <th>Bedrag</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rewards as $reward): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($reward['title']); ?></td>
                        <td><?php echo htmlspecialchars($reward['description']); ?></td>
                        <td><?php echo formatCurrency($reward['amount']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php if ($profile['status'] === 'pending'): ?>
    <div class="card">
        <h2>Goedkeuren/Afwijzen</h2>
        
        <?php if ($error): ?>
            <div class="flash flash-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <form method="POST" action="" style="margin-bottom: 1rem;">
            <input type="hidden" name="action" value="approve">
            <button type="submit" class="btn btn-success">Profiel Goedkeuren</button>
        </form>
        
        <form method="POST" action="">
            <input type="hidden" name="action" value="reject">
            <div class="form-group">
                <label for="rejection_reason">Reden voor afwijzing *</label>
                <textarea id="rejection_reason" name="rejection_reason" required></textarea>
            </div>
            <button type="submit" class="btn btn-danger">Profiel Afwijzen</button>
        </form>
    </div>
<?php endif; ?>

<div style="margin-top: 2rem;">
    <a href="<?php echo BASE_URL; ?>admin/dashboard.php" class="btn btn-secondary">Terug naar Dashboard</a>
</div>

<?php include '../includes/footer.php'; ?>

