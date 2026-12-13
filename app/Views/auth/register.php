<?php use App\Core\View; ?>
<div class="auth-card card">
  <div class="card-body">
    <div class="text-center mb-3">
      <div class="feature-icon mx-auto mb-2"><i class="bi bi-person-plus-fill"></i></div>
      <h4 class="mb-0">Create your account</h4>
      <p class="text-muted small mb-0">Pick your role to see the matching workflow.</p>
    </div>

    <?php if (!empty($err)): ?>
      <div class="alert alert-danger py-2 small mb-3"><?= View::e($err) ?></div>
    <?php endif; ?>

    <form method="post" novalidate>
      <input type="hidden" name="csrf" value="<?= View::e(View::csrf()) ?>">
      <div class="mb-3">
        <label class="form-label">Full name</label>
        <input type="text" name="name" class="form-control" required value="<?= View::e($_POST['name'] ?? '') ?>">
      </div>
      <div class="row g-2">
        <div class="col-md-7 mb-3">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control" required value="<?= View::e($_POST['email'] ?? '') ?>">
        </div>
        <div class="col-md-5 mb-3">
          <label class="form-label">Phone</label>
          <input type="text" name="phone" class="form-control" value="<?= View::e($_POST['phone'] ?? '') ?>">
        </div>
      </div>
      <div class="mb-3">
        <label class="form-label">Password (min 6 chars)</label>
        <input type="password" name="password" class="form-control" required minlength="6">
      </div>
      <div class="mb-3">
        <label class="form-label">Role</label>
        <select name="role" class="form-select">
          <?php foreach (['Requester','Driver','Administrator'] as $r): ?>
            <option value="<?= $r ?>" <?= ($_POST['role'] ?? '')===$r?'selected':''?>><?= $r ?></option>
          <?php endforeach; ?>
        </select>
        <div class="form-text">Drivers must have their licence recorded by an administrator after sign-up.</div>
      </div>
      <button class="btn btn-primary w-100"><i class="bi bi-check-circle"></i> Create account</button>
    </form>
    <div class="text-center mt-3 small">Already have one? <a href="/login">Sign in</a></div>
  </div>
</div>
