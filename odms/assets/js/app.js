/* ODMS client-side helpers (progressive enhancement; the server re-validates everything) */
document.addEventListener('DOMContentLoaded', function () {

  // 1. Mobile navigation toggle
  var toggle = document.getElementById('navToggle'), nav = document.getElementById('mainNav');
  if (toggle && nav) toggle.addEventListener('click', function () { nav.classList.toggle('open'); });

  // 2. Confirm dialogs for dangerous forms: <form data-confirm="Are you sure?">
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!window.confirm(f.getAttribute('data-confirm'))) e.preventDefault(); });
  });

  // 3. Live table search: <input class="search" data-table="tableId">
  document.querySelectorAll('input.search').forEach(function (box) {
    var table = document.getElementById(box.getAttribute('data-table'));
    if (!table) return;
    box.addEventListener('input', function () {
      var q = box.value.toLowerCase();
      table.querySelectorAll('tbody tr').forEach(function (tr) {
        tr.style.display = tr.textContent.toLowerCase().indexOf(q) === -1 ? 'none' : '';
      });
    });
  });

  // 4. Registration form: instant password feedback
  var pw = document.getElementById('pw'), pw2 = document.getElementById('pw2'), hint = document.getElementById('pwHint');
  function checkPw() {
    if (!pw || !hint) return;
    var v = pw.value, ok = v.length >= 8 && /[A-Za-z]/.test(v) && /\d/.test(v);
    var msg = ok ? 'Password strength: OK' : 'Use at least 8 characters with letters and digits.';
    if (ok && pw2 && pw2.value && pw2.value !== v) { msg = 'Passwords do not match.'; ok = false; }
    hint.textContent = msg; hint.style.color = ok ? '#2e7d32' : '#b7791f';
  }
  if (pw) { pw.addEventListener('input', checkPw); if (pw2) pw2.addEventListener('input', checkPw); }

  // 5. Auto-hide success messages after 5 seconds
  document.querySelectorAll('.alert-success').forEach(function (a) {
    setTimeout(function () { a.style.transition = 'opacity .5s'; a.style.opacity = '0'; setTimeout(function () { a.remove(); }, 600); }, 5000);
  });

  // 6. Prevent double submission
  document.querySelectorAll('form').forEach(function (f) {
    f.addEventListener('submit', function () {
      var b = f.querySelector('button[type=submit], button:not([type])');
      if (b && !f.hasAttribute('data-confirm')) setTimeout(function () { b.disabled = true; }, 0);
    });
  });
});
