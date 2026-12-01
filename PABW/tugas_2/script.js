const kolom = document.getElementById('total');
const titik = (teks) => teks.replace(/\D/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.');

kolom.value = titik(kolom.value);
kolom.addEventListener('input', () => { kolom.value = titik(kolom.value); });

document.querySelectorAll('[data-nilai]').forEach((tombol) => {
    tombol.addEventListener('click', () => {
        kolom.value = titik(tombol.dataset.nilai);
        kolom.focus();
    });
});
