<?php use App\Core\View; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h3 class="mb-0"><i class="bi bi-calendar-plus"></i> New booking</h3>
  <a href="/dashboard" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Back</a>
</div>

<?php if (!empty($err)): ?><div class="alert alert-danger"><?= View::e($err) ?></div><?php endif; ?>

<div class="row">
  <div class="col-lg-8">
    <div class="card">
      <div class="card-body">
        <form method="post">
          <input type="hidden" name="csrf" value="<?= View::e(View::csrf()) ?>">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Vehicle *</label>
              <select name="vehicle_id" class="form-select" required>
                <option value="">— choose a vehicle —</option>
                <?php foreach ($vehicles as $v):
                   if ($v['status']==='Out of Service') continue; ?>
                  <option value="<?= (int)$v['vehicle_id'] ?>" <?= (int)($_POST['vehicle_id'] ?? 0)===(int)$v['vehicle_id']?'selected':'' ?>>
                    <?= View::e("{$v['reg_no']} — {$v['make']} {$v['model']} ({$v['type']})") ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Destination *</label>
              <input name="destination" class="form-control" required value="<?= View::e($_POST['destination'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Start *</label>
              <input name="start_dt" type="datetime-local" class="form-control" required value="<?= View::e($_POST['start_dt'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">End *</label>
              <input name="end_dt" type="datetime-local" class="form-control" required value="<?= View::e($_POST['end_dt'] ?? '') ?>">
            </div>
            <div class="col-12">
              <label class="form-label">Purpose *</label>
              <textarea name="purpose" rows="2" class="form-control" required><?= View::e($_POST['purpose'] ?? '') ?></textarea>
            </div>
          </div>
          <hr>
          <button class="btn btn-primary"><i class="bi bi-check-circle"></i> Submit booking</button>
          <a href="/dashboard" class="btn btn-outline-secondary">Cancel</a>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header"><i class="bi bi-info-circle"></i> How it works</div>
      <div class="card-body small">
        <ol class="ps-3 mb-0">
          <li>Submit the request — the server rejects any window that <strong>overlaps</strong> an approved trip on the same vehicle.</li>
          <li>An administrator approves it and assigns a driver whose licence is valid for the whole window.</li>
          <li>The driver starts the trip and submits an append-only trip log when done.</li>
        </ol>
      </div>
    </div>
  </div>
</div>
