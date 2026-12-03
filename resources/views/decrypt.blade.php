@extends('layouts.app')

@section('title', 'Dekripsi Pesan')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">

        <h2 class="fw-bold mb-1"><i class="bi bi-unlock-fill text-primary-dark"></i> Dekripsi Pesan</h2>
        <p class="text-secondary mb-4">Kembalikan ciphertext menjadi pesan asli dengan password yang sama seperti saat enkripsi.</p>

        {{-- NOTIFIKASI --}}
        @isset($success)
            <div class="alert alert-success d-flex align-items-start gap-2" role="alert">
                <i class="bi bi-check-circle-fill fs-5"></i>
                <div>{{ $success }}</div>
            </div>
        @endisset

        @isset($error)
            <div class="alert alert-danger d-flex align-items-start gap-2" role="alert">
                <i class="bi bi-shield-x fs-5"></i>
                <div>{{ $error }}</div>
            </div>
        @endisset

        @if ($errors->any())
            <div class="alert alert-danger d-flex align-items-start gap-2" role="alert">
                <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                <div>Periksa kembali isian form. Ada data yang belum valid.</div>
            </div>
        @endif

        {{-- FORM DEKRIPSI --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header sm-card-header">
                <i class="bi bi-pencil-square"></i> Form Dekripsi
            </div>
            <div class="card-body p-4">
                <form method="POST" action="{{ route('decrypt.process') }}" class="js-crypto-form" novalidate>
                    @csrf

                    <div class="mb-3">
                        <label for="ciphertext" class="form-label fw-semibold">Ciphertext (Base64)</label>
                        <textarea id="ciphertext" name="ciphertext" rows="6"
                                  class="form-control font-monospace @error('ciphertext') is-invalid @enderror"
                                  placeholder="Tempel (paste) hasil enkripsi di sini">{{ $oldCiphertext ?? '' }}</textarea>
                        @error('ciphertext')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label fw-semibold">Password</label>
                        <div class="input-group has-validation">
                            <span class="input-group-text"><i class="bi bi-key"></i></span>
                            <input type="password" id="password" name="password" autocomplete="off"
                                   class="form-control @error('password') is-invalid @enderror"
                                   placeholder="Masukkan password yang dipakai saat enkripsi">
                            <button type="button" class="btn btn-outline-secondary js-toggle-password"
                                    data-target="password" aria-label="Tampilkan password">
                                <i class="bi bi-eye"></i>
                            </button>
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary-dark js-submit">
                            <span class="js-submit-idle"><i class="bi bi-unlock-fill"></i> Dekripsi</span>
                            <span class="js-submit-busy d-none">
                                <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                                Memproses...
                            </span>
                        </button>
                        <a href="{{ route('decrypt.form') }}" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-counterclockwise"></i> Reset
                        </a>
                    </div>
                </form>
            </div>
        </div>

        {{-- HASIL DEKRIPSI --}}
        @isset($plaintext)
            <div class="card border-0 shadow-sm">
                <div class="card-header sm-card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-chat-left-text"></i> Hasil Dekripsi (Pesan Asli)</span>
                    <button type="button" class="btn btn-sm btn-light js-copy" data-target="result">
                        <i class="bi bi-clipboard"></i> Copy
                    </button>
                </div>
                <div class="card-body p-4">
                    {{-- {{ }} pada Blade otomatis melakukan escaping HTML (mencegah XSS) --}}
                    <textarea id="result" class="form-control sm-output" rows="5" readonly>{{ $plaintext }}</textarea>
                </div>
            </div>
        @endisset

    </div>
</div>
@endsection
