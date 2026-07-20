<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_auth();

$allowedStatuses = ['todo', 'in_progress', 'done'];
$status = (string) ($_GET['status'] ?? '');
$search = trim((string) ($_GET['search'] ?? ''));

$sql = 'SELECT * FROM tasks WHERE user_id = ?';
$params = [current_user_id()];

if (in_array($status, $allowedStatuses, true)) {
    $sql .= ' AND status = ?';
    $params[] = $status;
}

if ($search !== '') {
    $sql .= ' AND (title LIKE ? OR description LIKE ?)';
    $term = '%' . $search . '%';
    $params[] = $term;
    $params[] = $term;
}

$sql .= ' ORDER BY
    FIELD(priority, "high", "medium", "low"),
    due_date IS NULL,
    due_date ASC,
    created_at DESC';

$statement = db()->prepare($sql);
$statement->execute($params);
$tasks = $statement->fetchAll();

$countStatement = db()->prepare(
    'SELECT
        COUNT(*) AS total,
        COALESCE(SUM(status = "todo"), 0) AS todo,
        COALESCE(SUM(status = "in_progress"), 0) AS in_progress,
        COALESCE(SUM(status = "done"), 0) AS done,
        COALESCE(
            SUM(due_date = CURDATE() AND status != "done"),
            0
        ) AS due_today,
        COALESCE(
            SUM(due_date < CURDATE() AND status != "done"),
            0
        ) AS overdue
     FROM tasks
     WHERE user_id = ?'
);

$countStatement->execute([current_user_id()]);

$counts = $countStatement->fetch() ?: [
    'total' => 0,
    'todo' => 0,
    'in_progress' => 0,
    'done' => 0,
    'due_today' => 0,
    'overdue' => 0,
];

$statusLabels = [
    'todo' => ['To do', 'secondary'],
    'in_progress' => ['In progress', 'warning'],
    'done' => ['Done', 'success'],
];

$priorityLabels = [
    'low' => ['Low', 'secondary'],
    'medium' => ['Medium', 'primary'],
    'high' => ['High', 'danger'],
];

$summaryCards = [
    [
        'label' => 'All tasks',
        'value' => (int) $counts['total'],
        'color' => 'primary',
    ],
    [
        'label' => 'To do',
        'value' => (int) $counts['todo'],
        'color' => 'secondary',
    ],
    [
        'label' => 'In progress',
        'value' => (int) $counts['in_progress'],
        'color' => 'warning',
    ],
    [
        'label' => 'Done',
        'value' => (int) $counts['done'],
        'color' => 'success',
    ],
    [
        'label' => 'Due today',
        'value' => (int) $counts['due_today'],
        'color' => 'info',
    ],
    [
        'label' => 'Overdue',
        'value' => (int) $counts['overdue'],
        'color' => 'danger',
    ],
];

$pageTitle = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h2 fw-bold mb-1">
            Your tasks
        </h1>

        <p class="text-secondary mb-0">
            Welcome, <?= e($_SESSION['user_name'] ?? 'User') ?>.
        </p>
    </div>

    <a href="task-create.php" class="btn btn-primary">
        + Add task
    </a>
</div>

<div class="row g-3 mb-4">
    <?php foreach ($summaryCards as $card): ?>
        <div class="col-6 col-lg-4 col-xl-2">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start gap-3">
                        <div>
                            <div class="text-secondary small mb-1">
                                <?= e($card['label']) ?>
                            </div>

                            <div class="fs-3 fw-bold">
                                <?= $card['value'] ?>
                            </div>
                        </div>

                        <span class="badge rounded-pill text-bg-<?= e($card['color']) ?>">
                            <?= $card['value'] ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<form class="card border-0 shadow-sm rounded-4 p-3 mb-4" method="get">
    <div class="row g-2">
        <div class="col-md-7">
            <input
                type="search"
                class="form-control"
                name="search"
                value="<?= e($search) ?>"
                placeholder="Search tasks..."
            >
        </div>

        <div class="col-md-3">
            <select class="form-select" name="status">
                <option value="">
                    All statuses
                </option>

                <option value="todo" <?= $status === 'todo' ? 'selected' : '' ?>>
                    To do
                </option>

                <option value="in_progress" <?= $status === 'in_progress' ? 'selected' : '' ?>>
                    In progress
                </option>

                <option value="done" <?= $status === 'done' ? 'selected' : '' ?>>
                    Done
                </option>
            </select>
        </div>

        <div class="col-md-2 d-grid">
            <button class="btn btn-dark" type="submit">
                Filter
            </button>
        </div>
    </div>

    <?php if ($search !== '' || $status !== ''): ?>
        <div class="mt-3">
            <a href="dashboard.php" class="btn btn-sm btn-outline-secondary">
                Clear filters
            </a>
        </div>
    <?php endif; ?>
</form>

<?php if (!$tasks): ?>
    <div class="empty-state p-5 text-center">
        <h2 class="h4 fw-bold">
            No tasks found
        </h2>

        <p class="text-secondary">
            Create your first task or change the filters.
        </p>

        <a href="task-create.php" class="btn btn-primary">
            Create task
        </a>
    </div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($tasks as $task): ?>
            <?php
            [$statusText, $statusColor] = $statusLabels[$task['status']];
            [$priorityText, $priorityColor] = $priorityLabels[$task['priority']];

            $isOverdue = !empty($task['due_date'])
                && $task['due_date'] < date('Y-m-d')
                && $task['status'] !== 'done';

            $isDueToday = !empty($task['due_date'])
                && $task['due_date'] === date('Y-m-d')
                && $task['status'] !== 'done';
            ?>

            <div class="col-md-6 col-xl-4">
                <div class="card task-card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                            <span class="badge text-bg-<?= e($statusColor) ?>">
                                <?= e($statusText) ?>
                            </span>

                            <span class="badge text-bg-<?= e($priorityColor) ?>">
                                <?= e($priorityText) ?>
                            </span>
                        </div>

                        <h2 class="h5 task-title">
                            <?= e($task['title']) ?>
                        </h2>

                        <?php if (!empty($task['description'])): ?>
                            <p class="text-secondary flex-grow-1">
                                <?= nl2br(e($task['description'])) ?>
                            </p>
                        <?php else: ?>
                            <p class="text-secondary flex-grow-1 fst-italic">
                                No description.
                            </p>
                        <?php endif; ?>

                        <?php if (!empty($task['due_date'])): ?>
                            <div class="small mb-3">
                                <?php if ($isOverdue): ?>
                                    <span class="text-danger fw-semibold">
                                        Overdue:
                                        <?= e(date('d M Y', strtotime($task['due_date']))) ?>
                                    </span>
                                <?php elseif ($isDueToday): ?>
                                    <span class="text-info-emphasis fw-semibold">
                                        Due today
                                    </span>
                                <?php else: ?>
                                    <span class="text-secondary">
                                        Due:
                                        <?= e(date('d M Y', strtotime($task['due_date']))) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <div class="d-flex gap-2 mt-auto">
                            <a
                                href="task-edit.php?id=<?= (int) $task['id'] ?>"
                                class="btn btn-outline-dark btn-sm flex-grow-1"
                            >
                                Edit
                            </a>

                            <form
                                method="post"
                                action="task-delete.php"
                                class="flex-grow-1"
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

                                <button
                                    type="submit"
                                    class="btn btn-outline-danger btn-sm w-100"
                                    data-confirm="Delete this task?"
                                >
                                    Delete
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>