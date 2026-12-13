</main>
<footer class="footer-vtbts bg-white border-top mt-4 py-3">
  <div class="container-fluid container-xl d-flex flex-wrap justify-content-between align-items-center small text-muted">
    <div>&copy; <?= date('Y') ?> <?= \App\Core\View::e($_app['name']) ?> — MIT4301 Independent Study</div>
    <div><?= \App\Core\View::e($_app['owner']) ?></div>
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="/assets/js/app.js"></script>
</body>
</html>
