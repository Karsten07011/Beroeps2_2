<?php
require_once 'config/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$pageTitle = 'Inloggen';

if (isLoggedIn()) {
    redirect('index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Vul alle velden in.';
    } else {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password_hash'])) {
            login($user);
            flash('Welkom terug, ' . $user['username'] . '!', 'success');
            redirect('index.php');
        } else {
            $error = 'Ongeldige gebruikersnaam of wachtwoord.';
        }
    }
}

include 'includes/header.php';
?>

<div class="card" style="max-width: 400px; margin: 2rem auto;">
    <h2>Inloggen</h2>
    
    <?php if ($error): ?>
        <div class="flash flash-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    
    <form method="POST" action="">
        <div class="form-group">
            <label for="username">Gebruikersnaam of E-mail</label>
            <input type="text" id="username" name="username" required>
        </div>
        
        <div class="form-group">
            <label for="password">Wachtwoord</label>
            <input type="password" id="password" name="password" required>
        </div>
        
        <button type="submit" class="btn">Inloggen</button>
    </form>
    
    <p style="margin-top: 1rem; text-align: center;">
        Nog geen account? <a href="<?php echo BASE_URL; ?>register.php">Registreer hier</a>
    </p>
</div>

<?php include 'includes/footer.php'; ?>

