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

$upcomingStatement = db()->prepare(
    'SELECT id, title, status, priority, due_date
     FROM tasks
     WHERE user_id = ?
       AND status != "done"
       AND due_date IS NOT NULL
       AND due_date >= CURDATE()
     ORDER BY due_date ASC, FIELD(priority, "high", "medium", "low")
     LIMIT 5'
);

$upcomingStatement->execute([current_user_id()]);
$upcomingTasks = $upcomingStatement->fetchAll();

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

$totalTasks = (int) $counts['total'];
$completedTasks = (int) $counts['done'];

$completionPercentage = $totalTasks > 0
    ? (int) round(($completedTasks / $totalTasks) * 100)
    : 0;

$summaryCards = [
    [
        'label' => 'All tasks',
        'value' => (int) $counts['total'],
        'icon' => 'bi-list-check',
        'class' => 'primary',
    ],
    [
        'label' => 'To do',
        'value' => (int) $counts['todo'],
        'icon' => 'bi-circle',
        'class' => 'secondary',
    ],
    [
        'label' => 'In progress',
        'value' => (int) $counts['in_progress'],
        'icon' => 'bi-arrow-repeat',
        'class' => 'warning',
    ],
    [
        'label' => 'Completed',
        'value' => (int) $counts['done'],
        'icon' => 'bi-check-circle',
        'class' => 'success',
    ],
    [
        'label' => 'Due today',
        'value' => (int) $counts['due_today'],
        'icon' => 'bi-calendar-event',
        'class' => 'info',
    ],
    [
        'label' => 'Overdue',
        'value' => (int) $counts['overdue'],
        'icon' => 'bi-exclamation-circle',
        'class' => 'danger',
    ],
];

$pageTitle = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>

<section class="dashboard-hero mb-4">
    <div class="row align-items-center g-4">
        <div class="col-lg-8">
            <span class="dashboard-eyebrow">TaskFlow dashboard</span>

            <h1 class="dashboard-title">
                Welcome back,
                <?= e($_SESSION['user_name'] ?? 'User') ?>.
            </h1>

            <p class="dashboard-subtitle mb-0">
                Organize your priorities, monitor deadlines and keep your work moving.
            </p>
        </div>

        <div class="col-lg-4">
            <div class="d-flex flex-column flex-sm-row justify-content-lg-end gap-2">
                <a href="task-create.php" class="btn btn-primary dashboard-action-btn">
                    <i class="bi bi-plus-lg me-2"></i>
                    Add task
                </a>

                <a href="#task-list" class="btn btn-light dashboard-action-btn">
                    <i class="bi bi-list-ul me-2"></i>
                    View tasks
                </a>
            </div>
        </div>
    </div>
</section>

<section class="row g-3 mb-4">
    <?php foreach ($summaryCards as $card): ?>
        <div class="col-6 col-lg-4 col-xl-2">
            <div class="dashboard-stat-card h-100">
                <div class="dashboard-stat-icon stat-<?= e($card['class']) ?>">
                    <i class="bi <?= e($card['icon']) ?>"></i>
                </div>

                <div class="dashboard-stat-content">
                    <span class="dashboard-stat-label">
                        <?= e($card['label']) ?>
                    </span>

                    <strong class="dashboard-stat-value">
                        <?= $card['value'] ?>
                    </strong>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</section>

<section class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="dashboard-panel h-100">
            <div class="dashboard-panel-header">
                <div>
                    <span class="dashboard-panel-eyebrow">
                        Productivity
                    </span>

                    <h2 class="dashboard-panel-title">
                        Completion progress
                    </h2>
                </div>

                <div class="completion-percentage">
                    <?= $completionPercentage ?>%
                </div>
            </div>

            <div class="progress dashboard-progress" role="progressbar">
                <div
                    class="progress-bar"
                    style="width: <?= $completionPercentage ?>%"
                    aria-valuenow="<?= $completionPercentage ?>"
                    aria-valuemin="0"
                    aria-valuemax="100"
                ></div>
            </div>

            <div class="progress-details">
                <div>
                    <strong><?= $completedTasks ?></strong>
                    <span>completed</span>
                </div>

                <div>
                    <strong><?= max($totalTasks - $completedTasks, 0) ?></strong>
                    <span>remaining</span>
                </div>

                <div>
                    <strong><?= $totalTasks ?></strong>
                    <span>total tasks</span>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="dashboard-panel h-100">
            <div class="dashboard-panel-header">
                <div>
                    <span class="dashboard-panel-eyebrow">
                        Quick actions
                    </span>

                    <h2 class="dashboard-panel-title">
                        Keep moving
                    </h2>
                </div>
            </div>

            <div class="quick-actions-grid">
                <a href="task-create.php" class="quick-action-item">
                    <span class="quick-action-icon">
                        <i class="bi bi-plus-circle"></i>
                    </span>

                    <span>
                        <strong>Create task</strong>
                        <small>Add a new priority</small>
                    </span>
                </a>

                <a href="dashboard.php?status=todo" class="quick-action-item">
                    <span class="quick-action-icon">
                        <i class="bi bi-circle"></i>
                    </span>

                    <span>
                        <strong>To-do tasks</strong>
                        <small>Review pending work</small>
                    </span>
                </a>

                <a href="dashboard.php?status=in_progress" class="quick-action-item">
                    <span class="quick-action-icon">
                        <i class="bi bi-arrow-repeat"></i>
                    </span>

                    <span>
                        <strong>In progress</strong>
                        <small>Continue active tasks</small>
                    </span>
                </a>

                <a href="dashboard.php?status=done" class="quick-action-item">
                    <span class="quick-action-icon">
                        <i class="bi bi-check-circle"></i>
                    </span>

                    <span>
                        <strong>Completed</strong>
                        <small>See finished work</small>
                    </span>
                </a>
            </div>
        </div>
    </div>
