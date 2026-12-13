<?php
use App\Core\View;
use App\Models\User;
$pageTitle = $pageTitle ?? ($_app['name'] ?? 'VTBTS');
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= View::e($pageTitle) ?> — <?= View::e($_app['short']) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="/assets/css/app.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
  <div class="container-fluid container-xl">
    <a class="navbar-brand d-flex align-items-center gap-2" href="/">
      <i class="bi bi-truck-front-fill"></i>
      <span class="fw-semibold"><?= View::e($_app['short']) ?></span>
      <span class="d-none d-md-inline text-white-50 small">Vehicle Booking &amp; Tracking</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navMain">
      <ul class="navbar-nav me-auto">
        <?php if ($_user): ?>
          <li class="nav-item"><a class="nav-link" href="/dashboard"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
          <?php if (in_array($_user['role'], ['Requester','Administrator'])): ?>
            <li class="nav-item"><a class="nav-link" href="/bookings<?= $_user['role']==='Requester' ? '/mine' : '' ?>"><i class="bi bi-calendar-check"></i> Bookings</a></li>
            <li class="nav-item"><a class="nav-link" href="/bookings/new"><i class="bi bi-plus-circle"></i> New&nbsp;Booking</a></li>
          <?php endif; ?>
          <?php if ($_user['role'] === 'Driver'): ?>
            <li class="nav-item"><a class="nav-link" href="/assignments"><i class="bi bi-list-task"></i> My&nbsp;Assignments</a></li>
            <li class="nav-item"><a class="nav-link" href="/trip_log"><i class="bi bi-journal-text"></i> Trip&nbsp;Log</a></li>
          <?php endif; ?>
          <?php if ($_user['role'] === 'Administrator'): ?>
            <li class="nav-item"><a class="nav-link" href="/vehicles"><i class="bi bi-truck"></i> Vehicles</a></li>
            <li class="nav-item"><a class="nav-link" href="/drivers"><i class="bi bi-person-badge"></i> Drivers</a></li>
            <li class="nav-item"><a class="nav-link" href="/maintenance"><i class="bi bi-wrench-adjustable"></i> Maintenance</a></li>
            <li class="nav-item"><a class="nav-link" href="/reports"><i class="bi bi-bar-chart"></i> Reports</a></li>
            <li class="nav-item"><a class="nav-link" href="/tracking"><i class="bi bi-geo-alt"></i> Live&nbsp;Tracking</a></li>
          <?php endif; ?>
        <?php endif; ?>
        <li class="nav-item"><a class="nav-link" href="/about"><i class="bi bi-info-circle"></i> About</a></li>
      </ul>
      <ul class="navbar-nav">
        <?php if ($_user): ?>
          <li class="nav-item">
            <a class="nav-link position-relative" href="/notifications" title="Notifications">
              <i class="bi bi-bell-fill"></i>
              <?php $uc = User::unreadCount((int)$_user['user_id']); if ($uc > 0): ?>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"><?= $uc ?></span>
              <?php endif; ?>
            </a>
          </li>
          <li class="nav-item d-flex align-items-center me-2">
            <span class="navbar-text text-white"><i class="bi bi-person-circle"></i> <?= View::e($_user['name']) ?></span>
            <span class="badge bg-light text-primary ms-2"><?= View::e($_user['role']) ?></span>
          </li>
          <li class="nav-item"><a class="btn btn-sm btn-outline-light" href="/logout"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
        <?php else: ?>
          <li class="nav-item"><a class="btn btn-sm btn-outline-light me-2" href="/login">Sign in</a></li>
          <li class="nav-item"><a class="btn btn-sm btn-light text-primary fw-semibold" href="/register">Register</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<main class="container-fluid container-xl py-4">
<?php foreach (($_flashes ?? []) as $f): ?>
  <div class="alert alert-<?= View::e($f['type']) ?> alert-dismissible fade show" role="alert">
    <?= View::e($f['msg']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endforeach; ?>
