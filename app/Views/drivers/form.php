<?php use App\Core\View; $d = $driver; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h3 class="mb-0"><?= $d ? 'Edit driver' : 'Add driver profile' ?></h3>
  <a href="/drivers" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Back</a>
</div>

<?php if (!empty($err)): ?><div class="alert alert-danger"><?= View::e($err) ?></div><?php endif; ?>

<div class="card" style="max-width:620px">
  <div class="card-body">
    <form method="post">
      <input type="hidden" name="csrf" value="<?= View::e(View::csrf()) ?>">

      <?php if (!$d): ?>
        <div class="mb-3">
          <label class="form-label">User account *</label>
          <select name="user_id" class="form-select" required>
            <option value="">— choose a Driver-role user —</option>
            <?php foreach ($candidates as $c): ?>
              <option value="<?= (int)$c['user_id'] ?>"><?= View::e($c['name']) ?> — <?= View::e($c['email']) ?></option>
            <?php endforeach; ?>
          </select>
          <div class="form-text">If no users are listed, first create a Driver account on the <a href="/register">registration page</a>.</div>
        </div>
      <?php else: ?>
        <div class="mb-3"><strong><?= View::e($d['name']) ?></strong> <span class="text-muted small">· <?= View::e($d['email']) ?></span></div>
      <?php endif; ?>

      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Licence No *</label>
          <input name="license_no" class="form-control" required value="<?= View::e($d['license_no'] ?? '') ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Licence expiry *</label>
          <input name="license_expiry" type="date" class="form-control" required value="<?= View::e($d['license_expiry'] ?? '') ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Mobile number</label>
          <input name="phone" class="form-control" value="<?= View::e($d['phone'] ?? '') ?>" placeholder="e.g. 0771234567">
        </div>
        <div class="col-md-6">
          <label class="form-label">Availability *</label>
          <select name="availability" class="form-select">
            <?php foreach (['Available','Assigned','On Leave','Inactive'] as $a): ?>
              <option <?= ($d['availability'] ?? 'Available')===$a?'selected':''?>><?= $a ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <hr>
      <button class="btn btn-primary"><i class="bi bi-check-circle"></i> <?= $d ? 'Save changes' : 'Add driver' ?></button>
      <a href="/drivers" class="btn btn-outline-secondary">Cancel</a>
    </form>
  </div>
</div>
