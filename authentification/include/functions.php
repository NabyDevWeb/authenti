<?php
// includes/functions.php

// Configuration sécurisée des sessions (à inclure AVANT session_start)
function secure_session_start(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

// Génère ou récupère le token CSRF
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Vérifie le token CSRF
function csrf_verify(?string $token): bool
{
    return !empty($_SESSION['csrf_token'])
        && !empty($token)
        && hash_equals($_SESSION['csrf_token'], $token);
}

// Échappe le HTML
function e(?string $s): string
{
    return htmlspecialchars($s ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Redirection
function redirect(string $url): void
{
    header("Location: $url");
    exit;
}

// Récupère l'IP réelle
function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

// Flash message
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

// Récupère l'utilisateur connecté
function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    static $user = null;
    if ($user === null) {
        $stmt = getPDO()->prepare('SELECT id, username, email, created_at FROM users WHERE id = ? AND is_active = 1');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch() ?: null;
    }
    return $user;
}

// Vérifie l'authentification
function require_auth(): void
{
    if (empty($_SESSION['user_id'])) {
        flash('error', 'Veuillez vous connecter.');
        redirect('login.php');
    }
}

// Anti brute-force : vérifie si l'IP/email est bloqué
function is_rate_limited(string $email): bool
{
    $pdo = getPDO();
    $window = 15; // minutes
    $max = 5;     // tentatives max

    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM login_attempts
         WHERE (ip_address = ? OR email = ?)
           AND success = 0
           AND attempted_at > (NOW() - INTERVAL ? MINUTE)"
    );
    $stmt->execute([client_ip(), $email, $window]);
    return (int)$stmt->fetchColumn() >= $max;
}

function log_attempt(string $email, bool $success): void
{
    $stmt = getPDO()->prepare(
        'INSERT INTO login_attempts (ip_address, email, success) VALUES (?, ?, ?)'
    );
    $stmt->execute([client_ip(), $email, $success ? 1 : 0]);
}