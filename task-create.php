<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_auth();

$errors = [];
$title = '';
$description = '';
$status = 'todo';
$priority = 'medium';
$dueDate = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $title = trim((string) ($_POST['title'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $status = (string) ($_POST['status'] ?? 'todo');
    $priority = (string) ($_POST['priority'] ?? 'medium');
    $dueDate = trim((string) ($_POST['due_date'] ?? ''));

    if ($title === '' || mb_strlen($title) > 150) {
        $errors[] = 'Title is required and must be at most 150 characters.';
    }

    if (!in_array($status, ['todo', 'in_progress', 'done'], true)) {
        $errors[] = 'Invalid status.';
    }

    if (!in_array($priority, ['low', 'medium', 'high'], true)) {
        $errors[] = 'Invalid priority.';
    }

    if ($dueDate !== '') {
        $date = DateTime::createFromFormat('Y-m-d', $dueDate);
        if (!$date || $date->format('Y-m-d') !== $dueDate) {
            $errors[] = 'Invalid due date.';
        }
    }

    if (!$errors) {
        $statement = db()->prepare(
            'INSERT INTO tasks (user_id, title, description, status, priority, due_date)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            current_user_id(),
            $title,
            $description !== '' ? $description : null,
            $status,
            $priority,
            $dueDate !== '' ? $dueDate : null,
        ]);

        flash('success', 'Task created successfully.');
        redirect('dashboard.php');
    }
}

$pageTitle = 'Create task';
require __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card auth-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 fw-bold mb-1">Create task</h1>
                    <p class="text-secondary mb-0">Add a new item to your task list.</p>
                </div>
                <a href="dashboard.php" class="btn btn-outline-secondary">Back</a>
            </div>

            <?php if ($errors): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                <div class="mb-3">
                    <label class="form-label" for="title">Title</label>
                    <input class="form-control" id="title" name="title" maxlength="150" value="<?= e($title) ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="description">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="5"><?= e($description) ?></textarea>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label" for="status">Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="todo" <?= $status === 'todo' ? 'selected' : '' ?>>To do</option>
                            <option value="in_progress" <?= $status === 'in_progress' ? 'selected' : '' ?>>In progress</option>
                            <option value="done" <?= $status === 'done' ? 'selected' : '' ?>>Done</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label" for="priority">Priority</label>
                        <select class="form-select" id="priority" name="priority">
                            <option value="low" <?= $priority === 'low' ? 'selected' : '' ?>>Low</option>
                            <option value="medium" <?= $priority === 'medium' ? 'selected' : '' ?>>Medium</option>
                            <option value="high" <?= $priority === 'high' ? 'selected' : '' ?>>High</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label" for="due_date">Due date</label>
                        <input class="form-control" id="due_date" type="date" name="due_date" value="<?= e($dueDate) ?>">
                    </div>
                </div>

                <button class="btn btn-primary">Create task</button>
            </form>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
