# SecureMessage – Panduan Lengkap

Demo enkripsi & dekripsi pesan dengan **AES-256-GCM** + **PBKDF2-HMAC-SHA256** (Laravel + Blade + Bootstrap 5).
Prototipe edukasi untuk mata kuliah Keamanan Sistem Informasi, **bukan** untuk penggunaan produksi.

---

## 1. Arsitektur Singkat

```
Browser (Blade + Bootstrap + JS kecil)
   │  form POST + token CSRF
   ▼
routes/web.php ──► EncryptionController  (validasi input, pilih view, tangani error)
                          │
                          ▼
                   EncryptionService      (semua logika kriptografi: salt, IV, PBKDF2, AES-GCM, paket JSON/Base64)
                          │
                          ▼
                   Ekstensi OpenSSL PHP   (openssl_encrypt / openssl_decrypt)
```

- **Tanpa database**: tidak ada pesan, password, maupun key yang disimpan.
- Hasil dikembalikan **langsung sebagai view**, bukan lewat redirect + session flash, sehingga pesan asli tidak tertulis ke penyimpanan session.
- Semua kriptografi dikerjakan di **server**. JavaScript hanya untuk tombol lihat password, tombol Copy, dan spinner.

## 2. Persyaratan Software

| Software | Versi | Keterangan |
|---|---|---|
| PHP | 8.2 ke atas | ekstensi `openssl`, `mbstring` aktif (default di XAMPP/Laragon) |
| Composer | 2.x | pengelola paket PHP |
| Laravel | 11 atau 12 (10 juga bisa) | ikuti versi yang sudah terpasang |
| Browser | Chrome / Edge / Firefox terbaru | |

Tidak perlu Node.js/npm: Bootstrap dan Bootstrap Icons dimuat lewat CDN (butuh internet saat membuka halaman).

Cek cepat:
```bash
php -v
php -m | findstr openssl      # Windows
php -m | grep openssl         # Linux/macOS
composer -V
```

## 3. Perintah Membuat Project

Project Anda sudah ada (`simulasi-enkripsi&deskripsi`). Untuk referensi, perintah membuatnya:
```bash
composer create-project laravel/laravel "simulasi-enkripsi&deskripsi"
```
> Karena nama folder mengandung `&`, selalu tulis dengan tanda kutip di terminal:
> `cd "simulasi-enkripsi&deskripsi"`

## 4. Struktur File

File yang **baru** dibuat / **diganti** (salin dari paket ini ke folder project, timpa jika sudah ada):

```
simulasi-enkripsi&deskripsi/
├── app/
│   ├── Http/Controllers/EncryptionController.php   (baru)
│   └── Services/EncryptionService.php              (baru – buat folder Services)
├── config/securemessage.php                        (baru)
├── public/
│   ├── css/securemessage.css                       (baru)
│   └── js/securemessage.js                         (baru)
├── resources/views/
│   ├── layouts/app.blade.php                       (baru)
│   ├── home.blade.php                              (baru)
│   ├── encrypt.blade.php                           (baru)
│   ├── decrypt.blade.php                           (baru)
│   └── about.blade.php                             (baru)
├── routes/web.php                                  (GANTI isinya)
└── tests/
    ├── Unit/EncryptionServiceTest.php              (baru)
    └── Feature/SecureMessageTest.php               (baru)
```

Boleh menghapus `resources/views/welcome.blade.php`, `tests/Feature/ExampleTest.php`, dan `tests/Unit/ExampleTest.php` (tidak dipakai lagi; `ExampleTest` bawaan akan tetap lulus karena route `/` masih mengembalikan 200).

Catatan: CSS ditaruh di `public/css` (bukan `resources/css/app.css`) supaya tidak perlu `npm run build`.

## 5–6. Fungsi Setiap File

