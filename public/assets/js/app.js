/**
 * Script ringan untuk interaksi: tombol loading (cegah klik ganda),
 * konfirmasi aksi berbahaya, dan helper format rupiah.
 */
document.addEventListener('DOMContentLoaded', () => {
  // Cegah klik ganda pada form submit (tampilkan indikator putar)
  document.querySelectorAll('form[data-loading]').forEach((form) => {
    form.addEventListener('submit', () => {
      const btn = form.querySelector('button[type="submit"]:not([data-no-disable])');
      if (!btn || btn.disabled) return;
      btn.disabled = true;
      const teks = btn.dataset.loadingText || 'Memproses...';
      btn.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span> ' + teks;
    });
  });

  // Konfirmasi sebelum aksi batal / ubah permanen
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (e) => {
      const pesan = form.dataset.confirm || 'Lanjutkan tindakan ini?';
      if (!window.confirm(pesan)) {
        e.preventDefault();
      }
    });
  });
});

function formatRupiah(angka) {
  return 'Rp ' + Math.round(angka).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}
