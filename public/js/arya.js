// Menu ponsel
const menu = document.getElementById('menu');
const burger = document.getElementById('burger');

function setMenu(open) {
  menu.classList.toggle('open', open);
  burger.setAttribute('aria-expanded', String(open));
  burger.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
}

burger.addEventListener('click', () => setMenu(!menu.classList.contains('open')));
menu.addEventListener('click', () => setMenu(false));

// Bayangan navbar
const header = document.getElementById('header');
const onScroll = () => header.classList.toggle('scrolled', window.scrollY > 70);
addEventListener('scroll', onScroll, { passive: true });
onScroll();

// Scroll reveal
const reveals = document.querySelectorAll('.reveal');

if ('IntersectionObserver' in window) {
  const observer = new IntersectionObserver((entries) => entries.forEach((entry) => {
    if (entry.isIntersecting) {
      entry.target.classList.add('show');
      observer.unobserve(entry.target);
    }
  }), { threshold: 0.1 });
  reveals.forEach((element) => observer.observe(element));
} else {
  reveals.forEach((element) => element.classList.add('show'));
}

// Slider testimoni
const slides = document.querySelectorAll('.slide');
const dots = document.querySelectorAll('.dots button');

dots.forEach((dot, index) => dot.addEventListener('click', () => {
  slides.forEach((slide, i) => (slide.hidden = i !== index));
  dots.forEach((item, i) => (i === index ? item.setAttribute('aria-current', 'true') : item.removeAttribute('aria-current')));
}));

// Validasi jadwal sebelum dikirim. Server tetap memeriksa ulang.
document.querySelectorAll('form[data-search]').forEach((form) => {
  form.addEventListener('submit', (event) => {
    const start = form.elements.mulai.value;
    const end = form.elements.selesai.value;
    let error = '';

    if (!start || !end) {
      error = 'Pilih tanggal dan jam mulai serta selesai terlebih dahulu.';
    } else if (new Date(start) < new Date(Date.now() - 5 * 60000)) {
      error = 'Jadwal mulai tidak boleh di masa lalu.';
    } else if (new Date(end) <= new Date(start)) {
      error = 'Jadwal selesai harus lebih akhir dari jadwal mulai.';
    }

    if (error) {
      event.preventDefault();
      form.querySelector('.msg').textContent = error;
    }
  });
});

// Halaman detail: ganti mobil
document.getElementById('detail-select')?.addEventListener('change', (event) => {
  window.location.href = event.target.value;
});

// Halaman detail: estimasi biaya (per 24 jam, dibulatkan ke atas)
const estimate = document.getElementById('estimate');

if (estimate) {
  const rupiah = (number) => 'Rp' + number.toLocaleString('id-ID');
  const price = Number(estimate.dataset.price);
  const driverFee = Number(estimate.dataset.driverFee);
  const [start, end, service] = ['ord-start', 'ord-end', 'ord-service'].map((id) => document.getElementById(id));

  const update = () => {
    const withDriver = service.value === 'with_driver';
    const duration = new Date(end.value) - new Date(start.value);
    let lines;

    if (!start.value || !end.value) {
      lines = [`<span>Isi jadwal untuk melihat estimasi</span>`,
        `<strong>${rupiah(price)} / hari${withDriver ? ` + sopir ${rupiah(driverFee)} / hari` : ''}</strong>`];
    } else if (duration <= 0) {
      lines = [`<span>Jadwal selesai harus lebih akhir dari jadwal mulai</span>`, `<strong>-</strong>`];
    } else {
      const days = Math.ceil(duration / 86400000);
      const fee = withDriver ? driverFee * days : 0;
      lines = [`<span>Mobil ${days} hari: ${rupiah(price * days)}</span>`];
      if (withDriver) lines.push(`<span>Sopir ${days} hari: ${rupiah(fee)}</span>`);
      lines.push(`<strong>Estimasi ${rupiah(price * days + fee)}</strong>`);
    }

    estimate.innerHTML = lines.join('');
  };

  [start, end, service].forEach((field) => field.addEventListener('change', update));
  update();
}

// Cegah formulir terkirim dua kali karena tombol ditekan berulang
document.querySelectorAll('form[data-once]').forEach((form) => {
  form.addEventListener('submit', () => {
    form.querySelector('button[type="submit"]').disabled = true;
  });
});
// Tombol "kembali" di browser: aktifkan lagi tombolnya
addEventListener('pageshow', () => document.querySelectorAll('form[data-once] button[type="submit"]').forEach((button) => (button.disabled = false)));

// KTP/SIM hanya diminta untuk lepas kunci
const docs = document.getElementById('ord-docs');

if (docs) {
  const service = document.getElementById('ord-service');
  const toggle = () => {
    const needed = service.value === 'self_drive';
    docs.hidden = !needed;
    docs.querySelectorAll('input[type="file"]').forEach((input) => {
      input.required = needed;
      input.disabled = !needed;
    });
  };

  service.addEventListener('change', toggle);
  toggle();
}

// Kecilkan foto dari kamera (sisi terpanjang 1600px) agar cepat terkirim
document.querySelectorAll('input[type="file"][data-shrink]').forEach((input) => {
  input.addEventListener('change', async () => {
    const file = input.files[0];
    if (!file || file.size < 1024 * 1024 || !window.createImageBitmap) return;

    const button = input.form.querySelector('button[type="submit"]');
    button.disabled = true;

    try {
      const image = await createImageBitmap(file);
      const scale = Math.min(1, 1600 / Math.max(image.width, image.height));
      const canvas = document.createElement('canvas');
      canvas.width = Math.round(image.width * scale);
      canvas.height = Math.round(image.height * scale);
      const context = canvas.getContext('2d');
      context.fillStyle = '#fff'; // PNG transparan tidak menjadi hitam
      context.fillRect(0, 0, canvas.width, canvas.height);
      context.drawImage(image, 0, 0, canvas.width, canvas.height);

      const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.85));
      const transfer = new DataTransfer();
      transfer.items.add(new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }));
      input.files = transfer.files;
    } catch {
      // Gagal mengecilkan: kirim foto asli, server tetap memeriksa ukurannya.
    } finally {
      button.disabled = false;
    }
  });
});
