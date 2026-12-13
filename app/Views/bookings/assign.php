<?php use App\Core\View; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h3 class="mb-0"><i class="bi bi-person-plus"></i> Assign driver — Booking #<?= (int)$b['booking_id'] ?></h3>
  <a href="/bookings/<?= (int)$b['booking_id'] ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Back</a>
</div>

<?php if (!empty($err)): ?><div class="alert alert-danger"><?= View::e($err) ?></div><?php endif; ?>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">Trip</div>
      <div class="card-body small">
        <div><strong>Vehicle:</strong> <?= View::e($b['reg_no']) ?></div>
        <div><strong>Window:</strong> <?= View::fmtDt($b['start_dt']) ?> → <?= View::fmtDt($b['end_dt']) ?></div>
        <div><strong>Destination:</strong> <?= View::e($b['destination']) ?></div>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">Available drivers (licence valid for the trip window, no overlapping assignment)</div>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= View::e(View::csrf()) ?>">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th></th><th>Driver</th><th>Licence</th><th>Expiry</th></tr></thead>
            <tbody>
              <?php foreach ($drivers as $d): ?>
                <tr>
                  <td><input type="radio" name="driver_id" value="<?= (int)$d['driver_id'] ?>" required></td>
                  <td><?= View::e($d['name']) ?></td>
                  <td><code><?= View::e($d['license_no']) ?></code></td>
                  <td><?= View::fmtDate($d['license_expiry']) ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$drivers): ?>
                <tr><td colspan="4" class="text-center text-muted py-4">No eligible driver is free for this window. Defer or widen the window.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <div class="card-body text-end">
          <a href="/bookings/<?= (int)$b['booking_id'] ?>" class="btn btn-outline-secondary">Cancel</a>
          <button class="btn btn-primary" <?= !$drivers?'disabled':'' ?>><i class="bi bi-check-circle"></i> Assign selected driver</button>
        </div>
      </form>
    </div>
  </div>
</div>
