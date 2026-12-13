// Dipakai website publik dan dashboard.
// Kecilkan foto dari kamera (sisi terpanjang 1600px) agar cepat terkirim
document.querySelectorAll('input[type="file"][data-shrink]').forEach((input) => {
  input.addEventListener('change', async () => {
    const file = input.files[0];
    if (!file || file.size < 1024 * 1024 || !window.createImageBitmap) return;

    const button = input.form.querySelector('button:not([type="button"])');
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
