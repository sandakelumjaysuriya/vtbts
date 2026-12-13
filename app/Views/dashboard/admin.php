<?php use App\Core\View; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h3 class="mb-0">Administrator Dashboard</h3>
    <div class="text-muted small">Welcome, <?= View::e($_user['name']) ?>. Here's today's fleet snapshot.</div>
  </div>
  <a href="/bookings/new" class="btn btn-primary"><i class="bi bi-plus-circle"></i> New booking</a>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-md-4 col-lg-2">
    <div class="card kpi-card kpi-info">
      <div class="card-body">
        <div class="kpi-label">Vehicles</div>
        <div class="kpi-value"><?= $vehAvailable ?><small class="text-muted fs-5"> / <?= $vehCount ?></small></div>
        <small class="text-muted">Available / total</small>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-lg-2">
    <div class="card kpi-card kpi-warn">
      <div class="card-body">
        <div class="kpi-label">Pending</div>
        <div class="kpi-value"><?= $pending ?></div>
        <small class="text-muted">Awaiting approval</small>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-lg-2">
    <div class="card kpi-card kpi-danger">
      <div class="card-body">
        <div class="kpi-label">Maintenance</div>
        <div class="kpi-value"><?= $dueMaint ?></div>
        <small class="text-muted">Services due</small>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-lg-2">
    <div class="card kpi-card kpi-ok">
      <div class="card-body">
        <div class="kpi-label">Drivers</div>
        <div class="kpi-value"><?= $driverCount ?></div>
        <small class="text-muted">Registered</small>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-lg-2">
    <div class="card kpi-card kpi-info">
      <div class="card-body">
        <div class="kpi-label">GPS Points</div>
        <div class="kpi-value"><?= $gpsPoints ?></div>
        <small class="text-muted">Received today</small>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-lg-2">
    <div class="card kpi-card">
      <div class="card-body">
        <div class="kpi-label">Today</div>
        <div class="kpi-value" style="font-size:1.3rem"><?= date('d M') ?></div>
        <small class="text-muted"><?= date('l, H:i') ?></small>
      </div>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header d-flex justify-content-between">
        <span><i class="bi bi-calendar-range"></i> Upcoming &amp; active bookings</span>
        <a class="small" href="/bookings">All bookings &rarr;</a>
      </div>
      <div class="table-responsive">
        <table class="table table-sm table-hover mb-0 align-middle">
          <thead><tr><th>ID</th><th>Requester</th><th>Vehicle</th><th>Window</th><th>Status</th><th></th></tr></thead>
          <tbody>
          <?php if (!$upcoming): ?>
            <tr><td colspan="6" class="text-center text-muted py-4">No upcoming trips.</td></tr>
          <?php endif; ?>
          <?php foreach ($upcoming as $b): ?>
            <tr>
              <td>#<?= (int)$b['booking_id'] ?></td>
              <td><?= View::e($b['requester_name']) ?></td>
              <td><?= View::e($b['reg_no']) ?></td>
              <td class="small"><?= View::fmtDt($b['start_dt']) ?> → <?= date('H:i', strtotime($b['end_dt'])) ?></td>
              <td><?= View::badge($b['status']) ?></td>
              <td><a href="/bookings/<?= (int)$b['booking_id'] ?>" class="btn btn-sm btn-outline-primary">Review</a></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card mb-3">
      <div class="card-header d-flex justify-content-between">
        <span><i class="bi bi-exclamation-triangle"></i> Maintenance alerts</span>
        <a class="small" href="/maintenance">Open &rarr;</a>
      </div>
      <ul class="list-group list-group-flush">
        <?php if (!$dueList): ?>
          <li class="list-group-item text-center text-muted py-4">All vehicles up to date.</li>
        <?php endif; ?>
        <?php foreach ($dueList as $m): ?>
          <li class="list-group-item d-flex justify-content-between align-items-center">
            <div>
              <div class="fw-semibold"><?= View::e($m['reg_no']) ?> — <?= View::e($m['type']) ?></div>
              <small class="text-muted">Due <?= View::fmtDate($m['due_date']) ?><?= $m['due_mileage'] ? ' · ' . number_format((int)$m['due_mileage']) . ' km' : '' ?></small>
            </div>
            <?= View::badge($m['status']) ?>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>

    <div class="card">
      <div class="card-header"><i class="bi bi-lightning-charge"></i> Quick actions</div>
      <div class="card-body d-grid gap-2">
        <a href="/bookings?status=Pending+Approval" class="btn btn-outline-primary"><i class="bi bi-inbox"></i> Review pending bookings (<?= $pending ?>)</a>
        <a href="/vehicles" class="btn btn-outline-primary"><i class="bi bi-truck"></i> Manage vehicles</a>
        <a href="/tracking" class="btn btn-outline-primary"><i class="bi bi-geo-alt"></i> Live tracking</a>
        <a href="/reports" class="btn btn-outline-primary"><i class="bi bi-bar-chart"></i> Reports</a>
      </div>
    </div>
  </div>
</div>
