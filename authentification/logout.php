<?php
// logout.php
require_once __DIR__ . '/include/auth.php';

logout_user();
secure_session_start();
flash('success', 'Vous êtes déconnecté.');
redirect('login.php');