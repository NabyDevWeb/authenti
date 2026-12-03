<?php
// includes/auth.php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

secure_session_start();

// Inscription
function register_user(string $username, string $email, string $password, string $password_confirm): array
{
    $errors = [];

    // Validation
    if (strlen($username) < 3 || strlen($username) > 50) {
        $errors[] = "Le nom d'utilisateur doit contenir entre 3 et 50 caractères.";
    }
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $errors[] = "Le nom d'utilisateur ne peut contenir que des lettres, chiffres et underscores.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "L'adresse email n'est pas valide.";
    }
    if (strlen($password) < 8) {
        $errors[] = "Le mot de passe doit contenir au moins 8 caractères.";
    }
    if (!preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $errors[] = "Le mot de passe doit contenir au moins une majuscule, une minuscule et un chiffre.";
    }
    if ($password !== $password_confirm) {
        $errors[] = "Les mots de passe ne correspondent pas.";
    }

    if ($errors) {
        return ['success' => false, 'errors' => $errors];
    }

    $pdo = getPDO();

    // Vérif unicité
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? OR username = ? LIMIT 1');
    $stmt->execute([$email, $username]);
    if ($stmt->fetch()) {
        return ['success' => false, 'errors' => ["Cet email ou nom d'utilisateur est déjà utilisé."]];
    }

    // Hash
    $hash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare(
        'INSERT INTO users (username, email, password) VALUES (?, ?, ?)'
    );

    try {
        $stmt->execute([$username, $email, $hash]);
        return ['success' => true, 'user_id' => (int)$pdo->lastInsertId()];
    } catch (PDOException $e) {
        error_log('Register error: ' . $e->getMessage());
        return ['success' => false, 'errors' => ["Une erreur est survenue. Réessayez."]];
    }
}

// Connexion
function login_user(string $email, string $password): array
{
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        return ['success' => false, 'errors' => ['Identifiants invalides.']];
    }

    if (is_rate_limited($email)) {
        return ['success' => false, 'errors' => ['Trop de tentatives. Réessayez dans 15 minutes.']];
    }

    $pdo = getPDO();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // Toujours exécuter password_verify pour éviter le timing attack
    $hash = $user['password'] ?? '$2y$10$invalidinvalidinvalidinvalidinvalidinvalidinvalidinvalidi';
    $valid = password_verify($password, $hash);

    if (!$user || !$valid || !$user['is_active']) {
        log_attempt($email, false);
        return ['success' => false, 'errors' => ['Email ou mot de passe incorrect.']];
    }

    // Rehash si nécessaire
    if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $upd = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
        $upd->execute([$newHash, $user['id']]);
    }

    // Régénération de session
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['username'] = $user['username'];

    // Mise à jour des métadonnées
    $upd = $pdo->prepare('UPDATE users SET last_login_at = NOW(), failed_attempts = 0 WHERE id = ?');
    $upd->execute([$user['id']]);

    log_attempt($email, true);

    return ['success' => true];
}

// Déconnexion
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}