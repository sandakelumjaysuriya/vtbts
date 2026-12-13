<?php use App\Core\View; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h3 class="mb-0"><i class="bi bi-wrench-adjustable"></i> Maintenance</h3>
  <a href="/maintenance/new" class="btn btn-primary"><i class="bi bi-plus-circle"></i> New schedule</a>
</div>

<ul class="nav nav-tabs mb-3" role="tablist">
  <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-sched">Schedules &amp; alerts</button></li>
  <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-rec">Service history</button></li>
</ul>

<div class="tab-content">
  <div class="tab-pane fade show active" id="tab-sched">
    <div class="card">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr><th>Vehicle</th><th>Type</th><th>Due date</th><th>Due mileage</th><th>Current km</th><th>Status</th><th></th></tr>
          </thead>
          <tbody>
            <?php foreach ($schedules as $s): ?>
              <tr class="<?= $s['status']==='Due'?'table-warning':'' ?>">
                <td><code><?= View::e($s['reg_no']) ?></code></td>
                <td><?= View::e($s['type']) ?></td>
                <td><?= View::fmtDate($s['due_date']) ?></td>
                <td><?= $s['due_mileage'] ? number_format((int)$s['due_mileage']) . ' km' : '—' ?></td>
                <td><?= number_format((int)$s['current_odometer']) ?> km</td>
                <td><?= View::badge($s['status']) ?></td>
                <td class="text-end">
                  <?php if ($s['status'] !== 'Completed'): ?>
                    <form method="post" action="/maintenance/<?= (int)$s['maint_id'] ?>/done" class="d-inline">
                      <input type="hidden" name="csrf" value="<?= View::e(View::csrf()) ?>">
                      <button class="btn btn-sm btn-outline-success"><i class="bi bi-check2"></i> Mark done</button>
                    </form>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$schedules): ?>
              <tr><td colspan="7" class="text-center text-muted py-4">No schedules yet.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="tab-pane fade" id="tab-rec">
    <div class="card">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr><th>Vehicle</th><th>Service date</th><th>Odometer</th><th>Cost (LKR)</th><th>Vendor</th><th>Notes</th></tr>
          </thead>
          <tbody>
            <?php foreach ($records as $r): ?>
              <tr>
                <td><code><?= View::e($r['reg_no']) ?></code></td>
                <td><?= View::fmtDate($r['service_date']) ?></td>
                <td><?= number_format((int)$r['odometer']) ?> km</td>
                <td><?= number_format((float)$r['cost'], 2) ?></td>
                <td><?= View::e($r['vendor'] ?? '—') ?></td>
                <td class="small text-muted"><?= View::e($r['notes'] ?? '') ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$records): ?>
              <tr><td colspan="6" class="text-center text-muted py-4">No service records yet.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
