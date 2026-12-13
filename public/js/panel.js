// Menu ponsel
const side = document.getElementById('side');
const burger = document.getElementById('burger');

burger?.addEventListener('click', () => {
  burger.setAttribute('aria-expanded', String(side.classList.toggle('open')));
});

// Konfirmasi sebelum menghapus
document.querySelectorAll('form[data-confirm]').forEach((form) => {
  form.addEventListener('submit', (event) => {
    if (!window.confirm(form.dataset.confirm)) event.preventDefault();
  });
});

// Filter status langsung diterapkan
document.querySelectorAll('[data-autosubmit]').forEach((field) => {
  field.addEventListener('change', () => field.form.submit());
});
