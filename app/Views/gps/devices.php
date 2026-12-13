<?php use App\Core\View; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h3 class="mb-0"><i class="bi bi-router"></i> Tracker devices</h3>
  <a href="/tracking" class="btn btn-outline-primary btn-sm"><i class="bi bi-geo-alt"></i> Live map</a>
</div>
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light"><tr><th>MAC</th><th>Vehicle</th><th>Label</th><th>Last seen</th></tr></thead>
      <tbody>
        <?php foreach ($devices as $d): ?>
          <tr>
            <td><code><?= View::e($d['mac_id']) ?></code></td>
            <td><?= View::e($d['reg_no'] ?? '—') ?></td>
            <td><?= View::e($d['label']) ?></td>
            <td class="small"><?= $d['last_seen_at'] ? View::fmtDt($d['last_seen_at']) : '—' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
