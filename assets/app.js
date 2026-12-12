/* WINrekap V1.0 — app.js
   Tema disimpan di Local Storage + konfirmasi reset. */

(function () {
  'use strict';

  var THEMES = ['light', 'dark', 'gaming', 'esports'];
  var STORAGE_KEY = 'winrekap-theme';
  var root = document.documentElement;

  function applyTheme(theme) {
    if (THEMES.indexOf(theme) === -1) {
      theme = 'light';
    }
    root.setAttribute('data-theme', theme);
    document.querySelectorAll('[data-theme-set]').forEach(function (button) {
      button.classList.toggle('active', button.getAttribute('data-theme-set') === theme);
    });
  }

  function savedTheme() {
    try {
      return localStorage.getItem(STORAGE_KEY) || 'light';
    } catch (error) {
      return 'light';
    }
  }

  function saveTheme(theme) {
    try {
      localStorage.setItem(STORAGE_KEY, theme);
    } catch (error) {
      /* Local Storage tidak tersedia: tema tetap berlaku di sesi ini. */
    }
  }

  applyTheme(savedTheme());

  document.querySelectorAll('[data-theme-set]').forEach(function (button) {
    button.addEventListener('click', function () {
      var theme = button.getAttribute('data-theme-set');
      applyTheme(theme);
      saveTheme(theme);
    });
  });

  // Reset ditangani PHP (menghapus data sesi) agar benar-benar bersih.

  // Tampilkan hasil tepat setelah submit berhasil (halaman hasil).
  var result = document.getElementById('hasil');
  if (result && window.location.hash === '#hasil') {
    result.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
})();
