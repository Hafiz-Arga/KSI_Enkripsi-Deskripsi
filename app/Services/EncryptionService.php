<?php

namespace App\Services;

use RuntimeException;

/**
 * EncryptionService
 *
 * Berisi seluruh logika kriptografi SecureMessage:
 *  - Membuat salt (16 byte) dan IV/nonce (12 byte) acak dengan random_bytes().
 *  - Menurunkan kunci 256-bit dari password dengan PBKDF2-HMAC-SHA256.
 *  - Mengenkripsi/mendekripsi dengan AES-256-GCM (ekstensi OpenSSL PHP).
 *  - Membungkus salt, IV, tag, dan ciphertext ke dalam JSON lalu Base64.
 *
 * Service ini TIDAK menyimpan password, kunci, maupun pesan ke mana pun.
 */
class EncryptionService
{
    /** Nama algoritma untuk fungsi openssl_encrypt/openssl_decrypt. */
    public const CIPHER = 'aes-256-gcm';

    /** Panjang komponen dalam byte. */
    public const SALT_LENGTH = 16; // salt untuk PBKDF2
    public const IV_LENGTH   = 12; // IV/nonce GCM (96 bit, ukuran standar)
    public const TAG_LENGTH  = 16; // authentication tag GCM (128 bit)
    public const KEY_LENGTH  = 32; // 32 byte = 256 bit untuk AES-256

    /** Versi format paket data (berguna jika format berubah di masa depan). */
    public const PACKAGE_VERSION = 1;

    /**
     * Batas iterasi PBKDF2 yang diterima saat dekripsi.
     * Batas bawah mencegah paket yang sengaja dilemahkan,
     * batas atas mencegah paket "jahat" yang membuat server bekerja sangat lama.
     */
    public const MIN_ITERATIONS = 100000;
    public const MAX_ITERATIONS = 2000000;

    /** Pesan error umum: tidak membocorkan detail internal. */
    public const ERROR_AUTH   = 'Dekripsi gagal. Password salah atau ciphertext telah dimodifikasi.';
    public const ERROR_FORMAT = 'Format ciphertext tidak valid. Pastikan Anda menyalin seluruh hasil enkripsi tanpa terpotong.';

    private int $iterations;

    /**
     * @param int|null $iterations Jumlah iterasi PBKDF2. Jika null, diambil dari config/securemessage.php.
     */
    public function __construct(?int $iterations = null)
    {
        $this->iterations = $iterations ?? (int) config('securemessage.pbkdf2_iterations', 600000);

        if ($this->iterations < self::MIN_ITERATIONS || $this->iterations > self::MAX_ITERATIONS) {
            throw new RuntimeException('Konfigurasi iterasi PBKDF2 di luar batas yang diizinkan.');
        }
    }

    /**
     * Mengenkripsi plaintext menggunakan password.
     *
     * @return string Paket data (JSON yang di-encode Base64) siap disalin.
     */
    public function encrypt(string $plaintext, string $password): string
    {
        // 1. Salt & IV baru yang acak untuk SETIAP proses enkripsi.
        $salt = random_bytes(self::SALT_LENGTH);
        $iv   = random_bytes(self::IV_LENGTH);

        // 2. Turunkan kunci 256-bit dari password.
        $key = $this->deriveKey($password, $salt, $this->iterations);

        // 3. Enkripsi dengan AES-256-GCM. Variabel $tag diisi oleh OpenSSL.
        $tag = '';
        $ciphertext = openssl_encrypt(
            $plaintext,
            self::CIPHER,
            $key,
            OPENSSL_RAW_DATA, // hasil berupa byte mentah (bukan Base64 otomatis)
            $iv,
            $tag,
            '',               // AAD (additional authenticated data) tidak dipakai
            self::TAG_LENGTH
        );

        if ($ciphertext === false || strlen($tag) !== self::TAG_LENGTH) {
            throw new RuntimeException('Proses enkripsi gagal.');
        }

        // 4. Satukan metadata ke dalam JSON. Password & kunci TIDAK ikut disimpan.
        $package = [
            'v'    => self::PACKAGE_VERSION,
            'alg'  => 'AES-256-GCM',
            'kdf'  => 'PBKDF2-HMAC-SHA256',
            'iter' => $this->iterations,
            'salt' => base64_encode($salt),
            'iv'   => base64_encode($iv),
            'tag'  => base64_encode($tag),
            'ct'   => base64_encode($ciphertext),
        ];

        // 5. JSON -> Base64 agar menjadi satu teks yang mudah disalin.
        return base64_encode(json_encode($package, JSON_THROW_ON_ERROR));
    }

