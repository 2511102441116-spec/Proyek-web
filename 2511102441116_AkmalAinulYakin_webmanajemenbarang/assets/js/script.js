document.addEventListener('DOMContentLoaded', function () {
    // Konfirmasi sebelum menghapus data barang
    const daftarFormHapus = document.querySelectorAll('.form-hapus');
    daftarFormHapus.forEach(function (form) {
        form.addEventListener('submit', function (event) {
            const nama = form.getAttribute('data-nama') || 'barang ini';
            const yakin = confirm('Yakin ingin menghapus barang "' + nama + '" beserta riwayat stoknya?');
            if (!yakin) {
                event.preventDefault();
            }
        });
    });

    // Pratinjau foto barang sebelum diunggah
    const inputFoto = document.getElementById('foto');
    const previewGambar = document.getElementById('preview-gambar');

    if (inputFoto && previewGambar) {
        inputFoto.addEventListener('change', function () {
            const file = inputFoto.files[0];
            if (file && file.type.startsWith('image/')) {
                previewGambar.src = URL.createObjectURL(file);
                previewGambar.style.display = 'block';
            } else {
                previewGambar.removeAttribute('src');
                previewGambar.style.display = 'none';
            }
        });
    }

    // Ubah contoh placeholder keterangan sesuai jenis transaksi stok
    const pilihJenis = document.getElementById('jenis');
    const inputKet = document.getElementById('keterangan');

    if (pilihJenis && inputKet) {
        const aturPlaceholder = function () {
            if (pilihJenis.value === 'Keluar') {
                inputKet.placeholder = 'Contoh: Dipakai ruang rapat / rusak / distribusi';
            } else {
                inputKet.placeholder = 'Contoh: Pembelian baru / pengembalian / restock';
            }
        };
        aturPlaceholder();
        pilihJenis.addEventListener('change', aturPlaceholder);
    }
});