| File | Fungsi |
|---|---|
| `routes/web.php` | Mendaftarkan 6 route: `home`, `encrypt.form`, `encrypt.process`, `decrypt.form`, `decrypt.process`, `about`. |
| `EncryptionController.php` | Menampilkan halaman, memvalidasi input (pesan wajib ≤10.000 karakter, password wajib 8–128 karakter), memanggil service, menampilkan hasil/notifikasi. Pesan validasi berbahasa Indonesia. |
| `EncryptionService.php` | Inti kriptografi: buat salt & IV dengan `random_bytes()`, turunkan key dengan `hash_pbkdf2()`, enkripsi/dekripsi dengan `openssl_encrypt/decrypt` mode `aes-256-gcm`, bungkus/urai paket JSON-Base64, validasi struktur. |
| `config/securemessage.php` | Jumlah iterasi PBKDF2 (default 600.000), bisa diubah lewat `.env`. |
| `layouts/app.blade.php` | Kerangka halaman: navbar, footer, pemanggilan Bootstrap, CSS, JS. |
| `home.blade.php` | Dashboard: nama & deskripsi aplikasi, penjelasan enkripsi/dekripsi, tombol ke halaman enkripsi/dekripsi, info algoritma. |
| `encrypt.blade.php` | Form plaintext + password, tombol lihat password, Enkripsi, Reset, hasil ciphertext + tombol Copy. |
| `decrypt.blade.php` | Form ciphertext + password, tombol Dekripsi, Reset, hasil plaintext + tombol Copy, pesan error. |
| `about.blade.php` | Penjelasan plaintext, ciphertext, enkripsi, dekripsi, AES-256-GCM, password vs key, salt/IV/tag. |
| `securemessage.css` | Warna biru tua–putih–abu-abu, gaya card, tombol, hero. |
| `securemessage.js` | Toggle password, tombol Copy (Clipboard API + cadangan), spinner "Memproses...". |
| `EncryptionServiceTest.php` | Unit test logika kriptografi. |
| `SecureMessageTest.php` | Feature test 4 skenario wajib lewat HTTP. |

## 7. Cara Kerja AES-256-GCM di Aplikasi Ini

### Enkripsi (`EncryptionService::encrypt`)
1. `salt = random_bytes(16)` dan `iv = random_bytes(12)` → **selalu baru** di setiap enkripsi.
2. `key = hash_pbkdf2('sha256', password, salt, 600000, 32, true)` → key 32 byte (256 bit).
3. `ciphertext = openssl_encrypt(plaintext, 'aes-256-gcm', key, OPENSSL_RAW_DATA, iv, $tag, '', 16)` → OpenSSL mengisi `$tag` (16 byte).
4. Paket JSON:
   ```json
   {"v":1,"alg":"AES-256-GCM","kdf":"PBKDF2-HMAC-SHA256","iter":600000,
    "salt":"<base64>","iv":"<base64>","tag":"<base64>","ct":"<base64>"}
   ```
5. JSON di-encode Base64 → satu teks yang mudah disalin. **Password dan key tidak pernah masuk paket.**

### Dekripsi (`EncryptionService::decrypt`)
1. Hapus spasi/baris baru, dekode Base64 (mode strict).
2. Validasi struktur: JSON valid, kolom lengkap, versi & algoritma sesuai, iterasi dalam batas 100.000–2.000.000, panjang salt=16, IV=12, tag=16.
3. Turunkan ulang key dengan salt dan iterasi dari paket (parameter sama dengan saat enkripsi).
4. `openssl_decrypt(...)` dengan tag. GCM memeriksa tag; jika tidak cocok hasilnya `false`.
5. Hasil `false` → lempar error umum *"Dekripsi gagal. Password salah atau ciphertext telah dimodifikasi."* → **plaintext tidak pernah dikembalikan**.

Mengapa pesan error tidak membedakan "password salah" vs "data diubah"? Karena secara matematis keduanya sama-sama membuat tag tidak cocok, dan pesan yang terlalu rinci bisa membantu penyerang.

