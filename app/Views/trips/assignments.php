<?php use App\Core\View; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h3 class="mb-0"><i class="bi bi-list-task"></i> My assignments</h3>
  <a href="/trip_log" class="btn btn-primary"><i class="bi bi-journal-text"></i> Trip log</a>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light"><tr><th>#</th><th>Vehicle</th><th>Requester</th><th>Window</th><th>Destination</th><th>Status</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($assignments as $b): ?>
          <tr>
            <td>#<?= (int)$b['booking_id'] ?></td>
            <td><?= View::e($b['reg_no']) ?></td>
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
        <?php if (!$assignments): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">No assignments yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
