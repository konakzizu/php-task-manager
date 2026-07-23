<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('kanban.php');
}

verify_csrf();

$taskId = (int) ($_POST['id'] ?? 0);
$status = (string) ($_POST['status'] ?? '');

$allowedStatuses = [
    'todo',
    'in_progress',
    'done',
];

if ($taskId <= 0 || !in_array($status, $allowedStatuses, true)) {
    flash('danger', 'Invalid task status.');
    redirect('kanban.php');
}

$statement = db()->prepare(
    'UPDATE tasks
     SET status = ?
     WHERE id = ?
       AND user_id = ?'
);

$statement->execute([
    $status,
    $taskId,
    current_user_id(),
]);

if ($statement->rowCount() > 0) {
    flash('success', 'Task status updated.');
} else {
    flash('warning', 'Task was not found or status was unchanged.');
}

redirect('kanban.php');