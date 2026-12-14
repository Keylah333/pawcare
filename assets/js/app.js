document.addEventListener('DOMContentLoaded', () => {
  // Auto-dismiss alerts
  setTimeout(() => {
    document.querySelectorAll('.alert-dismissible').forEach(a => {
      try { new bootstrap.Alert(a).close(); } catch(e) {}
    });
  }, 5000);

  // Mobile nav toggle
  const toggle = document.getElementById('mobileToggle');
  const nav = document.getElementById('mobileNav');
  if (toggle && nav) {
    toggle.addEventListener('click', () => nav.classList.toggle('show'));
  }

  // UNIFIED DELETE HANDLER — works on any element with [data-delete-url]
  document.body.addEventListener('click', e => {
    const el = e.target.closest('[data-delete-url]');
    if (!el) return;
    e.preventDefault();
    const url = el.getAttribute('data-delete-url');
    const msg = el.getAttribute('data-delete-msg') || 'Are you sure you want to delete this item? This action cannot be undone.';
    if (confirm(msg)) window.location.href = url;
  });
});