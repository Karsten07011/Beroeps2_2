<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?>GLR Crowdfunding</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
</head>
<body>
    <header>
        <div class="container">
            <h1><a href="<?php echo BASE_URL; ?>index.php">GLR Crowdfunding</a></h1>
            <nav>
                <?php if (isLoggedIn()): ?>
                    <span>Welkom, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    <?php if ($_SESSION['role'] === 'student'): ?>
                        <a href="<?php echo BASE_URL; ?>student/profile.php">Mijn Profiel</a>
                    <?php endif; ?>
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                        <a href="<?php echo BASE_URL; ?>admin/dashboard.php">Dashboard</a>
                    <?php endif; ?>
                    <a href="<?php echo BASE_URL; ?>logout.php">Uitloggen</a>
                <?php else: ?>
                    <a href="<?php echo BASE_URL; ?>login.php">Inloggen</a>
                    <a href="<?php echo BASE_URL; ?>register.php">Registreren</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    <main class="container">
        <?php
        $flash = getFlash();
        if ($flash):
        ?>
            <div class="flash flash-<?php echo $flash['type']; ?>">
                <?php echo htmlspecialchars($flash['message']); ?>
            </div>
        <?php endif; ?>

