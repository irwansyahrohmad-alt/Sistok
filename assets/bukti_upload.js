/**
 * Perkecil foto bukti di browser sebelum diunggah (maks. 1280px, JPEG),
 * supaya foto kamera HP yang besar tetap lolos batas ukuran unggahan.
 */
(function () {
    var input = document.getElementById('inputBukti');
    if (!input) { return; }
    var preview = document.getElementById('previewBukti');
    var MAKS_SISI = 1280;
    var MAKS_BYTE = 3 * 1024 * 1024;

    function tampilkanPratinjau(file) {
        if (!preview || !file) { return; }
        preview.src = URL.createObjectURL(file);
        preview.classList.remove('d-none');
    }

    input.addEventListener('change', function () {
        var file = input.files && input.files[0];
        if (preview) { preview.classList.add('d-none'); }
        if (!file) { return; }

        if (!/^image\/(jpeg|png|webp)$/.test(file.type)) {
            alert('Bukti harus berupa gambar JPG, PNG, atau WEBP.');
            input.value = '';
            return;
        }

        var url = URL.createObjectURL(file);
        var img = new Image();
        img.onload = function () {
            var skala = Math.min(1, MAKS_SISI / Math.max(img.naturalWidth, img.naturalHeight));
            var lebar = Math.round(img.naturalWidth * skala);
            var tinggi = Math.round(img.naturalHeight * skala);
            var canvas = document.createElement('canvas');
            canvas.width = lebar;
            canvas.height = tinggi;
            var ctx = canvas.getContext('2d');
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, lebar, tinggi);
            ctx.drawImage(img, 0, 0, lebar, tinggi);
            URL.revokeObjectURL(url);

            canvas.toBlob(function (blob) {
                if (blob && typeof DataTransfer !== 'undefined') {
                    try {
                        var dt = new DataTransfer();
                        dt.items.add(new File([blob], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' }));
                        input.files = dt.files;
                    } catch (e) { /* biarkan file asli */ }
                }
                var hasil = input.files[0];
                if (hasil.size > MAKS_BYTE) {
                    alert('Ukuran bukti terlalu besar (maksimal 3 MB). Pilih foto yang lebih kecil.');
                    input.value = '';
                    return;
                }
                tampilkanPratinjau(hasil);
            }, 'image/jpeg', 0.82);
        };
        img.onerror = function () {
            URL.revokeObjectURL(url);
            tampilkanPratinjau(file);
        };
        img.src = url;
    });
})();
