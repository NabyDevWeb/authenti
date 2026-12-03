<?php
// includes/header.php
if (session_status() === PHP_SESSION_NONE) {
    require_once __DIR__ . '/auth.php';
}
$pageTitle = $pageTitle ?? 'Authentification';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="site-header">
    <div class="container">
        <a href="index.php" class="logo">🔐 AuthApp</a>
        <nav>
            <?php if (current_user()): ?>
                <a href="dashboard.php">Tableau de bord</a>
                <a href="logout.php" class="btn-outline">Déconnexion</a>
            <?php else: ?>
                <a href="login.php">Connexion</a>
                <a href="register.php" class="btn-outline">Inscription</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="container">
    <?php foreach (get_flashes() as $flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>">
            <?= e($flash['message']) ?>
        </div>
    <?php endforeach; ?>