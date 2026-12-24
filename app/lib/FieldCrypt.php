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

    /** Zusätzlich im Modus «Maximum»: alle Personen- und Inhaltsfelder. Suche und Sortierung sind in diesem Modus abgeschaltet (siehe search_off()).
     *  Unverschlüsselt bleiben nur technische Felder, die Berechnungen und Abläufe brauchen (Nummern, Beträge, Daten, Status, Verknüpfungen).
     *  Spalten müssen TEXT/LONGTEXT sein (ab Schema 17). Suche nach Kunden-E-Mail läuft über findRow(). */
    public const COLUMNS_EXTENDED = [
        'customers'        => ['company', 'first_name', 'last_name', 'street', 'zip', 'city', 'email', 'phone', 'mobile', 'website', 'vat_id', 'address_extra'],
        'offers'           => ['title', 'intro', 'footer', 'customer_snapshot', 'delivery_address', 'signer_name', 'signer_email', 'response_name'],
        'offer_items'      => ['title', 'description'],
        'invoices'         => ['title', 'intro', 'footer', 'payment_info', 'customer_snapshot', 'delivery_address', 'payment_note'],
        'invoice_items'    => ['title', 'description'],
        'invoice_payments' => ['reference', 'note'],
        'orders'           => ['title', 'customer_message', 'access_info', 'download_url', 'delivery_email', 'ship_company', 'ship_name', 'ship_street', 'ship_extra', 'ship_zip', 'ship_city'],
        'status_history'   => ['note'],
        'portal_messages'  => ['body'],
    ];

    /** Maximum: Suche und Sortierung nach Inhalten sind nicht möglich (alles verschlüsselt). */
    public static function searchOff(): bool
    {
        return self::enabled() && self::mode() === 'maximum';
    }

    /**
     * Zeile anhand eines (möglicherweise verschlüsselten) Spaltenwerts finden, z. B. Kunde per E-Mail.
     * Erst direkter Vergleich (Klartext), dann Abgleich der verschlüsselten Zeilen nach Entschlüsselung (ohne Gross-/Kleinschreibung).
     * $where nutzt nur «?»-Platzhalter.
     */
    public static function findRow(string $table, string $col, string $value, string $where = '1=1', array $params = [], ?int $exceptId = null): ?array
    {
        $value = trim($value);
        if ($value === '' || !preg_match('/^[a-z_]+$/', $table . $col)) {
            return null;
        }
        $ex = $exceptId !== null ? ' AND id <> ?' : '';
        $p = array_merge([$value], $params, $exceptId !== null ? [$exceptId] : []);
        $row = DB::one("SELECT * FROM `$table` WHERE `$col` = ? AND ($where)$ex LIMIT 1", $p);
        if ($row) {
            return $row;
        }
        $p = array_merge($params, $exceptId !== null ? [$exceptId] : []);
        $want = mb_strtolower($value);
        foreach (DB::run("SELECT id, `$col` AS v FROM `$table` WHERE `$col` LIKE 'v1:%' AND ($where)$ex", $p)->fetchAll() as $r) {
            if (mb_strtolower(trim((string) Crypto::decryptOrKeep((string) $r['v']))) === $want) {
                return DB::one("SELECT * FROM `$table` WHERE id = ?", [(int) $r['id']]);
            }
        }
        return null;
    }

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
