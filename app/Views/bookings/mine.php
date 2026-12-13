<?php use App\Core\View; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h3 class="mb-0"><i class="bi bi-calendar-check"></i> My bookings</h3>
  <a href="/bookings/new" class="btn btn-primary"><i class="bi bi-plus-circle"></i> New booking</a>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr><th>#</th><th>Vehicle</th><th>Window</th><th>Destination</th><th>Purpose</th><th>Status</th><th></th></tr>
      </thead>
      <tbody>
      <?php if (!$mine): ?>
        <tr><td colspan="7" class="text-center text-muted py-4">No bookings yet.</td></tr>
      <?php endif; ?>
      <?php foreach ($mine as $b): ?>
        <tr>
          <td>#<?= (int)$b['booking_id'] ?></td>
          <td><?= View::e($b['reg_no']) ?></td>
          <td class="small"><?= View::fmtDt($b['start_dt']) ?><br>→ <?= View::fmtDt($b['end_dt']) ?></td>
          <td><?= View::e($b['destination']) ?></td>
          <td class="small text-muted"><?= View::e($b['purpose']) ?></td>
          <td><?= View::badge($b['status']) ?></td>
          <td class="text-end"><a href="/bookings/<?= (int)$b['booking_id'] ?>" class="btn btn-sm btn-outline-primary">Open</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
