<?php use App\Core\View; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h3 class="mb-0">Driver Dashboard</h3>
    <div class="text-muted small">Hello <?= View::e($_user['name']) ?>
    <?php if ($driver): ?>· Licence <code><?= View::e($driver['license_no']) ?></code> (expires <?= View::fmtDate($driver['license_expiry']) ?>)<?php endif; ?></div>
  </div>
  <a href="/trip_log" class="btn btn-primary"><i class="bi bi-journal-text"></i> Submit trip log</a>
</div>

<?php if (!$driver): ?>
  <div class="alert alert-warning">Your user is registered as a Driver but no driver profile (licence) has been linked by an administrator yet. Ask the admin to create one for you.</div>
<?php endif; ?>

<div class="row g-3 mb-4">
  <div class="col-md-4"><div class="card kpi-card kpi-info"><div class="card-body">
    <div class="kpi-label">Active trips</div><div class="kpi-value"><?= $activeCount ?></div>
    <small class="text-muted">Assigned or in progress</small>
  </div></div></div>
  <div class="col-md-4"><div class="card kpi-card kpi-ok"><div class="card-body">
    <div class="kpi-label">Completed</div><div class="kpi-value"><?= $completed ?></div>
    <small class="text-muted">All-time</small>
  </div></div></div>
  <div class="col-md-4"><div class="card kpi-card"><div class="card-body">
    <div class="kpi-label">Status</div><div class="kpi-value" style="font-size:1.3rem"><?= View::e($driver['availability'] ?? 'N/A') ?></div>
    <small class="text-muted">Set by admin</small>
  </div></div></div>
</div>

<div class="card">
  <div class="card-header"><i class="bi bi-list-task"></i> My assignments</div>
  <div class="table-responsive">
    <table class="table table-sm table-hover mb-0 align-middle">
      <thead><tr><th>ID</th><th>Vehicle</th><th>Requester</th><th>Trip window</th><th>Destination</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php if (!$assignments): ?>
        <tr><td colspan="7" class="text-center text-muted py-4">No assignments yet.</td></tr>
      <?php endif; ?>
      <?php foreach ($assignments as $b): ?>
        <tr>
          <td>#<?= (int)$b['booking_id'] ?></td>
          <td><?= View::e($b['reg_no']) ?><div class="small text-muted"><?= View::e($b['make'].' '.$b['model']) ?></div></td>
          <td><?= View::e($b['requester_name']) ?></td>
          <td class="small"><?= View::fmtDt($b['start_dt']) ?><br>→ <?= View::fmtDt($b['end_dt']) ?></td>
          <td><?= View::e($b['destination']) ?></td>
          <td><?= View::badge($b['status']) ?></td>
          <td>
            <?php if ($b['status'] === 'Driver Assigned'): ?>
              <form method="post" action="/bookings/<?= (int)$b['booking_id'] ?>/start" class="d-inline">
                <input type="hidden" name="csrf" value="<?= View::e(View::csrf()) ?>">
                <button class="btn btn-sm btn-success"><i class="bi bi-play-fill"></i> Start</button>
              </form>
            <?php elseif ($b['status'] === 'In Progress'): ?>
              <a href="/bookings/<?= (int)$b['booking_id'] ?>/log" class="btn btn-sm btn-primary"><i class="bi bi-journal-plus"></i> Log</a>
            <?php else: ?>
              <a href="/bookings/<?= (int)$b['booking_id'] ?>" class="btn btn-sm btn-outline-secondary">View</a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
