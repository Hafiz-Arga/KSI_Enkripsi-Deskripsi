<?php

namespace App\Http\Controllers;

use App\Services\EncryptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

/**
 * EncryptionController
 *
 * Menangani halaman dan request form. Logika kriptografi TIDAK ditulis di sini,
 * melainkan didelegasikan ke App\Services\EncryptionService.
 *
 * Catatan keamanan:
 * Hasil (ciphertext/plaintext) dan error validasi dikembalikan LANGSUNG sebagai view,
 * bukan lewat redirect + session flash. Dengan begitu pesan asli tidak pernah
 * tersimpan di file/tabel session server.
 */
class EncryptionController extends Controller
{
    public function __construct(private EncryptionService $encryption)
    {
    }

    /** Halaman utama (dashboard). */
    public function home()
    {
        return view('home');
    }

    /** Halaman tentang aplikasi. */
    public function about()
    {
        return view('about');
    }

    /** Menampilkan form enkripsi. */
    public function showEncrypt()
    {
        return view('encrypt');
    }

    /** Memproses enkripsi. */
    public function encrypt(Request $request)
    {
        $validator = Validator::make($request->only('message', 'password'), [
            'message'  => ['required', 'string', 'max:10000'],
            'password' => ['required', 'string', 'min:8', 'max:128'],
        ], $this->messages(), [
            'message'  => 'pesan',
            'password' => 'password',
        ]);

        if ($validator->fails()) {
            // View::withErrors() mengisi variabel $errors di Blade tanpa redirect.
            return response(view('encrypt', [
                'oldMessage' => $request->input('message'),
            ])->withErrors($validator), 422);
        }

        try {
            $ciphertext = $this->encryption->encrypt(
                $request->input('message'),
                $request->input('password')
            );
        } catch (RuntimeException $e) {
            return response()->view('encrypt', [
                'oldMessage' => $request->input('message'),
                'error'      => 'Terjadi kesalahan saat proses enkripsi. Silakan coba lagi.',
            ], 500);
        }

        // Password sengaja TIDAK dikirim kembali ke view.
        return view('encrypt', [
            'ciphertext' => $ciphertext,
            'success'    => 'Enkripsi berhasil! Salin ciphertext di bawah lalu gunakan di halaman Dekripsi dengan password yang sama.',
        ]);
    }

    /** Menampilkan form dekripsi. */
    public function showDecrypt()
    {
        return view('decrypt');
    }

    /** Memproses dekripsi. */
    public function decrypt(Request $request)
    {
        $validator = Validator::make($request->only('ciphertext', 'password'), [
            'ciphertext' => ['required', 'string', 'max:20000'],
            'password'   => ['required', 'string', 'max:128'],
        ], $this->messages(), [
            'ciphertext' => 'ciphertext',
            'password'   => 'password',
        ]);

        if ($validator->fails()) {
            return response(view('decrypt', [
                'oldCiphertext' => $request->input('ciphertext'),
            ])->withErrors($validator), 422);
        }

        try {
            $plaintext = $this->encryption->decrypt(
                $request->input('ciphertext'),
                $request->input('password')
            );
        } catch (RuntimeException $e) {
            // Pesan exception dari service sudah dibuat umum (tidak membocorkan detail).
            return response()->view('decrypt', [
                'oldCiphertext' => $request->input('ciphertext'),
                'error'         => $e->getMessage(),
            ], 422);
        }

        return view('decrypt', [
            'oldCiphertext' => $request->input('ciphertext'),
            'plaintext'     => $plaintext,
            'success'       => 'Dekripsi berhasil! Password benar dan integritas data terverifikasi.',
        ]);
    }

    /** Pesan validasi dalam bahasa Indonesia. */
    private function messages(): array
    {
        return [
            'required' => 'Kolom :attribute wajib diisi.',
            'string'   => 'Kolom :attribute harus berupa teks.',
            'min'      => 'Kolom :attribute minimal :min karakter.',
            'max'      => 'Kolom :attribute maksimal :max karakter.',
        ];
    }
}
