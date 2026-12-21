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
    public const MODES = ['minimal', 'standard', 'maximum'];

    /** Standard: Tabelle => Spalten mit Notizen (Freitext, personenbezogen). */
    public const COLUMNS_STANDARD = [
        'customers' => ['notes'],
        'orders'    => ['internal_note'],
        'offers'    => ['response_note'],
    ];

    /** Zusätzlich im Modus «Maximum». Nur Spalten, nach denen nie per SQL gesucht oder sortiert wird (Typ TEXT/LONGTEXT, ab Schema 16). */
    public const COLUMNS_EXTENDED = [
        'customers'       => ['phone', 'mobile', 'website', 'vat_id', 'address_extra'],
        'offers'          => ['customer_snapshot', 'delivery_address', 'signer_name', 'signer_email', 'response_name'],
        'invoices'        => ['customer_snapshot', 'delivery_address', 'payment_note'],
        'orders'          => ['customer_message', 'access_info', 'download_url', 'delivery_email', 'ship_company', 'ship_name', 'ship_street', 'ship_extra'],
        'portal_messages' => ['body'],
    ];

    /** Alle jemals verschlüsselbaren Spalten (zum Lesen und für die Umwandlung). */
    public static function allColumns(): array
    {
        return array_merge_recursive(self::COLUMNS_STANDARD, self::COLUMNS_EXTENDED);
    }

    /** Aktiver Modus: minimal | standard | maximum. Ältere Installationen: «off» bzw. data_encryption = 0 entspricht «minimal».
     *  Hochsensible Geheimnisse (Zugangsdaten, 2FA-, Webhook- und Monitoring-Geheimnisse) sind in jedem Modus verschlüsselt, Passwörter und Token gehasht. */
    public static function mode(): string
    {
        try {
            $m = (string) Settings::get('security_mode', '');
            if ($m === 'off') {
                return 'minimal'; // bis 3.4 «Aus»
            }
            if (in_array($m, self::MODES, true)) {
                return $m;
            }
            return Settings::get('data_encryption', '1') === '0' ? 'minimal' : 'standard';
        } catch (Throwable) {
            return 'standard';
        }
    }

    public static function columnsFor(string $mode): array
    {
        return match ($mode) {
            'maximum' => self::allColumns(),
            'standard' => self::COLUMNS_STANDARD,
            default => [],
        };
    }

    public static function enabled(): bool
    {
        return self::mode() !== 'minimal' && strlen((string) app_config('app.key', '')) >= 32;
    }

    public static function columnNames(): array
    {
        return array_values(array_unique(array_merge(...array_values(self::allColumns()))));
    }

    /** Verschlüsselt die geschützten Spalten eines Schreibvorgangs (leere Werte und bereits verschlüsselte bleiben). */
    public static function encryptRow(string $table, array $data): array
    {
        if (!self::enabled()) {
            return $data;
        }
        $cols = self::columnsFor(self::mode())[$table] ?? [];
        foreach ($cols as $col) {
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
