<?php
/**
 * Verschlüsselung einzelner Datenbankfelder mit dem App-Schlüssel (AES-256-GCM, «v1:»-Format).
 *
 * Schreiben: DB::insert/update verschlüsseln die hier gelisteten Spalten (wenn die Verschlüsselung aktiv ist).
 * Lesen: DB::all/one entschlüsseln automatisch. Klartext aus der Zeit vor der Verschlüsselung wird unverändert
 * gelesen (Altdaten gehen nie verloren) und von DataEncryption nachträglich verschlüsselt.
 */
declare(strict_types=1);

final class FieldCrypt
{
    /** Tabelle => Spalten mit personenbezogenen Notizen. */
    public const COLUMNS = [
        'customers' => ['notes'],
        'orders'    => ['internal_note'],
        'offers'    => ['response_note'],
    ];

    public static function enabled(): bool
    {
        try {
            return Settings::get('data_encryption', '1') === '1' && strlen((string) app_config('app.key', '')) >= 32;
        } catch (Throwable) {
            return false;
        }
    }

    public static function columnNames(): array
    {
        return array_values(array_unique(array_merge(...array_values(self::COLUMNS))));
    }

    /** Verschlüsselt die geschützten Spalten eines Schreibvorgangs (leere Werte und bereits verschlüsselte bleiben). */
    public static function encryptRow(string $table, array $data): array
    {
        if (!isset(self::COLUMNS[$table]) || !self::enabled()) {
            return $data;
        }
        foreach (self::COLUMNS[$table] as $col) {
            if (array_key_exists($col, $data) && is_string($data[$col]) && $data[$col] !== '' && !Crypto::isEncrypted($data[$col])) {
                $data[$col] = Crypto::encrypt($data[$col]);
            }
        }
        return $data;
    }

    public static function decryptRow(array $row): array
    {
        foreach (self::columnNames() as $col) {
            if (isset($row[$col]) && is_string($row[$col]) && str_starts_with($row[$col], 'v1:')) {
                $row[$col] = Crypto::decryptOrKeep($row[$col]);
            }
        }
        return $row;
    }

    public static function decryptRows(array $rows): array
    {
        return array_map([self::class, 'decryptRow'], $rows);
    }
}
