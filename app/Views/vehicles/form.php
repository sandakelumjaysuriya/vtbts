<?php
use App\Core\View;
use App\Models\Vehicle;

$v      = $vehicle;          // existing row when editing, null when adding
$old    = $old ?? [];        // values to show: last submitted values, or the database row
$errors = $errors ?? [];

// helpers: value to show, Bootstrap invalid class, and the error message under a field
$val = fn(string $f) => View::e((string)($old[$f] ?? ''));
$cls = fn(string $f) => isset($errors[$f]) ? ' is-invalid' : '';
$msg = fn(string $f) => isset($errors[$f]) ? '<div class="invalid-feedback">' . View::e($errors[$f]) . '</div>' : '';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h3 class="mb-0"><i class="bi bi-truck"></i> <?= $v ? 'Edit vehicle ' . View::e($v['reg_no']) : 'Add vehicle' ?></h3>
  <a href="/vehicles" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Back</a>
</div>

<?php if ($errors): ?>
  <div class="alert alert-danger">
    <i class="bi bi-exclamation-triangle"></i>
    <?= isset($errors['_form']) ? View::e($errors['_form']) : 'Please correct the highlighted fields.' ?>
  </div>
<?php endif; ?>

<div class="card" style="max-width:720px">
  <div class="card-body">
    <form method="post">
      <input type="hidden" name="csrf" value="<?= View::e(View::csrf()) ?>">
      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label">Reg No *</label>
          <input name="reg_no" class="form-control<?= $cls('reg_no') ?>" required maxlength="20"
                 placeholder="CAB-1234" value="<?= $val('reg_no') ?>">
          <?= $msg('reg_no') ?>
        </div>
        <div class="col-md-4">
          <label class="form-label">Make *</label>
          <input name="make" class="form-control<?= $cls('make') ?>" required minlength="2" maxlength="40"
                 value="<?= $val('make') ?>">
          <?= $msg('make') ?>
        </div>
        <div class="col-md-4">
          <label class="form-label">Model *</label>
          <input name="model" class="form-control<?= $cls('model') ?>" required minlength="2" maxlength="40"
                 value="<?= $val('model') ?>">
          <?= $msg('model') ?>
        </div>
        <div class="col-md-3">
          <label class="form-label">Year *</label>
          <input name="year" type="number" class="form-control<?= $cls('year') ?>" required
                 min="1980" max="<?= (int)date('Y') + 1 ?>" value="<?= $val('year') ?>">
          <?= $msg('year') ?>
        </div>
        <div class="col-md-3">
          <label class="form-label">Type *</label>
          <select name="type" class="form-select<?= $cls('type') ?>" required>
            <option value="">Choose…</option>
            <?php foreach (Vehicle::TYPES as $t): ?>
              <option <?= ($old['type'] ?? '') === $t ? 'selected' : '' ?>><?= $t ?></option>
            <?php endforeach; ?>
          </select>
          <?= $msg('type') ?>
        </div>
        <div class="col-md-3">
          <label class="form-label">Status *</label>
          <select name="status" class="form-select<?= $cls('status') ?>">
            <?php foreach (Vehicle::STATUSES as $s): ?>
              <option <?= ($old['status'] ?? 'Available') === $s ? 'selected' : '' ?>><?= $s ?></option>
            <?php endforeach; ?>
          </select>
          <?= $msg('status') ?>
        </div>
        <div class="col-md-3">
          <label class="form-label">Odometer (km)</label>
          <input name="current_odometer" type="number" class="form-control<?= $cls('current_odometer') ?>"
                 min="<?= (int)($v['current_odometer'] ?? 0) ?>" max="2000000" step="1"
                 value="<?= $val('current_odometer') ?>">
          <?= $msg('current_odometer') ?>
        </div>
      </div>
      <hr>
      <button class="btn btn-primary"><i class="bi bi-check-circle"></i> <?= $v ? 'Save changes' : 'Create vehicle' ?></button>
      <a href="/vehicles" class="btn btn-outline-secondary">Cancel</a>
    </form>
  </div>
</div>
