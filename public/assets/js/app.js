// VTBTS front-end helpers
(function () {
  // Confirm destructive actions
  document.addEventListener('click', function (e) {
    const el = e.target.closest('[data-confirm]');
    if (el && !confirm(el.getAttribute('data-confirm'))) {
      e.preventDefault();
      e.stopPropagation();
    }
  });

  // Auto-dismiss flash alerts
  setTimeout(() => {
    document.querySelectorAll('.alert.alert-success, .alert.alert-info').forEach(a => {
      if (window.bootstrap) {
        bootstrap.Alert.getOrCreateInstance(a).close();
      }
    });
  }, 5000);
})();
