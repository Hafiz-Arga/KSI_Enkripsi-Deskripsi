/**
 * SecureMessage - interaksi antarmuka sederhana (tanpa framework).
 * 1. Tampilkan/sembunyikan password.
 * 2. Tombol Copy hasil.
 * 3. Indikator proses saat form dikirim.
 *
 * Catatan: semua proses kriptografi dilakukan di server (Laravel),
 * bukan di JavaScript.
 */
document.addEventListener('DOMContentLoaded', function () {

    // 1. Tampilkan / sembunyikan password
    document.querySelectorAll('.js-toggle-password').forEach(function (button) {
        button.addEventListener('click', function () {
            const input = document.getElementById(button.dataset.target);
            const icon = button.querySelector('i');
            const show = input.type === 'password';

            input.type = show ? 'text' : 'password';
            icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
            button.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
        });
    });

    // 2. Tombol Copy
    document.querySelectorAll('.js-copy').forEach(function (button) {
        button.addEventListener('click', function () {
            const target = document.getElementById(button.dataset.target);
            const original = button.innerHTML;

            const done = function () {
                button.innerHTML = '<i class="bi bi-check2"></i> Tersalin';
                setTimeout(function () { button.innerHTML = original; }, 2000);
            };

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(target.value).then(done);
            } else {
                // Cadangan untuk browser/konteks yang tidak mendukung Clipboard API
                target.select();
                document.execCommand('copy');
                done();
            }
        });
    });

    // 3. Indikator proses saat tombol Enkripsi/Dekripsi ditekan
    document.querySelectorAll('.js-crypto-form').forEach(function (form) {
        form.addEventListener('submit', function () {
            const button = form.querySelector('.js-submit');
            button.disabled = true;
            button.querySelector('.js-submit-idle').classList.add('d-none');
            button.querySelector('.js-submit-busy').classList.remove('d-none');
        });
    });
});