### Daftar fungsi PHP yang dipakai
- `random_bytes(n)` – byte acak yang aman secara kriptografis (CSPRNG).
- `hash_pbkdf2(algo, password, salt, iterasi, panjang, biner)` – PBKDF2.
- `openssl_encrypt` / `openssl_decrypt` – AES-256-GCM dari OpenSSL.
- `base64_encode` / `base64_decode(…, true)` – ubah biner ↔ teks.
- `json_encode` / `json_decode` – bentuk paket data.

### Ketentuan keamanan (bagian D) dan implementasinya
| No | Ketentuan | Implementasi |
|---|---|---|
| 1, 17 | AES-256-GCM, bukan algoritma buatan sendiri | `openssl_*` mode `aes-256-gcm` |
| 2, 16 | `random_bytes()`, salt & IV baru | baris awal `encrypt()` |
| 3, 7 | PBKDF2-SHA256, parameter konsisten & dapat dikonfigurasi | `hash_pbkdf2`, `iter` disimpan di paket, nilai dari `.env` |
| 4–6 | salt 16, IV 12, tag 16 byte | konstanta `SALT_LENGTH`, `IV_LENGTH`, `TAG_LENGTH` + validasi panjang |
| 8–11 | tidak menyimpan password/key/pesan, tidak log | tanpa database, tanpa `Log::`, tanpa session flash; password tidak dikirim balik ke view |
| 12 | Validasi Laravel | `Validator::make` di controller |
| 13 | CSRF | `@csrf` di kedua form (middleware bawaan Laravel) |
| 14 | Escaping Blade | semua output memakai `{{ }}` (tidak ada `{!! !!}`) |
| 15 | GCM gagal → tanpa plaintext | `if ($plaintext === false) throw …` |
| 18 | Paket JSON → Base64 | akhir `encrypt()` |

## 8. Menjalankan di Localhost

1. Salin semua file dari paket ini ke folder project (timpa `routes/web.php`).
2. Atur `.env` agar **tidak memakai database** (Laravel 11/12 secara default menyimpan session & cache di database):
   ```env
   SESSION_DRIVER=file
   CACHE_STORE=file
   QUEUE_CONNECTION=sync

   # opsional, default 600000
   SECUREMESSAGE_PBKDF2_ITERATIONS=600000
   ```
   (Laravel 10: gunakan `CACHE_DRIVER=file`.)
3. Jalankan:
   ```bash
   cd "simulasi-enkripsi&deskripsi"
   php artisan key:generate      # hanya jika APP_KEY di .env masih kosong
   php artisan config:clear
   php artisan serve
   ```
4. Buka **http://127.0.0.1:8000**

## 9. Cara Menguji

### Otomatis
```bash
php artisan test
```
atau satu per satu:
```bash
php artisan test --filter=SecureMessageTest
php artisan test --filter=EncryptionServiceTest
```
Hasil yang diharapkan: semua test berstatus **PASS** (Feature 7 test, Unit 7 test, ditambah ExampleTest bawaan jika belum dihapus).

### Manual (untuk demo di depan dosen)
1. Buka **Enkripsi**, isi `Halo Dunia`, password `rahasia123`, klik **Enkripsi** → klik **Copy**.
2. Buka **Dekripsi**, paste ciphertext, password `rahasia123` → muncul `Halo Dunia`.
3. Ulangi dengan password `passwordSalah` → ditolak.
4. Kosongkan kolom → muncul "Kolom … wajib diisi."
5. Ubah satu karakter ciphertext → ditolak.
6. Bonus demo: enkripsi `Halo Dunia` dua kali dengan password yang sama → ciphertext **berbeda** (karena salt & IV acak).

## 10. Contoh Input dan Output

**Input enkripsi**: pesan `Halo Dunia`, password `rahasia123`