</section>

<section class="row g-4 mb-4">
    <div class="col-xl-8">
        <form class="dashboard-filter-panel" method="get">
            <div class="row g-2 align-items-center">
                <div class="col-md-7">
                    <div class="search-input-wrapper">
                        <i class="bi bi-search"></i>

                        <input
                            type="search"
                            class="form-control"
                            name="search"
                            value="<?= e($search) ?>"
                            placeholder="Search tasks..."
                        >
                    </div>
                </div>

                <div class="col-md-3">
                    <select class="form-select" name="status">
                        <option value="">All statuses</option>

                        <option
                            value="todo"
                            <?= $status === 'todo' ? 'selected' : '' ?>
                        >
                            To do
                        </option>

                        <option
                            value="in_progress"
                            <?= $status === 'in_progress' ? 'selected' : '' ?>
                        >
                            In progress
                        </option>

                        <option
                            value="done"
                            <?= $status === 'done' ? 'selected' : '' ?>
                        >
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
                    <a
                        href="dashboard.php"
                        class="btn btn-sm btn-outline-secondary"
                    >
                        <i class="bi bi-x-circle me-1"></i>
                        Clear filters
                    </a>
                </div>
            <?php endif; ?>
        </form>
    </div>

    <div class="col-xl-4">
        <div class="dashboard-panel h-100">
            <div class="dashboard-panel-header mb-3">
                <div>
                    <span class="dashboard-panel-eyebrow">
                        Deadlines
                    </span>

                    <h2 class="dashboard-panel-title">
                        Upcoming
                    </h2>
                </div>
            </div>

            <?php if (!$upcomingTasks): ?>
                <div class="upcoming-empty">
                    <i class="bi bi-calendar-check"></i>
                    <p class="mb-0">No upcoming deadlines.</p>
                </div>
            <?php else: ?>
                <div class="upcoming-task-list">
                    <?php foreach ($upcomingTasks as $upcomingTask): ?>
                        <?php
                        $daysRemaining = (int) floor(
                            (strtotime($upcomingTask['due_date']) - strtotime(date('Y-m-d')))
                            / 86400
                        );

                        $deadlineText = match (true) {
                            $daysRemaining === 0 => 'Today',
                            $daysRemaining === 1 => 'Tomorrow',
                            default => $daysRemaining . ' days',
                        };
                        ?>

                        <a
                            href="task-edit.php?id=<?= (int) $upcomingTask['id'] ?>"
                            class="upcoming-task-item"
                        >
                            <span class="upcoming-task-date">
                                <strong>
                                    <?= e(date('d', strtotime($upcomingTask['due_date']))) ?>
                                </strong>

                                <small>
                                    <?= e(date('M', strtotime($upcomingTask['due_date']))) ?>
                                </small>
                            </span>

                            <span class="upcoming-task-info">
                                <strong>
                                    <?= e($upcomingTask['title']) ?>
                                </strong>

                                <small>
                                    <?= e($deadlineText) ?>
                                    ·
                                    <?= e(ucfirst($upcomingTask['priority'])) ?> priority
                                </small>
                            </span>

                            <i class="bi bi-chevron-right"></i>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<section id="task-list">
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3">
        <div>
            <span class="dashboard-panel-eyebrow">
                Task list
            </span>

            <h2 class="h4 fw-bold mb-0">
                Your tasks
            </h2>
        </div>

        <span class="text-secondary small">
            <?= count($tasks) ?>
            <?= count($tasks) === 1 ? 'task' : 'tasks' ?> displayed
        </span>
    </div>

    <?php if (!$tasks): ?>
        <div class="empty-state p-5 text-center">
            <div class="empty-state-icon">
                <i class="bi bi-clipboard-check"></i>
            </div>

            <h2 class="h4 fw-bold">
                No tasks found
            </h2>

            <p class="text-secondary">
                Create your first task or change the current filters.
            </p>

            <a href="task-create.php" class="btn btn-primary">
                <i class="bi bi-plus-lg me-2"></i>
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
                    <article class="card task-card h-100">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                                <span class="badge task-status-badge text-bg-<?= e($statusColor) ?>">
                                    <?= e($statusText) ?>
                                </span>

                                <span class="badge task-priority-badge text-bg-<?= e($priorityColor) ?>">
                                    <?= e($priorityText) ?>
                                </span>
                            </div>

                            <h3 class="h5 task-title mb-2">
                                <?= e($task['title']) ?>
                            </h3>

                            <?php if (!empty($task['description'])): ?>
                                <p class="task-description flex-grow-1">
                                    <?= nl2br(e($task['description'])) ?>
                                </p>
                            <?php else: ?>
                                <p class="task-description flex-grow-1 fst-italic">
                                    No description.
                                </p>
                            <?php endif; ?>

                            <div class="task-meta">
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

                            <div class="task-actions">
                                <a
                                    href="task-edit.php?id=<?= (int) $task['id'] ?>"
                                    class="btn btn-outline-dark btn-sm"
                                >
                                    <i class="bi bi-pencil me-1"></i>
                                    Edit
                                </a>

                                <form method="post" action="task-delete.php">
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
                                        class="btn btn-outline-danger btn-sm"
                                        data-confirm="Delete this task?"
                                    >
                                        <i class="bi bi-trash me-1"></i>
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>