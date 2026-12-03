<?php

use App\Http\Controllers\EncryptionController;
use Illuminate\Support\Facades\Route;

// Halaman utama (dashboard)
Route::get('/', [EncryptionController::class, 'home'])->name('home');

// Enkripsi: GET menampilkan form, POST memproses form
Route::get('/encrypt', [EncryptionController::class, 'showEncrypt'])->name('encrypt.form');
Route::post('/encrypt', [EncryptionController::class, 'encrypt'])->name('encrypt.process');

// Dekripsi: GET menampilkan form, POST memproses form
Route::get('/decrypt', [EncryptionController::class, 'showDecrypt'])->name('decrypt.form');
Route::post('/decrypt', [EncryptionController::class, 'decrypt'])->name('decrypt.process');

// Halaman tentang aplikasi
Route::get('/about', [EncryptionController::class, 'about'])->name('about');
