<?php
/**
 * php/includes/crypto.php
 * -------------------------------------------------------------
 * Handout Protection #13 — Encryption at Rest (AES-256).
 *
 * We encrypt the user's CONTACT NUMBER before it is ever written
 * to the database. The database itself can be dumped/stolen and
 * the contact numbers still cannot be read without ENCRYPTION_KEY,
 * which lives only in config/config.php (never in Git, never in
 * the database).
 *
 * Algorithm: AES-256-CBC
 *   - 256-bit key (32 random bytes), defined once in config.php
 *   - A fresh random 16-byte IV (initialization vector) is
 *     generated for EVERY value we encrypt, so the same phone
 *     number encrypted twice produces two different ciphertexts
 *     (this defeats pattern-matching attacks on the stored data)
 *   - IV is stored ALONGSIDE the ciphertext (it is not a secret,
 *     it just needs to be unique), separated by a colon
 *
 * Stored format:  base64(iv) . ':' . base64(ciphertext)
 * -------------------------------------------------------------
 */

declare(strict_types=1);

define('CRYPTO_CIPHER', 'aes-256-cbc');

/**
 * Encrypt a plaintext string (e.g. a contact number) for storage.
 */
function encryptValue(string $plaintext): string
{
    $ivLength = openssl_cipher_iv_length(CRYPTO_CIPHER);
    $iv = openssl_random_pseudo_bytes($ivLength);

    $ciphertext = openssl_encrypt(
        $plaintext,
        CRYPTO_CIPHER,
        ENCRYPTION_KEY,
        OPENSSL_RAW_DATA,
        $iv
    );

    if ($ciphertext === false) {
        throw new RuntimeException('Encryption failed.');
    }

    return base64_encode($iv) . ':' . base64_encode($ciphertext);
}

/**
 * Decrypt a value previously produced by encryptValue().
 * Returns null if the stored value is malformed or the key
 * does not match (fails closed, never throws a raw error to
 * the browser — see config.php error handling).
 */
function decryptValue(string $stored): ?string
{
    $parts = explode(':', $stored, 2);
    if (count($parts) !== 2) {
        return null;
    }

    [$ivB64, $cipherB64] = $parts;
    $iv         = base64_decode($ivB64, true);
    $ciphertext = base64_decode($cipherB64, true);

    if ($iv === false || $ciphertext === false) {
        return null;
    }

    $plaintext = openssl_decrypt(
        $ciphertext,
        CRYPTO_CIPHER,
        ENCRYPTION_KEY,
        OPENSSL_RAW_DATA,
        $iv
    );

    return $plaintext === false ? null : $plaintext;
}
