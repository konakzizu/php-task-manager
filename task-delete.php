<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

verify_csrf();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    flash('danger', 'Invalid task.');
    redirect('dashboard.php');
}

$statement = db()->prepare('DELETE FROM tasks WHERE id = ? AND user_id = ?');
$statement->execute([$id, current_user_id()]);

flash('success', 'Task deleted.');
redirect('dashboard.php');
