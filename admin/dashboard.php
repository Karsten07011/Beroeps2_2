<?php
require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireRole('admin');
$pageTitle = 'Admin Dashboard';

$db = getDB();

// Get pending profiles
$stmt = $db->query("
    SELECT sp.*, u.username, u.email 
    FROM student_profiles sp 
    JOIN users u ON sp.user_id = u.id 
    WHERE sp.status = 'pending' 
    ORDER BY sp.created_at ASC
");
$pendingProfiles = $stmt->fetchAll();

// Get all profiles
$stmt = $db->query("
    SELECT sp.*, u.username, u.email,
           (SELECT COUNT(*) FROM donations WHERE student_profile_id = sp.id) as donation_count
    FROM student_profiles sp 
    JOIN users u ON sp.user_id = u.id 
    ORDER BY sp.created_at DESC
");
$allProfiles = $stmt->fetchAll();

include '../includes/header.php';
?>

<h1>Admin Dashboard</h1>

<div class="card">
    <h2>Profielen in Afwachting van Goedkeuring</h2>
    
    <?php if (empty($pendingProfiles)): ?>
        <p>Geen profielen in afwachting van goedkeuring.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Naam</th>
                    <th>E-mail</th>
                    <th>Datum</th>
                    <th>Acties</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pendingProfiles as $profile): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($profile['username']); ?></td>
                        <td><?php echo htmlspecialchars($profile['name']); ?></td>
                        <td><?php echo htmlspecialchars($profile['email']); ?></td>
                        <td><?php echo formatDate($profile['created_at']); ?></td>
                        <td>
                            <a href="<?php echo BASE_URL; ?>admin/view_profile.php?id=<?php echo $profile['id']; ?>" class="btn">Bekijken</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<div class="card">
    <h2>Alle Student Profielen</h2>
    
    <table>
        <thead>
            <tr>
                <th>Student</th>
                <th>Naam</th>
                <th>Status</th>
                <th>Donaties</th>
                <th>Datum</th>
                <th>Acties</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($allProfiles as $profile): ?>
                <tr>
                    <td><?php echo htmlspecialchars($profile['username']); ?></td>
                    <td><?php echo htmlspecialchars($profile['name']); ?></td>
                    <td>
                        <span class="badge badge-<?php echo $profile['status']; ?>">
                            <?php echo ucfirst($profile['status']); ?>
                        </span>
                    </td>
                    <td><?php echo $profile['donation_count']; ?></td>
                    <td><?php echo formatDate($profile['created_at']); ?></td>
                    <td>
                        <a href="<?php echo BASE_URL; ?>admin/view_profile.php?id=<?php echo $profile['id']; ?>" class="btn">Bekijken</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include '../includes/footer.php'; ?>

