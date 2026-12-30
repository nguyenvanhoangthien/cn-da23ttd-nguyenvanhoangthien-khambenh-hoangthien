<?php

function medbookCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function medbookCsrfVerify(): bool
{
    $submitted = $_POST['_csrf'] ?? '';
    $stored = $_SESSION['csrf_token'] ?? '';
    return is_string($submitted)
        && is_string($stored)
        && $stored !== ''
        && hash_equals($stored, $submitted);
}
