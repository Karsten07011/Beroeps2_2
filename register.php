<?php
require_once 'config/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$pageTitle = 'Registreren';

if (isLoggedIn()) {
    redirect('index.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    $role = sanitize($_POST['role'] ?? 'donor');
    
    if (empty($username) || empty($email) || empty($password)) {
        $error = 'Vul alle verplichte velden in.';
    } elseif ($password !== $password_confirm) {
        $error = 'Wachtwoorden komen niet overeen.';
    } elseif (strlen($password) < 6) {
        $error = 'Wachtwoord moet minimaal 6 tekens lang zijn.';
    } else {
        $db = getDB();
        
        // Check if username or email already exists
        $stmt = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            $error = 'Gebruikersnaam of e-mailadres bestaat al.';
        } else {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)");
            
            if ($stmt->execute([$username, $email, $passwordHash, $role])) {
                flash('Registratie succesvol! Je kunt nu inloggen.', 'success');
                redirect('login.php');
            } else {
                $error = 'Er is een fout opgetreden bij de registratie.';
            }
        }
    }
}

include 'includes/header.php';
?>

<div class="card" style="max-width: 400px; margin: 2rem auto;">
    <h2>Registreren</h2>
    
    <?php if ($error): ?>
        <div class="flash flash-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    
    <form method="POST" action="">
        <div class="form-group">
            <label for="username">Gebruikersnaam *</label>
            <input type="text" id="username" name="username" required>
        </div>
        
        <div class="form-group">
            <label for="email">E-mailadres *</label>
            <input type="email" id="email" name="email" required>
        </div>
        
        <div class="form-group">
            <label for="role">Ik ben een *</label>
            <select id="role" name="role" required>
                <option value="donor">Donateur</option>
                <option value="student">Student</option>
            </select>
        </div>
        
        <div class="form-group">
            <label for="password">Wachtwoord *</label>
            <input type="password" id="password" name="password" required minlength="6">
        </div>
        
        <div class="form-group">
            <label for="password_confirm">Bevestig wachtwoord *</label>
            <input type="password" id="password_confirm" name="password_confirm" required minlength="6">
        </div>
        
        <button type="submit" class="btn">Registreren</button>
    </form>
    
    <p style="margin-top: 1rem; text-align: center;">
        Al een account? <a href="<?php echo BASE_URL; ?>login.php">Log hier in</a>
    </p>
</div>

<?php include 'includes/footer.php'; ?>

