<?php
// dashboard.php
require_once __DIR__ . '/include/auth.php';

require_auth();

$user = current_user();

$pageTitle = "Tableau de bord";
require_once __DIR__ . '/include/header.php';
?>

<section class="dashboard">
    <h1>Bonjour, <?= e($user['username']) ?> 👋</h1>

    <div class="card">
        <h2>Votre profil</h2>
        <ul class="profile-list">
            <li><strong>ID :</strong> <?= (int)$user['id'] ?></li>
            <li><strong>Nom d'utilisateur :</strong> <?= e($user['username']) ?></li>
            <li><strong>Email :</strong> <?= e($user['email']) ?></li>
            <li><strong>Inscription :</strong> <?= e(date('d/m/Y H:i', strtotime($user['created_at']))) ?></li>
        </ul>
    </div>

    <div class="card">
        <h2>Actions</h2>
        <a href="logout.php" class="btn-outline">Se déconnecter</a>
    </div>
</section>

<?php require_once __DIR__ . '/include/footer.php'; ?>