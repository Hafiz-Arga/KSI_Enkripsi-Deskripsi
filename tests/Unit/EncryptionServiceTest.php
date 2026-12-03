<?php

namespace Tests\Unit;

use App\Services\EncryptionService;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Unit Test untuk logika kriptografi (tanpa HTTP).
 * Iterasi diisi langsung (100.000) supaya tidak bergantung pada config Laravel
 * dan supaya test berjalan cepat.
 */
class EncryptionServiceTest extends TestCase
{
    private EncryptionService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new EncryptionService(100000);
    }

    /** Pengujian 1: enkripsi lalu dekripsi kembali menghasilkan pesan asli. */
    public function test_encrypt_then_decrypt_returns_original_message(): void
    {
        $ciphertext = $this->service->encrypt('Halo Dunia', 'rahasia123');

        $this->assertNotSame('Halo Dunia', $ciphertext);
        $this->assertStringNotContainsString('rahasia123', base64_decode($ciphertext));
        $this->assertSame('Halo Dunia', $this->service->decrypt($ciphertext, 'rahasia123'));
    }

    /** Paket berisi komponen dengan panjang yang benar. */
    public function test_package_contains_correct_component_lengths(): void
    {
        $package = json_decode(base64_decode($this->service->encrypt('Halo Dunia', 'rahasia123')), true);

        $this->assertSame(16, strlen(base64_decode($package['salt'])));
        $this->assertSame(12, strlen(base64_decode($package['iv'])));
        $this->assertSame(16, strlen(base64_decode($package['tag'])));
        $this->assertArrayNotHasKey('password', $package);
        $this->assertArrayNotHasKey('key', $package);
    }

    /** Setiap enkripsi memakai salt dan IV baru. */
    public function test_each_encryption_uses_new_salt_and_iv(): void
    {
        $a = json_decode(base64_decode($this->service->encrypt('Halo Dunia', 'rahasia123')), true);
        $b = json_decode(base64_decode($this->service->encrypt('Halo Dunia', 'rahasia123')), true);

        $this->assertNotSame($a['salt'], $b['salt']);
        $this->assertNotSame($a['iv'], $b['iv']);
        $this->assertNotSame($a['ct'], $b['ct']);
    }

    /** Pengujian 2: password salah ditolak. */
    public function test_wrong_password_is_rejected(): void
    {
        $ciphertext = $this->service->encrypt('Halo Dunia', 'rahasia123');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(EncryptionService::ERROR_AUTH);

        $this->service->decrypt($ciphertext, 'passwordSalah');
    }

    /** Pengujian 4: ciphertext yang dimodifikasi ditolak (integritas gagal). */
    public function test_modified_ciphertext_is_rejected(): void
    {
        $package = json_decode(base64_decode($this->service->encrypt('Halo Dunia', 'rahasia123')), true);

        // Balik 1 bit pada byte pertama ciphertext.
        $ct = base64_decode($package['ct']);
        $ct[0] = chr(ord($ct[0]) ^ 0x01);
        $package['ct'] = base64_encode($ct);
        $tampered = base64_encode(json_encode($package));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(EncryptionService::ERROR_AUTH);

        $this->service->decrypt($tampered, 'rahasia123');
    }

    /** Authentication tag yang diubah juga ditolak. */
    public function test_modified_tag_is_rejected(): void
    {
        $package = json_decode(base64_decode($this->service->encrypt('Halo Dunia', 'rahasia123')), true);

        $tag = base64_decode($package['tag']);
        $tag[15] = chr(ord($tag[15]) ^ 0x80);
        $package['tag'] = base64_encode($tag);

        $this->expectException(RuntimeException::class);
        $this->service->decrypt(base64_encode(json_encode($package)), 'rahasia123');
    }

    /** Teks yang bukan paket SecureMessage ditolak sebagai format tidak valid. */
    public function test_invalid_format_is_rejected(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(EncryptionService::ERROR_FORMAT);

        $this->service->decrypt('ini-bukan-ciphertext!!!', 'rahasia123');
    }
}