**Output** (akan berbeda setiap kali):
```
eyJ2IjoxLCJhbGciOiJBRVMtMjU2LUdDTSIsImtkZiI6IlBCS0RGMi1ITUFDLVNIQTI1NiIsIml0ZXIiOjYwMDAwMCwic2FsdCI6Iiswa1FDRTg0Y3I1RUlwbkc2TDRSMHc9PSIsIml2Ijoia0s4ZUlBZmZ1MEM1TlRnRSIsInRhZyI6InJsUXlzT21ZN1JvYVFScXJMU25Fc2c9PSIsImN0IjoiSmFWYzI1YzlzVVFBdEE9PSJ9
```
Jika didekode Base64, isinya:
```json
{"v":1,"alg":"AES-256-GCM","kdf":"PBKDF2-HMAC-SHA256","iter":600000,
 "salt":"+0kQCE84cr5EIpnG6L4R0w==","iv":"kK8eIAffu0C5NTgE",
 "tag":"rlQysOmY7RoaQRqrLSnEsg==","ct":"JaVc25c9sUQAtA=="}
```
`ct` berukuran 10 byte, sama dengan panjang "Halo Dunia" (GCM tidak menambah padding).
Contoh di atas bisa langsung dicoba di halaman Dekripsi dengan password `rahasia123`.

## 11. Skenario Pengujian & Hasil yang Diharapkan

| No | Skenario | Input | Hasil yang diharapkan | Test otomatis |
|---|---|---|---|---|
| 1 | Normal | `Halo Dunia` + `rahasia123`, lalu dekripsi dengan password sama | Notifikasi "Enkripsi berhasil", lalu "Dekripsi berhasil" dan teks `Halo Dunia` | `test_scenario_1_…` |
| 2 | Password salah | ciphertext no.1 + `passwordSalah` | Alert merah "Dekripsi gagal. Password salah atau ciphertext telah dimodifikasi." (HTTP 422), plaintext tidak muncul | `test_scenario_2_…` |
| 3 | Input kosong | pesan/password/ciphertext kosong | "Kolom pesan wajib diisi.", "Kolom password wajib diisi.", "Kolom ciphertext wajib diisi." (HTTP 422) | `test_scenario_3_…` |
| 4 | Ciphertext dimodifikasi | 1 bit bagian `ct` diubah | Ditolak dengan pesan "Dekripsi gagal…" karena tag tidak cocok | `test_scenario_4_…` |
| + | Ciphertext terpotong/rusak | Base64 tidak lengkap | "Format ciphertext tidak valid…" | `test_corrupted_base64_is_rejected` |
| + | Password tidak bocor | — | Password tidak muncul di halaman hasil | `test_password_is_not_echoed_in_response` |

## 12. Manfaat, Keterbatasan, dan Risiko

**Manfaat**
- Memperlihatkan konsep kerahasiaan (*confidentiality*) dan integritas (*integrity*) dari segitiga CIA secara nyata.
- Memakai praktik yang benar: algoritma standar, mode terautentikasi, KDF dengan salt, nonce acak.
- Struktur sederhana dan mudah dijelaskan (controller tipis, logika di service).

**Keterbatasan**
- Hanya pesan teks; tidak ada pengiriman pesan, riwayat, atau login (sesuai ruang lingkup).
- Kekuatan sepenuhnya bergantung pada password. Password lemah tetap bisa ditebak secara offline walau ada PBKDF2.
- Tidak ada mekanisme berbagi password yang aman; pengguna harus menyampaikannya lewat jalur lain.
- PBKDF2 tidak tahan terhadap GPU sebaik Argon2id; dipilih karena diminta tugas dan tersedia bawaan PHP.
- Spasi di awal/akhir pesan ikut dihapus oleh middleware `TrimStrings` bawaan Laravel.

**Risiko**
- Plaintext dan password dikirim ke server. Tanpa **HTTPS**, data bisa disadap di jaringan; di localhost aman, tetapi jangan di-deploy publik tanpa HTTPS.
- Data sempat berada di memori server selama request diproses.
- Tidak ada pembatasan jumlah percobaan (*rate limiting*); penyerang bisa mencoba banyak password lewat form.
- Lupa password = pesan tidak bisa dikembalikan sama sekali (tidak ada "pintu belakang").
- Bergantung CDN untuk Bootstrap; tanpa internet tampilan menjadi polos (fungsi tetap berjalan).
