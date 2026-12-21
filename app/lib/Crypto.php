<?php
declare(strict_types=1);

/** Symmetrische Verschlüsselung (AES-256-GCM) mit dem App-Schlüssel aus config.php. */
final class Crypto
{
    private static function key(): string
    {
        $key = (string) app_config('app.key', '');
        if (strlen($key) < 32) {
            throw new RuntimeException('Kein gültiger App-Schlüssel in config.php.');
        }
        return hash('sha256', $key, true);
    }

    /** Schlüsselabhängiger Hash (HMAC-SHA256), z. B. für Einmalcodes. */
    public static function hmac(string $data): string
    {
        return hash_hmac('sha256', $data, self::key());
    }

    public static function encrypt(string $plain): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag);
        return 'v1:' . base64_encode($iv . $tag . $cipher);
    }

    public static function decrypt(string $payload): ?string
    {
        if (!str_starts_with($payload, 'v1:')) {
            return null;
        }
        $raw = base64_decode(substr($payload, 3), true);
        if ($raw === false || strlen($raw) < 29) {
            return null;
        }
        $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
        return $plain === false ? null : $plain;
    }

    /** Entschlüsselt «v1:»-Werte; Klartext (Altdaten) und nicht entschlüsselbare Werte bleiben unverändert, nichts geht verloren. */
    public static function decryptOrKeep(string $value): string
    {
        if (!str_starts_with($value, 'v1:')) {
            return $value;
        }
        try {
            return self::decrypt($value) ?? $value;
        } catch (Throwable) {
            return $value;
        }
    }

    public static function isEncrypted(?string $value): bool
    {
        return $value !== null && str_starts_with($value, 'v1:');
    }

    /** Kurzer, nicht umkehrbarer Fingerabdruck des App-Schlüssels (zur Kontrolle, dass der richtige Schlüssel aktiv ist). */
    public static function fingerprint(): string
    {
        return strtoupper(substr(hash('sha256', 'fp|' . bin2hex(self::key())), 0, 8));
    }

    /** Dateiinhalt verschlüsseln: Kennung + IV + Tag + Chiffretext (AES-256-GCM). */
    public const FILE_MAGIC = "VYLENC1\0";

    public static function encryptBytes(string $plain): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag, self::FILE_MAGIC);
        if ($cipher === false) {
            throw new RuntimeException('Verschlüsselung fehlgeschlagen.');
        }
        return self::FILE_MAGIC . $iv . $tag . $cipher;
    }

    public static function isEncryptedBytes(string $data): bool
    {
        return str_starts_with($data, self::FILE_MAGIC);
    }

    /** Gibt den Klartext zurück; Daten ohne Kennung (Altdateien) kommen unverändert zurück. Falscher Schlüssel: Ausnahme. */
    public static function decryptBytes(string $data): string
    {
        if (!self::isEncryptedBytes($data)) {
            return $data;
        }
        $o = strlen(self::FILE_MAGIC);
        if (strlen($data) < $o + 28) {
            throw new RuntimeException('Verschlüsselte Datei ist beschädigt.');
        }
        $plain = openssl_decrypt(substr($data, $o + 28), 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, substr($data, $o, 12), substr($data, $o + 12, 16), self::FILE_MAGIC);
        if ($plain === false) {
            throw new RuntimeException('Datei konnte nicht entschlüsselt werden (falscher App-Schlüssel?).');
        }
        return $plain;
    }
}
