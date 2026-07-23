<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_auth();

$statement = db()->prepare(
    'SELECT *
     FROM tasks
     WHERE user_id = ?
     ORDER BY
        FIELD(priority, "high", "medium", "low"),
        due_date IS NULL,
        due_date ASC,
        created_at DESC'
);

$statement->execute([current_user_id()]);
$tasks = $statement->fetchAll();

$tasksByStatus = [
    'todo' => [],
    'in_progress' => [],
    'done' => [],
];

foreach ($tasks as $task) {
    if (isset($tasksByStatus[$task['status']])) {
        $tasksByStatus[$task['status']][] = $task;
    }
}

$columns = [
    'todo' => [
        'title' => 'To do',
        'icon' => 'bi-circle',
        'class' => 'todo',
    ],
    'in_progress' => [
        'title' => 'In progress',
        'icon' => 'bi-arrow-repeat',
        'class' => 'progress',
    ],
    'done' => [
        'title' => 'Done',
        'icon' => 'bi-check-circle',
        'class' => 'done',
    ],
];

$priorityLabels = [
    'low' => ['Low', 'secondary'],
    'medium' => ['Medium', 'primary'],
    'high' => ['High', 'danger'],
];

$pageTitle = 'Kanban Board';
require __DIR__ . '/includes/header.php';
?>

<section class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
    <div>
        <span class="dashboard-panel-eyebrow">
            Workflow
        </span>

        <h1 class="h2 fw-bold mb-1">
            Kanban board
        </h1>

        <p class="text-secondary mb-0">
            View tasks by status and manage your workflow.
        </p>
    </div>

    <div class="d-flex gap-2">
        <a href="dashboard.php" class="btn btn-outline-secondary">
            <i class="bi bi-grid me-1"></i>
            Dashboard
        </a>

        <a href="task-create.php" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i>
            Add task
        </a>
    </div>
</section>

<section class="kanban-board">
    <?php foreach ($columns as $status => $column): ?>
        <div class="kanban-column kanban-column-<?= e($column['class']) ?>">
            <div class="kanban-column-header">
                <div class="d-flex align-items-center gap-2">
                    <span class="kanban-column-icon">
                        <i class="bi <?= e($column['icon']) ?>"></i>
                    </span>

                    <h2 class="kanban-column-title">
                        <?= e($column['title']) ?>
                    </h2>
                </div>

                <span class="kanban-column-count">
                    <?= count($tasksByStatus[$status]) ?>
                </span>
            </div>

            <div class="kanban-task-list">
                <?php if (!$tasksByStatus[$status]): ?>
                    <div class="kanban-empty-state">
                        <i class="bi bi-inbox"></i>
                        <span>No tasks here</span>
                    </div>
                <?php else: ?>
                    <?php foreach ($tasksByStatus[$status] as $task): ?>
                        <?php
                        [$priorityText, $priorityColor] =
                            $priorityLabels[$task['priority']];

                        $isOverdue = !empty($task['due_date'])
                            && $task['due_date'] < date('Y-m-d')
                            && $task['status'] !== 'done';

                        $isDueToday = !empty($task['due_date'])
                            && $task['due_date'] === date('Y-m-d')
                            && $task['status'] !== 'done';
                        ?>

                        <article class="kanban-task-card">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                                <span class="badge rounded-pill text-bg-<?= e($priorityColor) ?>">
                                    <?= e($priorityText) ?>
                                </span>

                                <a
                                    href="task-edit.php?id=<?= (int) $task['id'] ?>"
                                    class="kanban-edit-link"
                                    aria-label="Edit task"
                                >
                                    <i class="bi bi-pencil"></i>
                                </a>
                            </div>

                            <h3 class="kanban-task-title">
                                <?= e($task['title']) ?>
                            </h3>

                            <?php if (!empty($task['description'])): ?>
                                <p class="kanban-task-description">
                                    <?= nl2br(e($task['description'])) ?>
                                </p>
                            <?php endif; ?>

                            <div class="kanban-task-meta">
                                <?php if (!empty($task['due_date'])): ?>
                                    <?php if ($isOverdue): ?>
                                        <span class="task-date task-date-overdue">
                                            <i class="bi bi-exclamation-circle"></i>
                                            Overdue:
                                            <?= e(date('d M Y', strtotime($task['due_date']))) ?>
                                        </span>
                                    <?php elseif ($isDueToday): ?>
                                        <span class="task-date task-date-today">
                                            <i class="bi bi-calendar-event"></i>
                                            Due today
                                        </span>
                                    <?php else: ?>
                                        <span class="task-date">
                                            <i class="bi bi-calendar3"></i>
                                            <?= e(date('d M Y', strtotime($task['due_date']))) ?>
                                        </span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="task-date">
                                        <i class="bi bi-calendar-x"></i>
                                        No deadline
                                    </span>
                                <?php endif; ?>
                            </div>
<form
    method="post"
    action="task-change-status.php"
    class="mt-3"
>
    <input
        type="hidden"
        name="csrf_token"
        value="<?= e(csrf_token()) ?>"
    >

    <input
        type="hidden"
        name="id"
        value="<?= (int) $task['id'] ?>"
    >

    <label
        for="status-<?= (int) $task['id'] ?>"
        class="form-label small text-secondary mb-1"
    >
        Status
    </label>

    <select
        id="status-<?= (int) $task['id'] ?>"
        name="status"
        class="form-select form-select-sm"
        onchange="this.form.submit()"
    >
        <option
            value="todo"
            <?= $task['status'] === 'todo' ? 'selected' : '' ?>
        >
            To do
        </option>

        <option
            value="in_progress"
            <?= $task['status'] === 'in_progress' ? 'selected' : '' ?>
        >
            In progress
        </option>

        <option
            value="done"
            <?= $task['status'] === 'done' ? 'selected' : '' ?>
        >
            Done
        </option>
    </select>
</form>                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>