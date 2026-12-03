<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= isset($title) ? e($title) . ' - ' : '' ?><?= e(APP_NAME) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php if ($loggedIn): ?>
<nav class="navbar navbar-expand-lg navbar-dark bg-success shadow-sm">
  <div class="container">
    <a class="navbar-brand fw-bold" href="<?= BASEURL ?>"><?= e(APP_NAME) ?></a>
    <ul class="navbar-nav me-auto">
      <?php foreach ($navItems as $key => $nav): ?>
        <li class="nav-item">
          <a class="nav-link <?= $current === $key ? 'active' : '' ?>"
             href="<?= $nav['url'] === '' ? BASEURL : BASEURL . '/' . $nav['url'] ?>"><?= e($nav['label']) ?></a>
        </li>
      <?php endforeach; ?>
    </ul>
    <span class="navbar-text text-white me-3">
      <?= e($user['full_name'] ?? '') ?> <span class="badge bg-light text-success"><?= e($user['role'] ?? '') ?></span>
    </span>
    <form action="<?= BASEURL ?>/auth/logout" method="post" class="d-inline">
      <?= csrf_field() ?>
      <button class="btn btn-outline-light btn-sm">Keluar</button>
    </form>
  </div>
</nav>
<?php endif; ?>
<main class="container py-4">
<?php if ($flash): ?>
  <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show">
    <?= e($flash['message']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>