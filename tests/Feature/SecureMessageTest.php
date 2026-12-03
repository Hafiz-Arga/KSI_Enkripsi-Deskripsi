<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Feature Test: menguji alur lengkap lewat HTTP (route -> controller -> service -> view).
 * Mencakup 4 skenario pengujian wajib.
 */
class SecureMessageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Iterasi lebih kecil khusus pengujian agar cepat (tetap dalam batas yang diizinkan).
        config(['securemessage.pbkdf2_iterations' => 100000]);
    }

    /** Helper: enkripsi lewat HTTP dan ambil ciphertext dari view. */
    private function encryptViaHttp(string $message, string $password): string
    {
        $response = $this->post(route('encrypt.process'), [
            'message'  => $message,
            'password' => $password,
        ]);

        $response->assertOk();
        $response->assertSee('Enkripsi berhasil');
        $response->assertViewHas('ciphertext');

        return $response->viewData('ciphertext');
    }

    public function test_all_pages_can_be_opened(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('SecureMessage');
        $this->get(route('encrypt.form'))->assertOk()->assertSee('Enkripsi Pesan');
        $this->get(route('decrypt.form'))->assertOk()->assertSee('Dekripsi Pesan');
        $this->get(route('about'))->assertOk()->assertSee('AES-256-GCM');
    }

    /** Pengujian 1 - Enkripsi dan dekripsi normal. */
    public function test_scenario_1_encrypt_and_decrypt_normally(): void
    {
        $ciphertext = $this->encryptViaHttp('Halo Dunia', 'rahasia123');

        $this->assertNotEmpty($ciphertext);
        $this->assertStringNotContainsString('Halo Dunia', base64_decode($ciphertext));

        $response = $this->post(route('decrypt.process'), [
            'ciphertext' => $ciphertext,
            'password'   => 'rahasia123',
        ]);

        $response->assertOk();
        $response->assertSee('Dekripsi berhasil');
        $response->assertViewHas('plaintext', 'Halo Dunia');
    }

    /** Pengujian 2 - Password salah. */
    public function test_scenario_2_wrong_password_is_rejected(): void
    {
        $ciphertext = $this->encryptViaHttp('Halo Dunia', 'rahasia123');

        $response = $this->post(route('decrypt.process'), [
            'ciphertext' => $ciphertext,
            'password'   => 'passwordSalah',
        ]);

        $response->assertStatus(422);
        $response->assertSee('Dekripsi gagal');
        $response->assertViewMissing('plaintext');
        $response->assertDontSee('Halo Dunia');
    }

    /** Pengujian 3 - Input kosong. */
    public function test_scenario_3_empty_input_shows_validation_errors(): void
    {
        // Enkripsi: pesan dan password kosong
        $this->post(route('encrypt.process'), ['message' => '', 'password' => ''])
            ->assertStatus(422)
            ->assertSee('Kolom pesan wajib diisi.')
            ->assertSee('Kolom password wajib diisi.')
            ->assertViewMissing('ciphertext');

        // Dekripsi: ciphertext dan password kosong
        $this->post(route('decrypt.process'), ['ciphertext' => '', 'password' => ''])
            ->assertStatus(422)
            ->assertSee('Kolom ciphertext wajib diisi.')
            ->assertSee('Kolom password wajib diisi.')
            ->assertViewMissing('plaintext');
    }

    /** Pengujian 4 - Ciphertext dimodifikasi. */
    public function test_scenario_4_modified_ciphertext_is_rejected(): void
    {
        $ciphertext = $this->encryptViaHttp('Halo Dunia', 'rahasia123');

        // Ubah 1 karakter pada bagian ciphertext ("ct") di dalam paket JSON.
        $package = json_decode(base64_decode($ciphertext), true);
        $ct = base64_decode($package['ct']);
        $ct[0] = chr(ord($ct[0]) ^ 0x01);
        $package['ct'] = base64_encode($ct);
        $tampered = base64_encode(json_encode($package));

        $response = $this->post(route('decrypt.process'), [
            'ciphertext' => $tampered,
            'password'   => 'rahasia123',
        ]);

        $response->assertStatus(422);
        $response->assertSee('Dekripsi gagal');
        $response->assertViewMissing('plaintext');
    }

    /** Tambahan: teks Base64 yang rusak ditolak dengan pesan format tidak valid. */
    public function test_corrupted_base64_is_rejected(): void
    {
        $ciphertext = $this->encryptViaHttp('Halo Dunia', 'rahasia123');

        $response = $this->post(route('decrypt.process'), [
            'ciphertext' => substr($ciphertext, 0, -10), // terpotong
            'password'   => 'rahasia123',
        ]);

        $response->assertStatus(422);
        $response->assertSee('Format ciphertext tidak valid');
        $response->assertViewMissing('plaintext');
    }

    /** Tambahan: password tidak pernah dikembalikan ke halaman hasil. */
    public function test_password_is_not_echoed_in_response(): void
    {
        $response = $this->post(route('encrypt.process'), [
            'message'  => 'Halo Dunia',
            'password' => 'PasswordUnik987',
        ]);

        $response->assertOk();
        $response->assertDontSee('PasswordUnik987');
    }
}
