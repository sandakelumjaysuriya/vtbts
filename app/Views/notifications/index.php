<?php use App\Core\View; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h3 class="mb-0"><i class="bi bi-bell"></i> Notifications</h3>
  <form method="post" action="/notifications/read">
    <input type="hidden" name="csrf" value="<?= View::e(View::csrf()) ?>">
    <button class="btn btn-sm btn-outline-primary"><i class="bi bi-check2-all"></i> Mark all read</button>
  </form>
</div>

<div class="card">
  <ul class="list-group list-group-flush">
    <?php foreach ($notifications as $n): ?>
      <li class="list-group-item d-flex justify-content-between align-items-start <?= $n['read_flag']?'':'bg-light' ?>">
        <div>
          <?php $icons = ['approval'=>'bi-check-circle text-success','rejection'=>'bi-x-circle text-danger','assignment'=>'bi-person-check text-primary','maintenance_due'=>'bi-wrench text-warning','trip_logged'=>'bi-journal-check text-primary','system'=>'bi-info-circle text-secondary']; ?>
          <i class="bi <?= $icons[$n['type']] ?? 'bi-bell' ?> me-2"></i>
          <?= View::e($n['message']) ?>
          <?php if (!$n['read_flag']): ?><span class="badge bg-primary ms-2">new</span><?php endif; ?>
        </div>
        <small class="text-muted ms-3"><?= View::fmtDt($n['created_at']) ?></small>
      </li>
    <?php endforeach; ?>
    <?php if (!$notifications): ?>
      <li class="list-group-item text-center text-muted py-4">No notifications.</li>
    <?php endif; ?>
  </ul>
</div>
