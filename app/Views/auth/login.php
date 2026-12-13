<?php use App\Core\View; ?>
<div class="auth-card card">
  <div class="card-body">
    <div class="text-center mb-3">
      <div class="feature-icon mx-auto mb-2"><i class="bi bi-shield-lock-fill"></i></div>
      <h4 class="mb-0">Sign in to VTBTS</h4>
      <p class="text-muted small mb-0">Vehicle Booking &amp; Tracking System</p>
    </div>

    <?php if (!empty($err)): ?>
      <div class="alert alert-danger py-2 small mb-3"><?= View::e($err) ?></div>
    <?php endif; ?>

    <form method="post" novalidate>
      <input type="hidden" name="csrf" value="<?= View::e(View::csrf()) ?>">
      <div class="mb-3">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" required autofocus
               value="<?= View::e($_POST['email'] ?? '') ?>">
      </div>
      <div class="mb-3">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" required>
      </div>
      <button class="btn btn-primary w-100"><i class="bi bi-box-arrow-in-right"></i> Sign in</button>
    </form>

    <hr>
    <div class="small">
      <div class="fw-semibold mb-1">Demo accounts</div>
      <ul class="mb-0 ps-3">
        <li><code>admin@vtbts.lk</code> / <code>admin123</code> — Administrator</li>
        <li><code>driver@vtbts.lk</code> / <code>driver123</code> — Driver</li>
        <li><code>staff@vtbts.lk</code> / <code>staff123</code> — Requester</li>
      </ul>
    </div>
    <div class="text-center mt-3 small">
      No account? <a href="/register">Register here</a>
    </div>
  </div>
</div>
