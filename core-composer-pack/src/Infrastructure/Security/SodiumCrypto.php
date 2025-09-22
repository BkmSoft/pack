<?php
namespace VoltRun\AuthClient\Infrastructure\Security;

use Random\RandomException;
use RuntimeException;
use SodiumException;
use VoltRun\AuthClient\Domain\Contracts\CryptoInterface;

final class SodiumCrypto implements CryptoInterface
{
    public function __construct(private array $config) {}

    /**
     * @throws RandomException
     * @throws SodiumException
     */
    public function encrypt(string $plaintext, ?string $aad = null): string
    {
        $key = $this->key();
        $nonce = random_bytes(SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
        $ct = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($plaintext, $aad ?? '', $nonce, $key);
        return base64_encode($nonce.$ct);
    }

    /**
     * @throws SodiumException
     */
    public function decrypt(string $ciphertext, ?string $aad = null): string
    {
        $blob = base64_decode($ciphertext, true);
        if ($blob === false) throw new RuntimeException('Invalid base64 ciphertext');
        $nlen = SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES;
        $nonce = substr($blob, 0, $nlen);
        $ct    = substr($blob, $nlen);
        $pt = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt($ct, $aad ?? '', $nonce, $this->key());
        if ($pt === false) throw new RuntimeException('Decryption failed');
        return $pt;
    }
    private function key(): string
    {
        $raw = (string)($this->config['crypto']['key'] ?? '');
        if ($raw === '') throw new RuntimeException('Crypto key missing');
        if (str_starts_with($raw,'base64:')) {
            $b = base64_decode(substr($raw,7), true);
            if ($b === false) throw new RuntimeException('Invalid base64 crypto key');
            return $b;
        }
        return $raw;
    }
}
