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

// Kolom bukti hanya diminta untuk transfer bank
document.querySelectorAll('select[data-method]').forEach((select) => {
  const field = select.form.querySelector('[data-proof]');
  const toggle = () => {
    const needed = select.value === 'bank_transfer';
    field.hidden = !needed;
    const input = field.querySelector('input');
    input.required = needed;
    input.disabled = !needed;
  };

  select.addEventListener('change', toggle);
  toggle();
});

// Form akun: tampilkan isian sesuai role
document.querySelectorAll('select[data-role]').forEach((select) => {
  const toggle = () => select.form.querySelectorAll('[data-for]').forEach((field) => {
    field.hidden = field.dataset.for !== select.value;
  });

  select.addEventListener('change', toggle);
  toggle();
});

// Form catat pembayaran: kolom nominal hanya untuk "nominal lain"
document.querySelectorAll('select[data-choice]').forEach((select) => {
  const field = select.form.querySelector('[data-custom]');
  const toggle = () => {
    const custom = select.value === 'custom';
    field.hidden = !custom;
    field.querySelector('input').required = custom;
    field.querySelector('input').disabled = !custom;
  };

  select.addEventListener('change', toggle);
  toggle();
});
