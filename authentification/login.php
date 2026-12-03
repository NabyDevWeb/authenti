<?php
// login.php
require_once __DIR__ . '/include/auth.php';

if (current_user()) {
    redirect('dashboard.php');
}

$errors = [];
$old_email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session expirée. Rechargez la page.';
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $old_email = $email;

        $result = login_user($email, $password);

        if ($result['success']) {
            flash('success', 'Vous êtes connecté.');
            redirect('dashboard.php');
        }
        $errors = $result['errors'];
    }
}

$pageTitle = "Connexion";
require_once __DIR__ . '/include/header.php';
?>

<section class="auth-card">
    <h1>Connexion</h1>

    <?php if ($errors): ?>
        <div class="alert alert-error">
            <ul>
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <label>
            Email
            <input type="email" name="email" value="<?= e($old_email) ?>" required maxlength="120">
        </label>

        <label>
            Mot de passe
            <input type="password" name="password" required>
        </label>

        <button type="submit" class="btn-primary">Se connecter</button>
    </form>

    <p class="auth-switch">
        Pas encore de compte ? <a href="register.php">S'inscrire</a>
    </p>
</section>

<?php require_once __DIR__ . '/include/footer.php'; ?>