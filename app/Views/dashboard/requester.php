<?php use App\Core\View; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h3 class="mb-0">My bookings</h3>
    <div class="text-muted small">Welcome, <?= View::e($_user['name']) ?>.</div>
  </div>
  <a href="/bookings/new" class="btn btn-primary"><i class="bi bi-plus-circle"></i> New booking</a>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-4"><div class="card kpi-card kpi-warn"><div class="card-body">
    <div class="kpi-label">Pending</div><div class="kpi-value"><?= $pending ?></div>
    <small class="text-muted">Awaiting approval</small>
  </div></div></div>
  <div class="col-md-4"><div class="card kpi-card kpi-info"><div class="card-body">
    <div class="kpi-label">Scheduled</div><div class="kpi-value"><?= $approved ?></div>
    <small class="text-muted">Approved / in progress</small>
  </div></div></div>
  <div class="col-md-4"><div class="card kpi-card kpi-ok"><div class="card-body">
    <div class="kpi-label">Completed</div><div class="kpi-value"><?= $completed ?></div>
    <small class="text-muted">All-time</small>
  </div></div></div>
</div>

<div class="card">
  <div class="card-header"><i class="bi bi-calendar-check"></i> My requests</div>
  <div class="table-responsive">
    <table class="table table-sm table-hover mb-0 align-middle">
      <thead><tr><th>ID</th><th>Vehicle</th><th>Window</th><th>Destination</th><th>Purpose</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php if (!$mine): ?>
        <tr><td colspan="7" class="text-center text-muted py-4">No bookings yet. <a href="/bookings/new">Submit one</a>.</td></tr>
      <?php endif; ?>
      <?php foreach ($mine as $b): ?>
        <tr>
          <td>#<?= (int)$b['booking_id'] ?></td>
          <td><?= View::e($b['reg_no']) ?><div class="small text-muted"><?= View::e($b['make'].' '.$b['model']) ?></div></td>
          <td class="small"><?= View::fmtDt($b['start_dt']) ?><br>→ <?= View::fmtDt($b['end_dt']) ?></td>
          <td><?= View::e($b['destination']) ?></td>
          <td class="small text-muted"><?= View::e($b['purpose']) ?></td>
          <td><?= View::badge($b['status']) ?></td>
          <td><a href="/bookings/<?= (int)$b['booking_id'] ?>" class="btn btn-sm btn-outline-primary">View</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
