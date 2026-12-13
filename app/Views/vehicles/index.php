<?php use App\Core\View; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h3 class="mb-0"><i class="bi bi-truck"></i> Vehicles</h3>
  <a href="/vehicles/new" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Add vehicle</a>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr><th>Reg No</th><th>Make / Model</th><th>Year</th><th>Type</th><th>Odometer</th><th>Status</th><th></th></tr>
      </thead>
      <tbody>
      <?php foreach ($vehicles as $v): ?>
        <tr>
          <td><code class="fs-6"><?= View::e($v['reg_no']) ?></code></td>
          <td><?= View::e($v['make'].' '.$v['model']) ?></td>
          <td><?= (int)$v['year'] ?></td>
          <td><?= View::e($v['type']) ?></td>
          <td><?= number_format((int)$v['current_odometer']) ?> km</td>
          <td><?= View::badge($v['status']) ?></td>
          <td class="text-end">
            <a href="/vehicles/<?= (int)$v['vehicle_id'] ?>/edit" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
            <form method="post" action="/vehicles/<?= (int)$v['vehicle_id'] ?>/delete" class="d-inline"
                  onsubmit="return confirm('Delete vehicle <?= View::e($v['reg_no']) ?>?');">
              <input type="hidden" name="csrf" value="<?= View::e(View::csrf()) ?>">
              <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$vehicles): ?>
        <tr><td colspan="7" class="text-center text-muted py-4">No vehicles yet.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
