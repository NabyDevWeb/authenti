<?php
// register.php
require_once __DIR__ . '/include/auth.php';

if (current_user()) {
    redirect('dashboard.php');
}

$errors = [];
$old = ['username' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session expirée. Rechargez la page.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $pass     = $_POST['password'] ?? '';
        $confirm  = $_POST['password_confirm'] ?? '';

        $old = ['username' => $username, 'email' => $email];

        $result = register_user($username, $email, $pass, $confirm);

        if ($result['success']) {
            // Connexion auto
            $_SESSION['user_id']  = $result['user_id'];
            $_SESSION['username'] = $username;
            flash('success', 'Bienvenue, votre compte a été créé !');
            redirect('dashboard.php');
        }
        $errors = $result['errors'];
    }
}

$pageTitle = "Inscription";
require_once __DIR__ . '/include/header.php';
?>

<section class="auth-card">
    <h1>Créer un compte</h1>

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
            Nom d'utilisateur
            <input type="text" name="username" value="<?= e($old['username']) ?>" required minlength="3" maxlength="50">
        </label>

        <label>
            Email
            <input type="email" name="email" value="<?= e($old['email']) ?>" required maxlength="120">
        </label>

        <label>
            Mot de passe
            <input type="password" name="password" required minlength="8" id="password">
            <small class="hint">Min. 8 car. avec majuscule, minuscule et chiffre.</small>
        </label>

        <label>
            Confirmer le mot de passe
            <input type="password" name="password_confirm" required minlength="8" id="password_confirm">
        </label>

        <button type="submit" class="btn-primary">S'inscrire</button>
    </form>

    <p class="auth-switch">
        Déjà un compte ? <a href="login.php">Se connecter</a>
    </p>
</section>

<?php require_once __DIR__ . '/include/footer.php'; ?>