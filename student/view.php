<?php
require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

$pageTitle = 'Student Profiel';
$db = getDB();

$studentId = intval($_GET['id'] ?? 0);

if ($studentId <= 0) {
    redirect('index.php');
}

// Get student profile
$stmt = $db->prepare("
    SELECT sp.*, u.username 
    FROM student_profiles sp 
    JOIN users u ON sp.user_id = u.id 
    WHERE sp.id = ? AND sp.status = 'approved'
");
$stmt->execute([$studentId]);
$student = $stmt->fetch();

if (!$student) {
    flash('Student profiel niet gevonden.', 'error');
    redirect('index.php');
}

// Get photos
$stmt = $db->prepare("SELECT * FROM student_photos WHERE student_profile_id = ? ORDER BY uploaded_at DESC");
$stmt->execute([$studentId]);
$photos = $stmt->fetchAll();

// Get rewards
$stmt = $db->prepare("SELECT * FROM rewards WHERE student_profile_id = ? ORDER BY amount ASC");
$stmt->execute([$studentId]);
$rewards = $stmt->fetchAll();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $donorName = sanitize($_POST['donor_name'] ?? '');
    $donorEmail = sanitize($_POST['donor_email'] ?? '');
    $amount = floatval($_POST['amount'] ?? 0);
    $rewardId = intval($_POST['reward_id'] ?? 0);
    
    if (empty($donorName) || empty($donorEmail) || $amount <= 0) {
        $error = 'Vul alle verplichte velden in.';
    } elseif (!filter_var($donorEmail, FILTER_VALIDATE_EMAIL)) {
        $error = 'Ongeldig e-mailadres.';
    } else {
        $stmt = $db->prepare("INSERT INTO donations (student_profile_id, reward_id, donor_name, donor_email, amount) VALUES (?, ?, ?, ?, ?)");
        if ($stmt->execute([$studentId, $rewardId > 0 ? $rewardId : null, $donorName, $donorEmail, $amount])) {
            flash('Donatie ingediend! De student neemt contact met je op.', 'success');
            redirect('student/view.php?id=' . $studentId);
        } else {
            $error = 'Fout bij indienen van donatie.';
        }
    }
}

include '../includes/header.php';
?>

<h1><?php echo htmlspecialchars($student['name']); ?></h1>

<div class="card">
    <?php if ($student['description']): ?>
        <h2>Over <?php echo htmlspecialchars($student['name']); ?></h2>
        <p><?php echo nl2br(htmlspecialchars($student['description'])); ?></p>
    <?php endif; ?>
    
    <?php if ($student['video_filename']): ?>
        <h2 style="margin-top: 2rem;">Video</h2>
        <video controls style="max-width: 100%; margin-top: 1rem;">
            <source src="<?php echo BASE_URL . htmlspecialchars($student['video_url']); ?>" type="video/mp4">
        </video>
    <?php endif; ?>
    
    <?php if (!empty($photos)): ?>
        <h2 style="margin-top: 2rem;">Foto's</h2>
        <div class="photo-gallery">
            <?php foreach ($photos as $photo): ?>
                <div class="photo-item">
                    <img src="<?php echo BASE_URL . htmlspecialchars($photo['file_path']); ?>" alt="Foto">
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php if (!empty($rewards)): ?>
    <div class="card">
        <h2>Tegenprestaties</h2>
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
    </div>
<?php endif; ?>

<div class="card">
    <h2>Doneer</h2>
    
    <?php if ($error): ?>
        <div class="flash flash-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    
    <form method="POST" action="">
        <div class="form-group">
            <label for="donor_name">Jouw naam *</label>
            <input type="text" id="donor_name" name="donor_name" required>
        </div>
        
        <div class="form-group">
            <label for="donor_email">Jouw e-mailadres *</label>
            <input type="email" id="donor_email" name="donor_email" required>
        </div>
        
        <?php if (!empty($rewards)): ?>
            <div class="form-group">
                <label for="reward_id">Selecteer tegenprestatie (optioneel)</label>
                <select id="reward_id" name="reward_id">
                    <option value="">Geen tegenprestatie</option>
                    <?php foreach ($rewards as $reward): ?>
                        <option value="<?php echo $reward['id']; ?>" data-amount="<?php echo $reward['amount']; ?>">
                            <?php echo htmlspecialchars($reward['title']); ?> - <?php echo formatCurrency($reward['amount']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
        
        <div class="form-group">
            <label for="amount">Bedrag (€) *</label>
            <input type="number" id="amount" name="amount" step="0.01" min="0" required>
        </div>
        
        <p style="margin-bottom: 1rem; color: #666; font-size: 0.9rem;">
            Na het indienen van je donatie neemt de student contact met je op om de betaling af te ronden.
        </p>
        
        <button type="submit" class="btn btn-success">Donatie Indienen</button>
    </form>
</div>

<script>
// Auto-fill amount when reward is selected
document.getElementById('reward_id')?.addEventListener('change', function() {
    const selectedOption = this.options[this.selectedIndex];
    if (selectedOption.value && selectedOption.dataset.amount) {
        document.getElementById('amount').value = selectedOption.dataset.amount;
    }
});
</script>

<?php include '../includes/footer.php'; ?>

