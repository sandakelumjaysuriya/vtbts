<?php use App\Core\View; $v = $vehicle; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h3 class="mb-0"><i class="bi bi-truck"></i> <?= $v ? 'Edit vehicle' : 'Add vehicle' ?></h3>
  <a href="/vehicles" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Back</a>
</div>

<?php if (!empty($err)): ?><div class="alert alert-danger"><?= View::e($err) ?></div><?php endif; ?>

<div class="card" style="max-width:720px">
  <div class="card-body">
    <form method="post">
      <input type="hidden" name="csrf" value="<?= View::e(View::csrf()) ?>">
      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label">Reg No *</label>
          <input name="reg_no" class="form-control" required value="<?= View::e($v['reg_no'] ?? ($_POST['reg_no'] ?? '')) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Make *</label>
          <input name="make" class="form-control" required value="<?= View::e($v['make'] ?? ($_POST['make'] ?? '')) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Model *</label>
          <input name="model" class="form-control" required value="<?= View::e($v['model'] ?? ($_POST['model'] ?? '')) ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">Year *</label>
          <input name="year" type="number" class="form-control" required min="1980" max="2100"
                 value="<?= View::e((string)($v['year'] ?? ($_POST['year'] ?? date('Y')))) ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">Type *</label>
          <select name="type" class="form-select">
            <?php foreach (['Car','Van','SUV','Truck','Bus','Bike'] as $t): ?>
              <option <?= ($v['type'] ?? '')===$t?'selected':''?>><?= $t ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Status *</label>
          <select name="status" class="form-select">
            <?php foreach (['Available','In Use','In Service','Out of Service'] as $s): ?>
              <option <?= ($v['status'] ?? 'Available')===$s?'selected':''?>><?= $s ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Odometer (km)</label>
          <input name="current_odometer" type="number" class="form-control" min="0"
                 value="<?= View::e((string)($v['current_odometer'] ?? 0)) ?>">
        </div>
      </div>
      <hr>
      <button class="btn btn-primary"><i class="bi bi-check-circle"></i> <?= $v ? 'Save changes' : 'Create vehicle' ?></button>
      <a href="/vehicles" class="btn btn-outline-secondary">Cancel</a>
    </form>
  </div>
</div>
