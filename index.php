<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (current_user_id()) {
    redirect('dashboard.php');
}

$pageTitle = 'TaskFlow - Simple PHP Task Manager';
require __DIR__ . '/includes/header.php';
?>

<section class="card hero-card p-4 p-md-5 mt-4">
    <div class="row align-items-center g-4">
        <div class="col-lg-7">
            <span class="badge text-bg-primary mb-3">PHP · MySQL · Bootstrap</span>
            <h1 class="display-5 fw-bold mb-3">Manage your daily work without the clutter.</h1>
            <p class="lead text-secondary mb-4">
                A clean task management application with secure authentication, task filters and responsive design.
            </p>
            <div class="d-flex flex-wrap gap-2">
                <a href="register.php" class="btn btn-primary btn-lg">Create free account</a>
                <a href="login.php" class="btn btn-outline-dark btn-lg">Login</a>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="bg-white rounded-4 p-4 border">
                <div class="d-flex justify-content-between mb-3">
                    <strong>Today's tasks</strong>
                    <span class="badge text-bg-light">3 tasks</span>
                </div>
                <div class="border rounded-3 p-3 mb-2">
                    <div class="fw-semibold">Prepare project README</div>
                    <small class="text-secondary">High priority</small>
                </div>
                <div class="border rounded-3 p-3 mb-2">
                    <div class="fw-semibold">Review database schema</div>
                    <small class="text-secondary">In progress</small>
                </div>
                <div class="border rounded-3 p-3">
                    <div class="fw-semibold">Push project to GitHub</div>
                    <small class="text-secondary">To do</small>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
