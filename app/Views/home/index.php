<?php use App\Core\View; ?>
<section class="hero-vtbts mb-4">
  <div class="row align-items-center">
    <div class="col-lg-8">
      <h1 class="display-5 mb-3">Vehicle / Transport Booking &amp; Tracking System</h1>
      <p class="lead mb-4">A role-based web application that manages shared organisational vehicles, driver assignments,
         trip logs, maintenance schedules, and live GPS tracking from IoT trackers — all from a single platform.</p>
      <div class="d-flex gap-2 flex-wrap">
        <?php if ($_user): ?>
          <a href="/dashboard" class="btn btn-light fw-semibold"><i class="bi bi-speedometer2"></i> Open Dashboard</a>
        <?php else: ?>
          <a href="/login" class="btn btn-light fw-semibold"><i class="bi bi-box-arrow-in-right"></i> Sign in</a>
          <a href="/register" class="btn btn-outline-light"><i class="bi bi-person-plus"></i> Register</a>
        <?php endif; ?>
        <a href="/about" class="btn btn-outline-light"><i class="bi bi-info-circle"></i> About the project</a>
      </div>
    </div>
    <div class="col-lg-4 text-center d-none d-lg-block">
      <i class="bi bi-truck-front-fill" style="font-size: 9rem; color: rgba(255,255,255,.9);"></i>
    </div>
  </div>
</section>

<section class="mb-4">
  <div class="row g-3">
    <?php
    $feats = [
      ['bi-calendar-plus',  'Conflict-free booking',  'Submit a booking in seconds. The server rejects any window that overlaps an approved trip on the same vehicle.'],
      ['bi-person-badge',   'Driver assignment',      'Administrators assign drivers whose licence is valid for the trip window; the driver gets an in-app notification.'],
      ['bi-journal-text',   'Append-only trip log',   'Drivers submit odometer, fuel and notes at the end of each trip. Logs are immutable for audit.'],
      ['bi-wrench-adjustable','Maintenance alerts',   'Services are tracked by date OR mileage; the dashboard flags anything that is due or overdue.'],
      ['bi-geo-alt',        'Live GPS tracking',      'X2150 GSM trackers push JSON to <code>/gps</code>; the admin sees the latest position for every fitted vehicle.'],
      ['bi-bar-chart',      'Utilisation reports',    'Weekly km-per-vehicle chart plus CSV export of trip history for fleet decisions.'],
    ];
    foreach ($feats as [$i,$t,$d]): ?>
      <div class="col-md-6 col-lg-4">
        <div class="card h-100">
          <div class="card-body">
            <div class="feature-icon mb-2"><i class="bi <?= $i ?>"></i></div>
            <h6 class="fw-semibold mb-1"><?= $t ?></h6>
            <p class="small text-muted mb-0"><?= $d ?></p>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>
