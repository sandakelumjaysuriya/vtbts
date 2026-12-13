<?php use App\Core\View; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h3 class="mb-0"><i class="bi bi-wrench"></i> New maintenance schedule</h3>
  <a href="/maintenance" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Back</a>
</div>

<?php if (!empty($err)): ?><div class="alert alert-danger"><?= View::e($err) ?></div><?php endif; ?>

<div class="card" style="max-width:720px">
  <div class="card-body">
    <form method="post">
      <input type="hidden" name="csrf" value="<?= View::e(View::csrf()) ?>">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Vehicle *</label>
          <select name="vehicle_id" class="form-select" required>
            <option value="">— choose —</option>
            <?php foreach ($vehicles as $v): ?>
              <option value="<?= (int)$v['vehicle_id'] ?>"><?= View::e($v['reg_no'] . ' — ' . $v['make'] . ' ' . $v['model']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Service type *</label>
          <input name="type" class="form-control" required placeholder="e.g. Oil change, Brake pads">
        </div>
        <div class="col-md-6">
          <label class="form-label">Due date</label>
          <input name="due_date" type="date" class="form-control">
        </div>
        <div class="col-md-6">
          <label class="form-label">Due mileage (km)</label>
          <input name="due_mileage" type="number" class="form-control" min="0">
        </div>
      </div>
      <div class="form-text mt-2">Provide a due date, a due mileage, or both. The system flags the schedule as <strong>Due</strong> when either threshold is crossed.</div>
      <hr>
      <button class="btn btn-primary"><i class="bi bi-check-circle"></i> Add schedule</button>
      <a href="/maintenance" class="btn btn-outline-secondary">Cancel</a>
    </form>
  </div>
</div>
