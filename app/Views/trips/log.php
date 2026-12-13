<?php use App\Core\View; use App\Models\Vehicle; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h3 class="mb-0"><i class="bi bi-journal-text"></i> Trip log</h3>
  <a href="/assignments" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Back</a>
</div>

<?php if (!empty($err)): ?><div class="alert alert-danger"><?= View::e($err) ?></div><?php endif; ?>

<?php if (!$active): ?>
  <div class="alert alert-info">You have no trips in progress. Start a trip from <a href="/assignments">My Assignments</a> first.</div>
<?php else: ?>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">Active trip</div>
      <ul class="list-group list-group-flush">
        <?php foreach ($active as $a): ?>
          <li class="list-group-item d-flex justify-content-between align-items-center <?= ($booking && (int)$a['booking_id']===(int)$booking['booking_id'])?'bg-light':'' ?>">
            <div>
              <div class="fw-semibold">#<?= (int)$a['booking_id'] ?> — <?= View::e($a['reg_no']) ?></div>
              <small class="text-muted"><?= View::fmtDt($a['start_dt']) ?></small>
            </div>
            <a href="/trip_log?booking_id=<?= (int)$a['booking_id'] ?>" class="btn btn-sm btn-outline-primary">Select</a>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>

  <div class="col-lg-8">
    <?php if ($booking): $veh = Vehicle::find((int)$booking['vehicle_id']); ?>
      <div class="card">
        <div class="card-header">Submit log — Booking #<?= (int)$booking['booking_id'] ?></div>
        <div class="card-body">
          <div class="small text-muted mb-3">
            <?= View::e($booking['reg_no']) ?> · <?= View::e($booking['destination']) ?><br>
            Current vehicle odometer: <strong><?= number_format((int)$veh['current_odometer']) ?> km</strong>
          </div>
          <form method="post">
            <input type="hidden" name="csrf" value="<?= View::e(View::csrf()) ?>">
            <input type="hidden" name="action" value="submit">
            <input type="hidden" name="booking_id" value="<?= (int)$booking['booking_id'] ?>">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">Start odometer *</label>
                <input name="start_odometer" type="number" class="form-control" required min="<?= (int)$veh['current_odometer'] ?>"
                       value="<?= View::e((string)($_POST['start_odometer'] ?? $veh['current_odometer'])) ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label">End odometer *</label>
                <input name="end_odometer" type="number" class="form-control" required min="1"
                       value="<?= View::e((string)($_POST['end_odometer'] ?? '')) ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label">Fuel used (L)</label>
                <input name="fuel_litres" type="number" step="0.01" class="form-control" min="0"
                       value="<?= View::e((string)($_POST['fuel_litres'] ?? '0')) ?>">
              </div>
              <div class="col-12">
                <label class="form-label">Notes</label>
                <textarea name="notes" rows="3" class="form-control"><?= View::e($_POST['notes'] ?? '') ?></textarea>
              </div>
            </div>
            <hr>
            <button class="btn btn-primary"><i class="bi bi-check-circle"></i> Submit log</button>
          </form>
        </div>
      </div>
    <?php else: ?>
      <div class="alert alert-info">Pick a trip from the list on the left.</div>
    <?php endif; ?>
  </div>
</div>

<?php endif; ?>
