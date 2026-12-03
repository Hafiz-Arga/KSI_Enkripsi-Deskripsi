const ITERATIONS = 600000;
const MIN_ITERATIONS = 100000;
const MAX_ITERATIONS = 2000000;
const TAG_LENGTH = 16;
const FORMAT_ERROR = 'Format ciphertext tidak valid. Pastikan seluruh hasil enkripsi disalin.';
const AUTH_ERROR = 'Dekripsi gagal. Password salah atau ciphertext telah dimodifikasi.';

function bytesToBase64(bytes) {
    let binary = '';
    for (let offset = 0; offset < bytes.length; offset += 0x8000) {
        binary += String.fromCharCode(...bytes.subarray(offset, offset + 0x8000));
    }

    return btoa(binary);
}

function base64ToBytes(value) {
    const normalized = value.replace(/\s+/g, '');
    const binary = atob(normalized);
    const bytes = Uint8Array.from(binary, character => character.charCodeAt(0));

    if (bytesToBase64(bytes) !== normalized) {
        throw new Error(FORMAT_ERROR);
    }

    return bytes;
}

async function deriveAesKey(password, salt, iterations, usages) {
    const material = await crypto.subtle.importKey(
        'raw',
        new TextEncoder().encode(password),
        'PBKDF2',
        false,
        ['deriveKey']
    );

    return crypto.subtle.deriveKey(
        { name: 'PBKDF2', salt, iterations, hash: 'SHA-256' },
        material,
        { name: 'AES-GCM', length: 256 },
        false,
        usages
    );
}

function randomBytes(length) {
    return crypto.getRandomValues(new Uint8Array(length));
}

async function encryptMessage(message, password) {
    const salt = randomBytes(16);
    const iv = randomBytes(12);
    const key = await deriveAesKey(password, salt, ITERATIONS, ['encrypt']);
    const encrypted = new Uint8Array(await crypto.subtle.encrypt(
        { name: 'AES-GCM', iv, tagLength: TAG_LENGTH * 8 },
        key,
        new TextEncoder().encode(message)
    ));
    const splitAt = encrypted.length - TAG_LENGTH;
    const packageData = {
        v: 1,
        alg: 'AES-256-GCM',
        kdf: 'PBKDF2-HMAC-SHA256',
        iter: ITERATIONS,
        salt: bytesToBase64(salt),
        iv: bytesToBase64(iv),
        tag: bytesToBase64(encrypted.subarray(splitAt)),
        ct: bytesToBase64(encrypted.subarray(0, splitAt)),
    };

    return bytesToBase64(new TextEncoder().encode(JSON.stringify(packageData)));
}

function parsePackage(encoded) {
    try {
        const json = new TextDecoder('utf-8', { fatal: true }).decode(base64ToBytes(encoded));
        const data = JSON.parse(json);

        if (!data || typeof data !== 'object'
            || data.v !== 1
            || data.alg !== 'AES-256-GCM'
            || data.kdf !== 'PBKDF2-HMAC-SHA256'
            || !Number.isInteger(data.iter)
            || data.iter < MIN_ITERATIONS
            || data.iter > MAX_ITERATIONS
            || typeof data.salt !== 'string'
            || typeof data.iv !== 'string'
            || typeof data.tag !== 'string'
            || typeof data.ct !== 'string') {
            throw new Error(FORMAT_ERROR);
        }

        const salt = base64ToBytes(data.salt);
        const iv = base64ToBytes(data.iv);
        const tag = base64ToBytes(data.tag);
        const ciphertext = base64ToBytes(data.ct);

        if (salt.length !== 16 || iv.length !== 12 || tag.length !== TAG_LENGTH || ciphertext.length === 0) {
            throw new Error(FORMAT_ERROR);
        }

        return { iterations: data.iter, salt, iv, tag, ciphertext };
    } catch (error) {
        if (error instanceof Error && error.message === FORMAT_ERROR) {
            throw error;
        }

        throw new Error(FORMAT_ERROR);
    }
}

async function decryptMessage(encoded, password) {
    const data = parsePackage(encoded);
    const key = await deriveAesKey(password, data.salt, data.iterations, ['decrypt']);
    const combined = new Uint8Array(data.ciphertext.length + data.tag.length);
    combined.set(data.ciphertext);
    combined.set(data.tag, data.ciphertext.length);

    try {
        const plaintext = await crypto.subtle.decrypt(
            { name: 'AES-GCM', iv: data.iv, tagLength: TAG_LENGTH * 8 },
            key,
            combined
        );

        return new TextDecoder('utf-8', { fatal: true }).decode(plaintext);
    } catch {
        throw new Error(AUTH_ERROR);
    }
}

document.querySelectorAll('[data-crypto-form]').forEach(form => {
    const mode = form.dataset.cryptoForm;
    const status = document.querySelector('[data-status]');
    const success = document.querySelector('[data-success]');
    const resultCard = document.querySelector('[data-result-card]');
    const result = document.querySelector('[data-result]');

    form.addEventListener('submit', async event => {
        event.preventDefault();
        status.hidden = true;
        success.hidden = true;
        resultCard.hidden = true;

        const formData = new FormData(form);
        const password = formData.get('password');
        const message = formData.get(mode === 'encrypt' ? 'message' : 'ciphertext');

        if (typeof password !== 'string' || typeof message !== 'string' || message.length === 0) {
            status.textContent = 'Pesan dan password wajib diisi.';
            status.hidden = false;
            return;
        }

        if (mode === 'encrypt' && password.length < 8) {
            status.textContent = 'Password harus terdiri dari minimal 8 karakter.';
            status.hidden = false;
            return;
        }

        const submitButton = form.querySelector('[type="submit"]');
        submitButton.disabled = true;

        try {
            result.value = mode === 'encrypt'
                ? await encryptMessage(message, password)
                : await decryptMessage(message, password);
            resultCard.hidden = false;
            success.textContent = mode === 'encrypt'
                ? 'Pesan berhasil dienkripsi.'
                : 'Pesan berhasil didekripsi.';
            success.hidden = false;
        } catch (error) {
            status.textContent = error instanceof Error ? error.message : 'Proses gagal.';
            status.hidden = false;
        } finally {
            submitButton.disabled = false;
        }
    });

    document.querySelector('[data-copy-result]').addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(result.value);
            success.textContent = 'Hasil berhasil disalin.';
            success.hidden = false;
        } catch {
            status.textContent = 'Tidak dapat menyalin otomatis. Silakan salin hasil secara manual.';
            status.hidden = false;
        }
    });
});
