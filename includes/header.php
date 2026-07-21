<?php
$flashes = consume_flashes();
$pageTitle = $pageTitle ?? 'PHP Task Manager';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">

<link
    rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
>
</head>
<body>
<nav class="navbar navbar-expand-lg bg-white border-bottom sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= current_user_id() ? 'dashboard.php' : 'index.php' ?>">
            TaskFlow
        </a>

        <div class="ms-auto d-flex gap-2">
            <?php if (current_user_id()): ?>
                <a class="btn btn-outline-secondary btn-sm" href="dashboard.php">Dashboard</a>
                <a class="btn btn-dark btn-sm" href="logout.php">Logout</a>
            <?php else: ?>
                <a class="btn btn-outline-dark btn-sm" href="login.php">Login</a>
                <a class="btn btn-primary btn-sm" href="register.php">Create account</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<main class="container py-4">
    <?php foreach ($flashes as $flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
            <?= e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>
