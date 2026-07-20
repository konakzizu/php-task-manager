<?php

declare(strict_types=1);

function current_user_id(): ?int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}

function require_auth(): void
{
    if (current_user_id() === null) {
        flash('warning', 'Please log in to continue.');
        redirect('login.php');
    }
}

function require_guest(): void
{
    if (current_user_id() !== null) {
        redirect('dashboard.php');
    }
}
