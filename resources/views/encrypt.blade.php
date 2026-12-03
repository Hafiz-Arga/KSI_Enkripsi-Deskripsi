@extends('layouts.app')

@section('title', 'Enkripsi Pesan')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">

        <h2 class="fw-bold mb-1"><i class="bi bi-lock-fill text-primary-dark"></i> Enkripsi Pesan</h2>
        <p class="text-secondary mb-4">Ubah pesan asli (plaintext) menjadi ciphertext menggunakan AES-256-GCM.</p>

        {{-- NOTIFIKASI --}}
        @isset($success)
            <div class="alert alert-success d-flex align-items-start gap-2" role="alert">
                <i class="bi bi-check-circle-fill fs-5"></i>
                <div>{{ $success }}</div>
            </div>
        @endisset

        @isset($error)
            <div class="alert alert-danger d-flex align-items-start gap-2" role="alert">
                <i class="bi bi-x-octagon-fill fs-5"></i>
                <div>{{ $error }}</div>
            </div>
        @endisset

        @if ($errors->any())
            <div class="alert alert-danger d-flex align-items-start gap-2" role="alert">
                <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                <div>Periksa kembali isian form. Ada data yang belum valid.</div>
            </div>
        @endif

        {{-- FORM ENKRIPSI --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header sm-card-header">
                <i class="bi bi-pencil-square"></i> Form Enkripsi
            </div>
            <div class="card-body p-4">
                <form method="POST" action="{{ route('encrypt.process') }}" class="js-crypto-form" novalidate>
                    @csrf

                    <div class="mb-3">
                        <label for="message" class="form-label fw-semibold">Pesan Asli (Plaintext)</label>
                        <textarea id="message" name="message" rows="5"
                                  class="form-control @error('message') is-invalid @enderror"
                                  placeholder="Contoh: Halo Dunia">{{ $oldMessage ?? '' }}</textarea>
                        @error('message')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label fw-semibold">Password</label>
                        <div class="input-group has-validation">
                            <span class="input-group-text"><i class="bi bi-key"></i></span>
                            <input type="password" id="password" name="password" autocomplete="new-password"
                                   class="form-control @error('password') is-invalid @enderror"
                                   placeholder="Minimal 8 karakter">
                            <button type="button" class="btn btn-outline-secondary js-toggle-password"
                                    data-target="password" aria-label="Tampilkan password">
                                <i class="bi bi-eye"></i>
                            </button>
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="form-text">Ingat password ini. Tanpa password yang sama, pesan tidak dapat didekripsi.</div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary-dark js-submit">
                            <span class="js-submit-idle"><i class="bi bi-lock-fill"></i> Enkripsi</span>
                            <span class="js-submit-busy d-none">
                                <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                                Memproses...
                            </span>
                        </button>
                        <a href="{{ route('encrypt.form') }}" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-counterclockwise"></i> Reset
                        </a>
                    </div>
                </form>
            </div>
        </div>

        {{-- HASIL ENKRIPSI --}}
        @isset($ciphertext)
            <div class="card border-0 shadow-sm">
                <div class="card-header sm-card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-file-earmark-lock"></i> Hasil Enkripsi (Ciphertext Base64)</span>
                    <button type="button" class="btn btn-sm btn-light js-copy" data-target="result">
                        <i class="bi bi-clipboard"></i> Copy
                    </button>
                </div>
                <div class="card-body p-4">
                    <textarea id="result" class="form-control font-monospace sm-output" rows="6" readonly>{{ $ciphertext }}</textarea>
                    <div class="d-flex justify-content-between flex-wrap gap-2 mt-3">
                        <small class="text-secondary">
                            <i class="bi bi-info-circle"></i>
                            Berisi salt, IV, authentication tag, dan ciphertext. Password tidak ikut disimpan.
                        </small>
                        <a href="{{ route('decrypt.form') }}" class="small">Buka halaman Dekripsi <i class="bi bi-arrow-right"></i></a>
                    </div>
                </div>
            </div>
        @endisset

    </div>
</div>
@endsection
