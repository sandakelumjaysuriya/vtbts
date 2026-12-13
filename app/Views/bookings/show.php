<?php use App\Core\View; use App\Models\Driver; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h3 class="mb-0">Booking #<?= (int)$b['booking_id'] ?> <?= View::badge($b['status']) ?></h3>
  <a href="<?= $_user['role']==='Requester'?'/bookings/mine':'/bookings' ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Back</a>
</div>

<div class="row g-3">
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">Trip details</div>
      <div class="card-body">
        <dl class="row mb-0">
          <dt class="col-sm-3">Requester</dt><dd class="col-sm-9"><?= View::e($b['requester_name']) ?> <small class="text-muted">· <?= View::e($b['requester_email']) ?></small></dd>
          <dt class="col-sm-3">Vehicle</dt><dd class="col-sm-9"><code><?= View::e($b['reg_no']) ?></code> — <?= View::e($b['make'].' '.$b['model']) ?></dd>
          <dt class="col-sm-3">Driver</dt><dd class="col-sm-9"><?= View::e(Driver::label($b['driver_id'] ? (int)$b['driver_id'] : null)) ?></dd>
          <dt class="col-sm-3">Start</dt><dd class="col-sm-9"><?= View::fmtDt($b['start_dt']) ?></dd>
          <dt class="col-sm-3">End</dt><dd class="col-sm-9"><?= View::fmtDt($b['end_dt']) ?></dd>
          <dt class="col-sm-3">Destination</dt><dd class="col-sm-9"><?= View::e($b['destination']) ?></dd>
          <dt class="col-sm-3">Purpose</dt><dd class="col-sm-9"><?= View::e($b['purpose']) ?></dd>
          <?php if ($b['status']==='Rejected' && $b['rejection_reason']): ?>
            <dt class="col-sm-3 text-danger">Reason</dt><dd class="col-sm-9 text-danger"><?= View::e($b['rejection_reason']) ?></dd>
          <?php endif; ?>
          <dt class="col-sm-3">Created</dt><dd class="col-sm-9 small text-muted"><?= View::fmtDt($b['created_at']) ?></dd>
        </dl>
      </div>
    </div>

    <?php if ($tripLog): ?>
      <div class="card mt-3">
        <div class="card-header"><i class="bi bi-journal-text"></i> Trip log</div>
        <div class="card-body">
          <dl class="row mb-0">
            <dt class="col-sm-3">Start odometer</dt><dd class="col-sm-9"><?= number_format((int)$tripLog['start_odometer']) ?> km</dd>
            <dt class="col-sm-3">End odometer</dt><dd class="col-sm-9"><?= number_format((int)$tripLog['end_odometer']) ?> km</dd>
            <dt class="col-sm-3">Distance</dt><dd class="col-sm-9"><strong><?= number_format((int)$tripLog['end_odometer'] - (int)$tripLog['start_odometer']) ?> km</strong></dd>
            <dt class="col-sm-3">Fuel</dt><dd class="col-sm-9"><?= number_format((float)$tripLog['fuel_litres'], 2) ?> L</dd>
            <dt class="col-sm-3">Notes</dt><dd class="col-sm-9"><?= View::e($tripLog['notes'] ?? '—') ?></dd>
            <dt class="col-sm-3">Completed at</dt><dd class="col-sm-9 small text-muted"><?= View::fmtDt($tripLog['completed_at']) ?></dd>
          </dl>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">Actions</div>
      <div class="card-body d-grid gap-2">
        <?php if ($_user['role']==='Administrator' && $b['status']==='Pending Approval'): ?>
          <form method="post" action="/bookings/<?= (int)$b['booking_id'] ?>/approve">
            <input type="hidden" name="csrf" value="<?= View::e(View::csrf()) ?>">
            <button class="btn btn-success w-100"><i class="bi bi-check2-circle"></i> Approve</button>
          </form>
          <form method="post" action="/bookings/<?= (int)$b['booking_id'] ?>/reject">
            <input type="hidden" name="csrf" value="<?= View::e(View::csrf()) ?>">
            <input name="reason" class="form-control form-control-sm mb-2" placeholder="Rejection reason..." required>
            <button class="btn btn-outline-danger w-100"><i class="bi bi-x-circle"></i> Reject</button>
          </form>
        <?php endif; ?>

        <?php if ($_user['role']==='Administrator' && $b['status']==='Approved'): ?>
          <a class="btn btn-primary" href="/bookings/<?= (int)$b['booking_id'] ?>/assign"><i class="bi bi-person-plus"></i> Assign driver</a>
        <?php endif; ?>

        <?php if (in_array($b['status'], ['Pending Approval','Approved','Driver Assigned']) &&
                  ($_user['role']==='Administrator' || (int)$b['requester_id']===(int)$_user['user_id'])): ?>
          <form method="post" action="/bookings/<?= (int)$b['booking_id'] ?>/cancel">
            <input type="hidden" name="csrf" value="<?= View::e(View::csrf()) ?>">
            <button class="btn btn-outline-dark w-100" data-confirm="Cancel this booking?"><i class="bi bi-x"></i> Cancel booking</button>
          </form>
        <?php endif; ?>

        <?php if ($_user['role']==='Driver' && $b['status']==='In Progress'): ?>
          <a class="btn btn-primary" href="/bookings/<?= (int)$b['booking_id'] ?>/log"><i class="bi bi-journal-plus"></i> Submit trip log</a>
        <?php endif; ?>
      </div>
    </div>

    <div class="card mt-3">
      <div class="card-header">Lifecycle</div>
      <div class="card-body">
        <?php $steps = ['Pending Approval','Approved','Driver Assigned','In Progress','Completed']; ?>
        <?php foreach ($steps as $s): ?>
          <div class="timeline-item small">
            <div class="fw-semibold <?= $s === $b['status']?'text-primary':'' ?>"><?= $s ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
