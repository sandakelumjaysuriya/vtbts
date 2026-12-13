<?php use App\Core\View; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h3 class="mb-0"><i class="bi bi-bar-chart"></i> Reports</h3>
  <form class="d-flex gap-2" method="get">
    <select name="days" class="form-select form-select-sm">
      <?php foreach ([7,14,30,60,90,180,365] as $d): ?>
        <option value="<?= $d ?>" <?= $days===$d?'selected':'' ?>>Last <?= $d ?> days</option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-sm btn-primary">Apply</button>
    <a href="/reports/utilisation.csv?days=<?= $days ?>" class="btn btn-sm btn-outline-success"><i class="bi bi-download"></i> CSV</a>
  </form>
</div>

<div class="card mb-3">
  <div class="card-header">Utilisation — km per vehicle (last <?= $days ?> days)</div>
  <div class="card-body">
    <?php $max = max(1, max(array_map(fn($r) => (int)$r['km'], $util))); ?>
    <div class="bar-chart">
      <?php foreach ($util as $r): $h = (int)round(((int)$r['km']/$max)*95); if ($h<2) $h=2; ?>
        <div class="bar" style="height: <?= $h ?>%" title="<?= View::e($r['reg_no']) ?>: <?= number_format((int)$r['km']) ?> km">
          <div class="bar-value"><?= (int)$r['km'] ? number_format((int)$r['km']) : '0' ?></div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="bar-chart-labels">
      <?php foreach ($util as $r): ?>
        <div><?= View::e($r['reg_no']) ?></div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-md-6">
    <div class="card">
      <div class="card-header">Bookings by status</div>
      <ul class="list-group list-group-flush">
        <?php foreach ($byStatus as $r): ?>
          <li class="list-group-item d-flex justify-content-between align-items-center">
            <?= View::badge($r['status']) ?>
            <span class="fw-semibold"><?= (int)$r['c'] ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card">
      <div class="card-header">Vehicles by type</div>
      <ul class="list-group list-group-flush">
        <?php foreach ($byType as $r): ?>
          <li class="list-group-item d-flex justify-content-between align-items-center">
            <span><i class="bi bi-truck"></i> <?= View::e($r['type']) ?></span>
            <span class="fw-semibold"><?= (int)$r['c'] ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
  <div class="col-12">
    <div class="card">
      <div class="card-header">Lifetime maintenance cost by vehicle (LKR)</div>
      <div class="table-responsive">
        <table class="table table-sm mb-0">
          <thead class="table-light"><tr><th>Vehicle</th><th class="text-end">Total spent</th></tr></thead>
          <tbody>
            <?php foreach ($maintCost as $r): ?>
              <tr>
                <td><code><?= View::e($r['reg_no']) ?></code></td>
                <td class="text-end"><?= number_format((float)$r['cost'], 2) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
