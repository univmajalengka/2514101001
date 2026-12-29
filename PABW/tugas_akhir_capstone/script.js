'use strict';

const COUNTER_DURATION_MS = 1400;

/* ---------- Animasi angka statistik (beranda) ---------- */
function animateCounter(el) {
    if (el.dataset.done) return;
    el.dataset.done = '1';

    const target = parseFloat(el.dataset.count);
    const decimals = parseInt(el.dataset.decimals || '0', 10);
    const suffix = el.dataset.suffix || '';
    const startTime = performance.now();

    function tick(now) {
        const progress = Math.min((now - startTime) / COUNTER_DURATION_MS, 1);
        const eased = 1 - Math.pow(1 - progress, 3);
        el.textContent = (target * eased).toFixed(decimals) + suffix;
        if (progress < 1) requestAnimationFrame(tick);
    }
    requestAnimationFrame(tick);
}

function initCounters() {
    const counters = document.querySelectorAll('[data-count]');
    if (!counters.length || !('IntersectionObserver' in window)) return;

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                animateCounter(entry.target);
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.4 });

    counters.forEach((el) => observer.observe(el));
}

/* ---------- Form pemesanan: Hitung, validasi, Reset ---------- */
function initFormPesanan(form) {
    const formatRupiah = (n) => 'Rp ' + new Intl.NumberFormat('id-ID').format(n);
    const kotakHarga = document.getElementById('hargaPaket');
    const kotakTagihan = document.getElementById('jumlahTagihan');
    const kotakDurasi = document.getElementById('durasiPaket');
    const kotakPesan = document.getElementById('pesanKlien');
    const selectPaket = form.elements.paket_id;
    const layanan = Array.from(form.querySelectorAll('input[type="checkbox"][data-layanan]'));

    function perbaruiTarifPaket() {
        const opsi = selectPaket.options[selectPaket.selectedIndex];
        const adaPaket = Boolean(opsi && opsi.value !== '');

        if (kotakDurasi) {
            kotakDurasi.value = adaPaket ? (opsi.dataset.durasi || '') : '';
        }

        layanan.forEach((c) => {
            const kunci = c.dataset.layanan;
            const nilai = adaPaket ? opsi.dataset[kunci] : '';
            const labelHarga = form.querySelector(`[data-harga-label="${kunci}"]`);

            c.dataset.harga = nilai !== undefined ? nilai : '';
            if (labelHarga) {
                labelHarga.textContent = adaPaket && nilai !== undefined && nilai !== ''
                    ? `(${formatRupiah(Number(nilai))})`
                    : '(pilih paket terlebih dahulu)';
            }
        });
    }

    function hitung() {
        const adaPaket = selectPaket.value !== '';
        const peserta = parseInt(form.elements.jumlah_peserta.value, 10);
        const harga = adaPaket
            ? layanan
                .filter((c) => c.checked)
                .reduce((jumlah, c) => jumlah + (Number(c.dataset.harga) || 0), 0)
            : 0;

        kotakHarga.value = harga > 0 ? formatRupiah(harga) : '';
        kotakTagihan.value = harga > 0 && peserta > 0
            ? formatRupiah(peserta * harga)
            : '';
    }

    function tampilkanPesan(daftar) {
        if (!daftar.length) {
            kotakPesan.hidden = true;
            kotakPesan.textContent = '';
            return;
        }
        kotakPesan.hidden = false;
        kotakPesan.textContent = daftar.join(' ');
        kotakPesan.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    document.getElementById('tombolHitung').addEventListener('click', hitung);
    selectPaket.addEventListener('change', () => {
        perbaruiTarifPaket();
        hitung();
    });
    layanan.forEach((c) => c.addEventListener('change', hitung));
    form.elements.jumlah_peserta.addEventListener('input', hitung);

    form.addEventListener('submit', (event) => {
        const wajib = ['paket_id', 'nama_pemesan', 'no_hp', 'tanggal_pesan', 'jumlah_peserta'];
        const adaKosong = wajib.some((nama) => form.elements[nama].value.trim() === '');
        const pesan = [];

        if (adaKosong) pesan.push('Data form pemesanan harus terisi lengkap.');
        if (!layanan.some((c) => c.checked)) pesan.push('Pilih minimal satu pelayanan paket perjalanan.');

        if (pesan.length) {
            event.preventDefault();
            tampilkanPesan(pesan);
            return;
        }
        hitung();
    });

    form.addEventListener('input', () => tampilkanPesan([]));
    form.addEventListener('change', () => tampilkanPesan([]));

    form.addEventListener('reset', () => {
        tampilkanPesan([]);
        setTimeout(() => {
            perbaruiTarifPaket();
            hitung();
        }, 0);
    });

    perbaruiTarifPaket();
    hitung();
}

/* ---------- Konfirmasi hapus ---------- */
function initKonfirmasiHapus() {
    document.querySelectorAll('form[data-konfirmasi]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.konfirmasi)) event.preventDefault();
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initCounters();
    initKonfirmasiHapus();

    const formPesanan = document.getElementById('formPesanan');
    if (formPesanan) initFormPesanan(formPesanan);
});
