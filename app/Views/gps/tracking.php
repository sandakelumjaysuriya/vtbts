<?php use App\Core\View; ?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h3 class="mb-0"><i class="bi bi-geo-alt"></i> Live tracking</h3>
    <div class="text-muted small">X2150 GSM trackers · <?= number_format($todayPts) ?> points today / <?= number_format($totalPts) ?> all-time</div>
  </div>
  <div class="d-flex gap-2">
    <span class="badge bg-light text-dark align-self-center">Auto-refresh every 15 s</span>
    <a href="#devicesCard" class="btn btn-sm btn-outline-primary"><i class="bi bi-router"></i> Devices</a>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-8"><div id="map"></div></div>
  <div class="col-lg-4">
    <div class="card h-100">
      <div class="card-header">Latest fix per device</div>
      <ul class="list-group list-group-flush" id="posList">
        <?php foreach ($latest as $p): ?>
          <li class="list-group-item">
            <div class="d-flex justify-content-between align-items-start">
              <div>
                <div class="fw-semibold">
                  <span class="status-dot <?= (int)$p['speed_kmh']>2?'on':((strtotime($p['gps_ts'])>time()-600)?'idle':'off') ?>"></span>
                  <?= View::e($p['reg_no'] ?? '[unmapped]') ?>
                </div>
                <small class="text-muted">
                  <code><?= View::e($p['mac_id']) ?></code> ·
                  <?= number_format((float)$p['speed_kmh'],1) ?> km/h · <?= (int)$p['direction_deg'] ?>°
                </small>
              </div>
              <small class="text-muted"><?= View::fmtDt($p['gps_ts']) ?></small>
            </div>
            <div class="small mt-1">
              <code><?= number_format((float)$p['lat'],5) ?>, <?= number_format((float)$p['lon'],5) ?></code>
              <a target="_blank" class="ms-2" href="https://www.openstreetmap.org/?mlat=<?= (float)$p['lat'] ?>&mlon=<?= (float)$p['lon'] ?>&zoom=16">open</a>
            </div>
          </li>
        <?php endforeach; ?>
        <?php if (!$latest): ?>
          <li class="list-group-item text-center text-muted py-4">No GPS data received yet.<br>POST a payload to <code>/gps</code> to see it here.</li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</div>

<div class="card mb-3" id="devicesCard">
  <div class="card-header">Registered devices</div>
  <div class="table-responsive">
    <table class="table table-sm mb-0 align-middle">
      <thead class="table-light"><tr><th>MAC ID</th><th>Label</th><th>Vehicle</th><th>Last seen</th><th>Active</th></tr></thead>
      <tbody>
        <?php foreach ($devices as $d): ?>
          <tr>
            <td><code><?= View::e($d['mac_id']) ?></code></td>
            <td><?= View::e($d['label']) ?></td>
            <td><?= View::e($d['reg_no'] ?? '—') ?></td>
            <td class="small"><?= $d['last_seen_at'] ? View::fmtDt($d['last_seen_at']) : '—' ?></td>
            <td><?= $d['active'] ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-secondary">No</span>' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card">
  <div class="card-header">How to push GPS data (X2150)</div>
  <div class="card-body small">
    <p>The GSM module can push JSON with a standard HTTP <strong>POST</strong>, or (for GET-only modules) with <strong>GET</strong> and a URL-encoded <code>payload</code> parameter.</p>
<pre class="bg-light p-3 border rounded"># POST (preferred)
curl -X POST http://<?= View::e($_SERVER['HTTP_HOST'] ?? '13.140.160.138:3011') ?>/gps \
     -H 'Content-Type: application/json' \
     -d '{"id":"009BFEC1","ts":1786616856,"data":[{"ts":1786616810,"la":6.82924,"lo":79.96832,"spd":0,"dir":0}]}'

# GET fallback (for simple GSM AT-command senders)
curl "http://<?= View::e($_SERVER['HTTP_HOST'] ?? '13.140.160.138:3011') ?>/gps?payload=%7B%22id%22%3A%22009BFEC1%22%2C%22ts%22%3A1786616856%2C%22data%22%3A%5B%5D%7D"</pre>
    <p class="mb-0">Response is JSON: <code>{"status":"ok","device":"009BFEC1","accepted":1,"rejected":0,"batches":1}</code>. Unknown device IDs return 404.</p>
  </div>
</div>

<script>
(function () {
  var points = <?= json_encode(array_map(function($p){
      return [
          'lat'  => (float)$p['lat'],
          'lon'  => (float)$p['lon'],
          'reg'  => $p['reg_no'] ?? '[unmapped]',
          'mac'  => $p['mac_id'],
          'spd'  => (float)$p['speed_kmh'],
          'ts'   => $p['gps_ts'],
      ];
  }, $latest), JSON_UNESCAPED_SLASHES) ?>;

  var center = points.length
      ? [points[0].lat, points[0].lon]
      : [6.9271, 79.8612];  // Colombo

  var map = L.map('map').setView(center, points.length ? 12 : 10);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; OpenStreetMap contributors'
  }).addTo(map);

  var markers = [];
  function render(pts) {
    markers.forEach(function (m) { map.removeLayer(m); });
    markers = [];
    pts.forEach(function (p) {
      var m = L.marker([p.lat, p.lon]).addTo(map);
      m.bindPopup('<strong>' + p.reg + '</strong><br>' + p.mac + '<br>' + p.spd.toFixed(1) + ' km/h<br>' + p.ts);
      markers.push(m);
    });
    if (pts.length) {
      map.fitBounds(markers.map(function(m){ return m.getLatLng(); }), { padding: [40, 40], maxZoom: 14 });
    }
  }
  render(points);

  // Poll every 15 s
  setInterval(function () {
    fetch('/api/positions').then(r => r.json()).then(function (data) {
      var pts = (data.positions || []).map(function (p) {
        return { lat: +p.lat, lon: +p.lon, reg: p.reg_no || '[unmapped]', mac: p.mac_id, spd: +p.speed_kmh, ts: p.gps_ts };
      });
      render(pts);
    }).catch(function(){});
  }, 15000);
})();
</script>
