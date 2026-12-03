<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi SecureMessage
|--------------------------------------------------------------------------
|
| Parameter kriptografi untuk aplikasi demo SecureMessage.
| Jumlah iterasi PBKDF2 dapat diubah lewat file .env:
|
|   SECUREMESSAGE_PBKDF2_ITERATIONS=600000
|
| 600.000 iterasi untuk PBKDF2-HMAC-SHA256 mengikuti rekomendasi
| OWASP Password Storage Cheat Sheet. Semakin besar nilainya, semakin
| lambat serangan tebak-password (brute force), tetapi proses
| enkripsi/dekripsi juga sedikit lebih lama.
|
*/

return [

    // Jumlah iterasi PBKDF2 yang dipakai saat ENKRIPSI.
    // Nilai ini ikut disimpan di dalam paket ciphertext, sehingga dekripsi
    // selalu memakai parameter yang sama persis dengan saat enkripsi.
    'pbkdf2_iterations' => (int) env('SECUREMESSAGE_PBKDF2_ITERATIONS', 600000),

];
