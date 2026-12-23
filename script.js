'use strict';

document.addEventListener('DOMContentLoaded', () => {
  document.documentElement.classList.add('js-ready');

  // Confirmation for forms that change or delete data.
  document.querySelectorAll('form').forEach((form) => {
    form.addEventListener('submit', (event) => {
      const message = event.submitter?.dataset?.confirm;
      if (message && !window.confirm(message)) event.preventDefault();
    });
  });

  // Show selected image file name and size.
  document.querySelectorAll('[data-file-input]').forEach((input) => {
    input.addEventListener('change', () => {
      const output = input.closest('label')?.querySelector('[data-file-name]');
      if (!output) return;
      const file = input.files?.[0];
      output.textContent = file ? `${file.name} (${(file.size / 1024).toFixed(0)} KB)` : 'Belum ada gambar dipilih.';
    });
  });

  // Accessible mobile navigation.
  const toggle = document.querySelector('[data-nav-toggle]');
  const nav = document.querySelector('.main-nav');
  if (toggle && nav) {
    toggle.addEventListener('click', () => {
      const expanded = toggle.getAttribute('aria-expanded') === 'true';
      toggle.setAttribute('aria-expanded', String(!expanded));
      nav.classList.toggle('nav-open', !expanded);
      toggle.setAttribute('aria-label', expanded ? 'Buka menu navigasi' : 'Tutup menu navigasi');
    });
    nav.querySelectorAll('a').forEach((link) => {
      link.addEventListener('click', () => {
        nav.classList.remove('nav-open');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('aria-label', 'Buka menu navigasi');
      });
    });
  }
});