    /**
     * Mendekripsi paket data menggunakan password.
     *
     * @throws RuntimeException jika format tidak valid atau autentikasi GCM gagal.
     */
    public function decrypt(string $encoded, string $password): string
    {
        // 1-3. Dekode Base64, validasi struktur, dan ambil komponen.
        $parts = $this->parsePackage($encoded);

        // 4. Turunkan ulang kunci dengan salt & iterasi yang sama seperti saat enkripsi.
        $key = $this->deriveKey($password, $parts['salt'], $parts['iter']);

        // 5. Dekripsi. GCM otomatis memverifikasi tag; jika tidak cocok hasilnya false.
        $plaintext = openssl_decrypt(
            $parts['ct'],
            self::CIPHER,
            $key,
            OPENSSL_RAW_DATA,
            $parts['iv'],
            $parts['tag']
        );

        // 6-7. Password salah ATAU data diubah -> tag tidak cocok -> tolak, tanpa plaintext.
        if ($plaintext === false) {
            throw new RuntimeException(self::ERROR_AUTH);
        }

        return $plaintext;
    }

    /**
     * PBKDF2-HMAC-SHA256: password + salt + iterasi -> kunci 32 byte.
     */
    private function deriveKey(string $password, string $salt, int $iterations): string
    {
        // Parameter terakhir "true" = keluaran biner mentah (32 byte), bukan heksadesimal.
        return hash_pbkdf2('sha256', $password, $salt, $iterations, self::KEY_LENGTH, true);
    }

    /**
     * Mengurai dan memvalidasi struktur paket data.
     *
     * @return array{iter:int, salt:string, iv:string, tag:string, ct:string}
     */
    private function parsePackage(string $encoded): array
    {
        // Hapus spasi/baris baru yang mungkin ikut tersalin.
        $encoded = preg_replace('/\s+/', '', $encoded) ?? '';

        // Mode strict: karakter di luar alfabet Base64 dianggap tidak valid.
        $json = base64_decode($encoded, true);
        if ($json === false || $json === '') {
            throw new RuntimeException(self::ERROR_FORMAT);
        }

        $data = json_decode($json, true);
        if (! is_array($data)) {
            throw new RuntimeException(self::ERROR_FORMAT);
        }

        // Semua kolom wajib harus ada dan bertipe benar.
        foreach (['salt', 'iv', 'tag', 'ct'] as $field) {
            if (! isset($data[$field]) || ! is_string($data[$field])) {
                throw new RuntimeException(self::ERROR_FORMAT);
            }
        }

        if (($data['v'] ?? null) !== self::PACKAGE_VERSION
            || ($data['alg'] ?? null) !== 'AES-256-GCM'
            || ! isset($data['iter']) || ! is_int($data['iter'])
            || $data['iter'] < self::MIN_ITERATIONS
            || $data['iter'] > self::MAX_ITERATIONS) {
            throw new RuntimeException(self::ERROR_FORMAT);
        }

        $salt = base64_decode($data['salt'], true);
        $iv   = base64_decode($data['iv'], true);
        $tag  = base64_decode($data['tag'], true);
        $ct   = base64_decode($data['ct'], true);

        // Panjang setiap komponen harus sesuai spesifikasi.
        if ($salt === false || strlen($salt) !== self::SALT_LENGTH
            || $iv === false || strlen($iv) !== self::IV_LENGTH
            || $tag === false || strlen($tag) !== self::TAG_LENGTH
            || $ct === false || $ct === '') {
            throw new RuntimeException(self::ERROR_FORMAT);
        }

        return [
            'iter' => $data['iter'],
            'salt' => $salt,
            'iv'   => $iv,
            'tag'  => $tag,
            'ct'   => $ct,
        ];
    }
}
