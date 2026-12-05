{{--
    Compresión de fotos en el navegador antes de subirlas. Una foto de celular
    (3–6 MB) queda en ~200–400 KB: sube rápido con datos móviles y no choca con
    el límite de subida del servidor (upload_max_filesize).

    - window.comprimirFotos(files) → Promise<File[]> (lo usa el formulario Livewire).
    - Inputs normales con data-comprimir="ID_PREVIEW": al elegir fotos se comprimen,
      se reemplazan en el input y se muestran en el contenedor de vista previa.
    Si el navegador no puede leer el formato (p. ej. HEIC en Chrome), se envía el original.
--}}
<script>
(function () {
    if (window.comprimirFotos) return;

    var LADO_MAX = 1600, CALIDAD = 0.8, SIN_COMPRIMIR_HASTA = 600 * 1024;

    function cargar(file) {
        if (window.createImageBitmap) {
            return createImageBitmap(file, { imageOrientation: 'from-image' }).catch(function () { return cargarConImg(file); });
        }
        return cargarConImg(file);
    }

    function cargarConImg(file) {
        return new Promise(function (ok, falla) {
            var img = new Image();
            img.onload = function () { ok(img); };
            img.onerror = falla;
            img.src = URL.createObjectURL(file);
        });
    }

    function comprimir(file) {
        if (!/^image\/(jpeg|png|webp|heic|heif)$/i.test(file.type) || file.size <= SIN_COMPRIMIR_HASTA) {
            return Promise.resolve(file);
        }
        return cargar(file).then(function (img) {
            var escala = Math.min(1, LADO_MAX / Math.max(img.width, img.height));
            var canvas = document.createElement('canvas');
            canvas.width = Math.round(img.width * escala);
            canvas.height = Math.round(img.height * escala);
            canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
            return new Promise(function (ok) {
                canvas.toBlob(function (blob) {
                    if (!blob || blob.size >= file.size) { ok(file); return; }
                    ok(new File([blob], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg', lastModified: Date.now() }));
                }, 'image/jpeg', CALIDAD);
            });
        }).catch(function () { return file; });
    }

    window.comprimirFotos = function (files) {
        return Promise.all(Array.from(files).map(comprimir));
    };

    // Inputs de formularios normales.
    document.addEventListener('change', function (e) {
        var input = e.target;
        if (!input.matches || !input.matches('input[type="file"][data-comprimir]')) return;
        var max = parseInt(input.dataset.max || '10', 10);
        var elegidas = Array.from(input.files);
        if (elegidas.length > max) {
            alert('Puedes subir máximo ' + max + ' foto(s) aquí.');
            elegidas = elegidas.slice(0, max);
        }
        var preview = document.getElementById(input.dataset.comprimir);
        var boton = input.form ? input.form.querySelector('[type="submit"]') : null;
        if (boton) boton.disabled = true;
        if (preview) preview.innerHTML = '<span class="fotos-cargando">Preparando fotos…</span>';

        window.comprimirFotos(elegidas).then(function (fotos) {
            var dt = new DataTransfer();
            fotos.forEach(function (f) { dt.items.add(f); });
            input.files = dt.files;
            if (preview) {
                preview.innerHTML = '';
                fotos.forEach(function (f) {
                    var img = document.createElement('img');
                    img.src = URL.createObjectURL(f);
                    img.alt = f.name;
                    preview.appendChild(img);
                });
            }
            if (boton) boton.disabled = fotos.length === 0;
        });
    });
})();
</script>
