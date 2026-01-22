<?php
require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireRole('student');
$pageTitle = 'Mijn Profiel';

$db = getDB();
$user = getCurrentUser();

// Get student profile
$stmt = $db->prepare("SELECT * FROM student_profiles WHERE user_id = ?");
$stmt->execute([$user['id']]);
$profile = $stmt->fetch();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    
    if (empty($name)) {
        $error = 'Naam is verplicht.';
    } else {
        if ($profile) {
            // Update existing profile
            $stmt = $db->prepare("UPDATE student_profiles SET name = ?, description = ?, status = 'pending', rejection_reason = NULL WHERE user_id = ?");
            $stmt->execute([$name, $description, $user['id']]);
        } else {
            // Create new profile
            $stmt = $db->prepare("INSERT INTO student_profiles (user_id, name, description, status) VALUES (?, ?, ?, 'pending')");
            $stmt->execute([$user['id'], $name, $description]);
        }
        
        flash('Profiel opgeslagen! Wacht op goedkeuring van een docent.', 'success');
        redirect('student/profile.php');
    }
}

// Get photos
$photos = [];
if ($profile) {
    $stmt = $db->prepare("SELECT * FROM student_photos WHERE student_profile_id = ? ORDER BY uploaded_at DESC");
    $stmt->execute([$profile['id']]);
    $photos = $stmt->fetchAll();
}

// Get rewards
$rewards = [];
if ($profile) {
    $stmt = $db->prepare("SELECT * FROM rewards WHERE student_profile_id = ? ORDER BY amount ASC");
    $stmt->execute([$profile['id']]);
    $rewards = $stmt->fetchAll();
}

include '../includes/header.php';
?>

<h1>Mijn Profiel</h1>

<?php if ($profile && $profile['status'] === 'rejected' && $profile['rejection_reason']): ?>
    <div class="flash flash-error">
        <strong>Profiel afgewezen:</strong> <?php echo htmlspecialchars($profile['rejection_reason']); ?>
        <p>Pas je profiel aan en dien het opnieuw in.</p>
    </div>
<?php endif; ?>

<?php if ($profile && $profile['status'] === 'pending'): ?>
    <div class="flash flash-info">
        Je profiel wacht op goedkeuring van een docent.
    </div>
<?php endif; ?>

<?php if ($profile && $profile['status'] === 'approved'): ?>
    <div class="flash flash-success">
        Je profiel is goedgekeurd en zichtbaar voor donateurs!
    </div>
<?php endif; ?>

<div class="card">
    <h2>Profiel Informatie</h2>
    
    <?php if ($error): ?>
        <div class="flash flash-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    
    <form method="POST" action="">
        <div class="form-group">
            <label for="name">Naam *</label>
            <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($profile['name'] ?? ''); ?>" required>
        </div>
        
        <div class="form-group">
            <label for="description">Beschrijving over jezelf</label>
            <textarea id="description" name="description"><?php echo htmlspecialchars($profile['description'] ?? ''); ?></textarea>
        </div>
        
        <button type="submit" class="btn">Opslaan</button>
    </form>
</div>

<?php if ($profile): ?>
    <div class="card">
        <h2>Video</h2>
        <?php if ($profile['video_filename']): ?>
            <p>Huidige video: <?php echo htmlspecialchars($profile['video_filename']); ?></p>
            <video controls style="max-width: 100%; margin-top: 1rem;">
                <source src="<?php echo BASE_URL . htmlspecialchars($profile['video_url']); ?>" type="video/mp4">
            </video>
        <?php endif; ?>
        <form method="POST" action="upload_video.php" enctype="multipart/form-data" style="margin-top: 1rem;">
            <div class="form-group">
                <label for="video">Upload video</label>
                <input type="file" id="video" name="video" accept="video/*">
            </div>
            <button type="submit" class="btn">Upload Video</button>
        </form>
    </div>
    
    <div class="card">
        <h2>Foto's</h2>
        <?php if (!empty($photos)): ?>
            <div class="photo-gallery">
                <?php foreach ($photos as $photo): ?>
                    <div class="photo-item">
                        <img src="<?php echo BASE_URL . htmlspecialchars($photo['file_path']); ?>" alt="Foto">
                        <form method="POST" action="delete_photo.php" style="margin-top: 0.5rem;">
                            <input type="hidden" name="photo_id" value="<?php echo $photo['id']; ?>">
                            <button type="submit" class="btn btn-danger" style="width: 100%; padding: 0.5rem;">Verwijderen</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <form method="POST" action="upload_photo.php" enctype="multipart/form-data" style="margin-top: 1rem;">
            <div class="form-group">
                <label for="photo">Upload foto</label>
                <input type="file" id="photo" name="photo" accept="image/*" multiple>
            </div>
            <button type="submit" class="btn">Upload Foto's</button>
        </form>
    </div>
    
    <div class="card">
        <h2>Tegenprestaties (Rewards)</h2>
        <?php if (!empty($rewards)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Titel</th>
                        <th>Beschrijving</th>
                        <th>Bedrag</th>
                        <th>Acties</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rewards as $reward): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($reward['title']); ?></td>
                            <td><?php echo htmlspecialchars($reward['description']); ?></td>
                            <td><?php echo formatCurrency($reward['amount']); ?></td>
                            <td>
                                <form method="POST" action="delete_reward.php" style="display: inline;">
                                    <input type="hidden" name="reward_id" value="<?php echo $reward['id']; ?>">
                                    <button type="submit" class="btn btn-danger">Verwijderen</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        <form method="POST" action="add_reward.php" style="margin-top: 1rem;">
            <div class="form-group">
                <label for="reward_title">Titel *</label>
                <input type="text" id="reward_title" name="title" required>
            </div>
            <div class="form-group">
                <label for="reward_description">Beschrijving</label>
                <textarea id="reward_description" name="description"></textarea>
            </div>
            <div class="form-group">
                <label for="reward_amount">Bedrag (€) *</label>
                <input type="number" id="reward_amount" name="amount" step="0.01" min="0" required>
            </div>
            <button type="submit" class="btn">Reward Toevoegen</button>
        </form>
    </div>
    
    <div class="card">
        <h2>Donaties</h2>
        <?php
        $stmt = $db->prepare("
            SELECT d.*, r.title as reward_title 
            FROM donations d 
            LEFT JOIN rewards r ON d.reward_id = r.id 
            WHERE d.student_profile_id = ? 
            ORDER BY d.created_at DESC
        ");
        $stmt->execute([$profile['id']]);
        $donations = $stmt->fetchAll();
        ?>
        
        <?php if (empty($donations)): ?>
            <p>Nog geen donaties ontvangen.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Datum</th>
                        <th>Donateur</th>
                        <th>E-mail</th>
                        <th>Bedrag</th>
                        <th>Reward</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($donations as $donation): ?>
                        <tr>
                            <td><?php echo formatDate($donation['created_at']); ?></td>
                            <td><?php echo htmlspecialchars($donation['donor_name']); ?></td>
                            <td><?php echo htmlspecialchars($donation['donor_email']); ?></td>
                            <td><?php echo formatCurrency($donation['amount']); ?></td>
                            <td><?php echo htmlspecialchars($donation['reward_title'] ?? 'Geen'); ?></td>
                            <td>
                                <span class="badge badge-<?php echo $donation['status']; ?>">
                                    <?php echo ucfirst($donation['status']); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>

