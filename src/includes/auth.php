<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): void
{
    if (!current_user()) {
        header('Location: login.php');
        exit;
    }
}

function require_admin(): void
{
    require_login();

    if (current_user()['role'] !== 'administrator') {
        http_response_code(403);
        echo 'Forbidden: administrator access required.';
        exit;
    }
}
