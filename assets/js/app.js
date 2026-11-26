(function () {
  'use strict';
  document.addEventListener('DOMContentLoaded', function () {
    // Mobile menu toggle
    var toggle = document.querySelector('[data-menu-toggle]');
    var sidebar = document.getElementById('sidebar');
    if (toggle && sidebar) toggle.addEventListener('click', function () { sidebar.classList.toggle('open'); });

    // Print buttons
    document.querySelectorAll('[data-print]').forEach(function (b) {
      b.addEventListener('click', function () { window.print(); });
    });

    // Confirm before submitting forms flagged with data-confirm
    document.querySelectorAll('form[data-confirm]').forEach(function (f) {
      f.addEventListener('submit', function (e) {
        if (!window.confirm(f.getAttribute('data-confirm'))) e.preventDefault();
      });
    });

    // Auto-submit filter selects
    document.querySelectorAll('[data-autosubmit]').forEach(function (s) {
      s.addEventListener('change', function () { if (s.form) s.form.submit(); });
    });

    // Money inputs: keep digits, one decimal point; format to 2 decimals on blur
    document.querySelectorAll('[data-money]').forEach(function (inp) {
      inp.addEventListener('input', function () {
        var v = inp.value.replace(/[^0-9.,]/g, '');
        inp.value = v;
      });
      inp.addEventListener('blur', function () {
        var n = parseFloat(inp.value.replace(/,/g, ''));
        if (!isNaN(n)) inp.value = n.toFixed(2);
      });
    });

    // Selecting a package/service fills its target price field from the option's data-price
    document.querySelectorAll('[data-price-target]').forEach(function (sel) {
      sel.addEventListener('change', function () {
        var target = document.getElementById(sel.getAttribute('data-price-target'));
        var opt = sel.options[sel.selectedIndex];
        if (target && opt && opt.hasAttribute('data-price')) target.value = opt.getAttribute('data-price');
      });
    });

    // Forms flagged data-validate: show native errors, and block double submits
    document.querySelectorAll('form[data-validate]').forEach(function (f) {
      f.addEventListener('submit', function (e) {
        if (!f.checkValidity()) { e.preventDefault(); f.reportValidity(); return; }
        var btn = f.querySelector('button[type="submit"], button:not([type])');
        if (btn) setTimeout(function () { btn.disabled = true; }, 0);
      });
    });
  });
})();
