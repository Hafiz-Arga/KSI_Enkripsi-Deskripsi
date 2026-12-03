@extends('layouts.app')

@section('title', 'Tentang Aplikasi')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">

        <h2 class="fw-bold mb-1"><i class="bi bi-info-circle-fill text-primary-dark"></i> Tentang SecureMessage</h2>
        <p class="text-secondary mb-4">Istilah-istilah dasar kriptografi yang dipakai di aplikasi ini.</p>

        {{-- ISTILAH DASAR --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header sm-card-header"><i class="bi bi-book"></i> Istilah Dasar</div>
            <div class="card-body p-4">
                <dl class="row mb-0 sm-terms">
                    <dt class="col-sm-3">Plaintext</dt>
                    <dd class="col-sm-9">Pesan asli yang masih dapat dibaca manusia, misalnya <code>Halo Dunia</code>.</dd>

                    <dt class="col-sm-3">Ciphertext</dt>
                    <dd class="col-sm-9">Pesan hasil enkripsi yang terlihat acak dan tidak bisa dibaca tanpa kunci yang benar.</dd>

                    <dt class="col-sm-3">Enkripsi</dt>
                    <dd class="col-sm-9">Proses mengubah plaintext menjadi ciphertext menggunakan algoritma dan kunci.</dd>

                    <dt class="col-sm-3">Dekripsi</dt>
                    <dd class="col-sm-9 mb-0">Proses mengembalikan ciphertext menjadi plaintext menggunakan kunci yang sama (kriptografi simetris).</dd>
                </dl>
            </div>
        </div>

        {{-- AES-256-GCM --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header sm-card-header"><i class="bi bi-cpu"></i> AES-256-GCM</div>
            <div class="card-body p-4">
                <p><strong>AES</strong> (Advanced Encryption Standard) adalah algoritma enkripsi simetris standar
                    internasional yang dipakai secara luas, misalnya pada HTTPS, Wi-Fi WPA2/WPA3, dan VPN.
                    Angka <strong>256</strong> berarti panjang kuncinya 256 bit.</p>
                <p class="mb-0"><strong>GCM</strong> (Galois/Counter Mode) adalah mode operasi yang memberikan dua hal
                    sekaligus: <em>kerahasiaan</em> (pesan teracak) dan <em>integritas/autentikasi</em> (perubahan pada
                    ciphertext akan terdeteksi). Inilah mengapa ciphertext yang diubah satu karakter saja langsung ditolak.</p>
            </div>
        </div>

        {{-- PASSWORD VS KEY --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header sm-card-header"><i class="bi bi-key"></i> Password dan Encryption Key</div>
            <div class="card-body p-4">
                <p><strong>Password</strong> adalah kata sandi yang diingat pengguna. Panjangnya bebas dan biasanya
                    tidak cukup acak untuk langsung dipakai sebagai kunci.</p>
                <p><strong>Encryption key</strong> adalah kunci biner sepanjang tepat 256 bit (32 byte) yang dibutuhkan AES-256.</p>
                <p class="mb-0">Untuk mengubah password menjadi key, aplikasi ini memakai <strong>PBKDF2-HMAC-SHA256</strong>
                    dengan {{ number_format(config('securemessage.pbkdf2_iterations'), 0, ',', '.') }} iterasi.
                    Banyaknya iterasi membuat penyerang yang mencoba menebak password satu per satu menjadi jauh lebih lambat.</p>
            </div>
        </div>

        {{-- SALT IV TAG --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header sm-card-header"><i class="bi bi-puzzle"></i> Salt, IV/Nonce, dan Authentication Tag</div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="sm-spec h-100 text-start">
                            <div class="fw-bold mb-1"><i class="bi bi-shuffle"></i> Salt (16 byte)</div>
                            <div class="small text-secondary">Data acak yang dicampur dengan password saat membuat key.
                                Password yang sama akan menghasilkan key berbeda jika salt-nya berbeda.</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="sm-spec h-100 text-start">
                            <div class="fw-bold mb-1"><i class="bi bi-dice-5"></i> IV / Nonce (12 byte)</div>
                            <div class="small text-secondary">Angka acak sekali pakai untuk setiap enkripsi, sehingga pesan
                                yang sama dienkripsi dua kali tetap menghasilkan ciphertext berbeda.</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="sm-spec h-100 text-start">
                            <div class="fw-bold mb-1"><i class="bi bi-patch-check"></i> Auth Tag (16 byte)</div>
                            <div class="small text-secondary">"Segel" hasil GCM. Saat dekripsi tag dicek ulang; jika password
                                salah atau data diubah, tag tidak cocok dan dekripsi ditolak.</div>
                        </div>
                    </div>
                </div>
                <p class="small text-secondary mt-3 mb-0">
                    Salt, IV, dan tag <strong>tidak rahasia</strong>, sehingga aman disimpan bersama ciphertext dalam satu
                    paket JSON yang di-encode Base64. Yang rahasia hanyalah password.
                </p>
            </div>
        </div>

        {{-- ALUR --}}
        <div class="card border-0 shadow-sm">
            <div class="card-header sm-card-header"><i class="bi bi-diagram-3"></i> Alur Singkat</div>
            <div class="card-body p-4">
                <ol class="mb-3">
                    <li>Buat salt & IV acak.</li>
                    <li>Password + salt &rarr; PBKDF2 &rarr; key 256 bit.</li>
                    <li>Plaintext + key + IV &rarr; AES-256-GCM &rarr; ciphertext + tag.</li>
                    <li>Salt, IV, tag, ciphertext &rarr; JSON &rarr; Base64.</li>
                </ol>
                <div class="alert alert-warning small mb-0">
                    <i class="bi bi-exclamation-triangle"></i>
                    SecureMessage adalah <strong>prototipe edukasi</strong>, bukan sistem keamanan untuk penggunaan produksi.
                </div>
            </div>
        </div>

    </div>
</div>
@endsection
