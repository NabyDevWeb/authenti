<?php

require_once __DIR__ . '/include/auth.php';

if (current_user()) {
    redirect('dashboard.php');
} else {
    redirect('login.php');
}