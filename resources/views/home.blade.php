@extends('layouts.app')

@section('title', 'Beranda')

@section('content')
    {{-- HERO --}}
    <div class="card sm-hero border-0 shadow-sm mb-4">
        <div class="card-body p-4 p-md-5">
            <div class="row align-items-center g-4">
                <div class="col-md-8">
                    <span class="badge sm-badge mb-3"><i class="bi bi-cpu"></i> AES-256-GCM</span>
                    <h1 class="fw-bold mb-3">SecureMessage</h1>
                    <p class="lead mb-4">
                        Aplikasi demonstrasi untuk mengubah pesan biasa (<em>plaintext</em>) menjadi pesan
                        tersandi (<em>ciphertext</em>), lalu mengembalikannya ke pesan asli dengan password yang benar.
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('encrypt.form') }}" class="btn btn-light btn-lg">
                            <i class="bi bi-lock-fill"></i> Enkripsi Pesan
                        </a>
                        <a href="{{ route('decrypt.form') }}" class="btn btn-outline-light btn-lg">
                            <i class="bi bi-unlock-fill"></i> Dekripsi Pesan
                        </a>
                    </div>
                </div>
                <div class="col-md-4 text-center d-none d-md-block">
                    <i class="bi bi-shield-lock sm-hero-icon"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- PENJELASAN SINGKAT --}}
    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="sm-icon-circle mb-3"><i class="bi bi-lock"></i></div>
                    <h5 class="fw-bold">Apa itu Enkripsi?</h5>
                    <p class="text-secondary mb-0">
                        Enkripsi adalah proses mengacak pesan asli menggunakan kunci sehingga menjadi teks yang
                        tidak bisa dibaca orang lain. Contoh: <code>Halo Dunia</code> berubah menjadi deretan
                        karakter acak.
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="sm-icon-circle mb-3"><i class="bi bi-unlock"></i></div>
                    <h5 class="fw-bold">Apa itu Dekripsi?</h5>
                    <p class="text-secondary mb-0">
                        Dekripsi adalah kebalikan enkripsi: mengembalikan ciphertext menjadi pesan asli.
                        Proses ini hanya berhasil jika password benar dan data tidak diubah sedikit pun.
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- INFORMASI ALGORITMA --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header sm-card-header">
            <i class="bi bi-gear-wide-connected"></i> Algoritma yang Digunakan
        </div>
        <div class="card-body p-4">
            <div class="row g-3 text-center">
                <div class="col-6 col-lg-3">
                    <div class="sm-spec">
                        <div class="sm-spec-value">AES-256</div>
                        <div class="sm-spec-label">Kunci 256 bit</div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="sm-spec">
                        <div class="sm-spec-value">GCM</div>
                        <div class="sm-spec-label">Mode terautentikasi</div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="sm-spec">
                        <div class="sm-spec-value">PBKDF2</div>
                        <div class="sm-spec-label">HMAC-SHA256</div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="sm-spec">
                        <div class="sm-spec-value">{{ number_format(config('securemessage.pbkdf2_iterations'), 0, ',', '.') }}</div>
                        <div class="sm-spec-label">Iterasi PBKDF2</div>
                    </div>
                </div>
            </div>
            <p class="text-secondary small mt-4 mb-0">
                <i class="bi bi-info-circle"></i>
                Setiap enkripsi memakai salt 16 byte dan IV 12 byte yang baru dan acak, serta menghasilkan
                authentication tag 16 byte untuk mendeteksi perubahan data.
                <a href="{{ route('about') }}">Pelajari selengkapnya</a>.
            </p>
        </div>
    </div>
@endsection
