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

$statement = db()->prepare(
    'SELECT status
     FROM tasks
     WHERE id = ? AND user_id = ?
     LIMIT 1'
);

$statement->execute([
    $id,
    current_user_id(),
]);

$task = $statement->fetch();

if (!$task) {
    flash('danger', 'Task not found.');
    redirect('dashboard.php');
}

$newStatus = $task['status'] === 'done'
    ? 'todo'
    : 'done';

$statement = db()->prepare(
    'UPDATE tasks
     SET status = ?
     WHERE id = ? AND user_id = ?'
);

$statement->execute([
    $newStatus,
    $id,
    current_user_id(),
]);

flash(
    'success',
    $newStatus === 'done'
        ? 'Task marked as completed.'
        : 'Task reopened.'
);

$returnTo = (string) ($_POST['return_to'] ?? 'dashboard.php');

$allowedReturnPages = [
    'dashboard.php',
    'kanban.php',
];

if (!in_array($returnTo, $allowedReturnPages, true)) {
    $returnTo = 'dashboard.php';
}

redirect($returnTo);
