<?php use App\Core\View; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h3 class="mb-0"><i class="bi bi-person-badge"></i> Drivers</h3>
  <a href="/drivers/new" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Add driver</a>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr><th>Name</th><th>Email</th><th>Phone</th><th>Licence</th><th>Expiry</th><th>Status</th><th></th></tr>
      </thead>
      <tbody>
        <?php foreach ($drivers as $d): ?>
          <tr>
            <td><?= View::e($d['name']) ?></td>
            <td class="small"><?= View::e($d['email']) ?></td>
            <td><?= View::e($d['phone'] ?? '—') ?></td>
            <td><code><?= View::e($d['license_no']) ?></code></td>
            <td>
              <?php $expired = strtotime($d['license_expiry']) < time(); ?>
              <span class="<?= $expired ? 'text-danger fw-semibold' : '' ?>"><?= View::fmtDate($d['license_expiry']) ?></span>
            </td>
            <td><?= View::badge($d['availability']) ?></td>
            <td class="text-end">
              <a href="/drivers/<?= (int)$d['driver_id'] ?>/edit" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
              <form method="post" action="/drivers/<?= (int)$d['driver_id'] ?>/delete" class="d-inline"
                    onsubmit="return confirm('Delete driver <?= View::e($d['name']) ?>?');">
                <input type="hidden" name="csrf" value="<?= View::e(View::csrf()) ?>">
                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$drivers): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">No drivers registered.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
