<?php
/**
 * Umwandlung gespeicherter Daten auf den gewählten Sicherheitsmodus (off | standard | maximum), in beide Richtungen.
 *
 *  - minimal:  nur hochsensible Geheimnisse (immer verschlüsselt); Notizen, IBAN und Dateien werden entschlüsselt.
 *  - standard: Notizen, IBAN, Anhänge und Unterschriften verschlüsselt.
 *  - maximum:  zusätzlich Telefon, Adressen, Kundenstamm-Schnappschüsse, Portal-Nachrichten usw. (siehe FieldCrypt).
 *
 * Sicherheitsprinzipien:
 *  - Nur auf ausdrücklichen Start durch einen Administrator (danach setzt der Cron fort).
 *  - Vorher wird ein Datenbank-Backup erstellt.
 *  - Jeder Wert/jede Datei wird vor dem Überschreiben geprüft (Round-Trip bzw. erfolgreiche Authentifizierung).
 *  - Idempotent und abbruchsicher; Dateien über temporäre Datei + rename, Datenbankwerte nur wenn unverändert (optimistisch).
 *  - Der Fingerabdruck des App-Schlüssels wird gespeichert; bei abweichendem Schlüssel wird nichts angefasst.
 */
declare(strict_types=1);

final class DataEncryption
{
    public const LABELS = ['minimal' => 'Minimal', 'standard' => 'Standard', 'maximum' => 'Maximum'];

    public static function keyOk(): bool
    {
        return strlen((string) app_config('app.key', '')) >= 32;
    }

    /** null = in Ordnung, sonst Fehlermeldung. */
    public static function keyProblem(): ?string
    {
        if (!self::keyOk()) {
            return 'Der App-Schlüssel (app.key in app/config.php) fehlt oder ist kürzer als 32 Zeichen.';
        }
        $stored = (string) Settings::get('encryption_key_fp', '');
        if ($stored !== '' && $stored !== Crypto::fingerprint()) {
            return 'Der App-Schlüssel stimmt nicht mit dem Schlüssel überein, mit dem die Daten verschlüsselt wurden (Fingerabdruck ' . $stored . ', aktuell ' . Crypto::fingerprint() . ').';
        }
        return null;
    }

    /** Soll eine Spalte im Zielmodus verschlüsselt sein? */
    private static function wanted(string $table, string $col, string $mode): bool
    {
        return in_array($col, FieldCrypt::columnsFor($mode)[$table] ?? [], true);
    }

    /**
     * Fortschritt je Bereich für den aktuellen Modus: [Bezeichnung, erledigt, gesamt].
     * @return array{areas:array<int,array{0:string,1:int,2:int}>,all_done:bool}
     */
    public static function status(): array
    {
        $mode = FieldCrypt::mode();
        $groups = ['Notizen' => FieldCrypt::COLUMNS_STANDARD, 'Personen- und Inhaltsfelder (Maximum)' => FieldCrypt::COLUMNS_EXTENDED];
        $areas = [];
        foreach ($groups as $label => $cols) {
            $t = $d = 0;
            foreach ($cols as $table => $list) {
                foreach ($list as $c) {
                    $nonEmpty = (int) DB::val("SELECT COUNT(*) FROM `$table` WHERE `$c` IS NOT NULL AND `$c` <> ''");
                    $enc = (int) DB::val("SELECT COUNT(*) FROM `$table` WHERE `$c` LIKE 'v1:%'");
                    $t += $nonEmpty;
                    $d += self::wanted($table, $c, $mode) ? $enc : $nonEmpty - $enc;
                }
            }
            $areas[] = [$label, $d, $t];
        }
        $iban = (string) (DB::run("SELECT `value` FROM settings WHERE `key` = 'invoice_iban'")->fetchColumn() ?: '');
        $areas[] = ['Bankverbindung (IBAN)', $iban === '' ? 0 : ((Crypto::isEncrypted($iban) === ($mode !== 'minimal')) ? 1 : 0), $iban === '' ? 0 : 1];
        [$ft, $fd] = self::fileCounts();
        $areas[] = ['Anhänge und Unterschriften', $mode === 'minimal' ? $ft - $fd : $fd, $ft];
        $all = true;
        foreach ($areas as [, $d, $t]) {
            $all = $all && $d === $t;
        }
        return ['areas' => $areas, 'all_done' => $all];
    }

    /** @return array{0:int,1:int} [gesamt, verschlüsselt] */
    private static function fileCounts(): array
    {
        $t = $d = 0;
        foreach (self::files() as $f) {
            $t++;
            $fh = @fopen($f, 'rb');
            $head = $fh ? (string) fread($fh, strlen(Crypto::FILE_MAGIC)) : '';
            if ($fh) {
                fclose($fh);
            }
            if ($head === Crypto::FILE_MAGIC) {
                $d++;
            }
        }
        return [$t, $d];
    }

    /** @return string[] */
    private static function files(): array
    {
        $out = [];
        foreach (['files', 'signatures'] as $sub) {
            $dir = APP_ROOT . '/storage/uploads/' . $sub;
            foreach (is_dir($dir) ? (scandir($dir) ?: []) : [] as $f) {
                if ($f[0] !== '.' && is_file("$dir/$f") && !str_contains($f, '.tmp')) {
                    $out[] = "$dir/$f";
                }
            }
        }
        return $out;
    }

    /** Wandelt auf den aktuell gespeicherten Modus um (siehe FieldCrypt::mode()). */
    public static function run(int $maxSeconds = 20, bool $backup = true): array
    {
        $mode = FieldCrypt::mode();
        $res = ['ok' => false, 'message' => '', 'rows' => 0, 'files' => 0, 'settings' => 0, 'failed' => 0, 'backup' => null];
        if ($p = self::keyProblem()) {
            $res['message'] = $p;
            return $res;
        }
        if (Crypto::decrypt(Crypto::encrypt('vylaris-selftest')) !== 'vylaris-selftest') {
            $res['message'] = 'Selbsttest der Verschlüsselung fehlgeschlagen (OpenSSL/AES-256-GCM nicht verfügbar?). Es wurde nichts verändert.';
            return $res;
        }
        $deadline = microtime(true) + max(3, $maxSeconds);
        if ($backup && Settings::get('encryption_backup_done', '') === '') {
            try {
                $file = UpdateService::dir() . '/vor-umstellung-' . date('Ymd-His') . '.sql.gz';
                BackupService::dumpTo($file);
                @chmod($file, 0600);
                $res['backup'] = basename($file);
                Settings::set(['encryption_backup_done' => basename($file)]);
            } catch (Throwable $e) {
                $res['message'] = 'Das Sicherheits-Backup konnte nicht erstellt werden – es wurde nichts verändert: ' . $e->getMessage();
                return $res;
            }
        }
        Settings::set(['encryption_key_fp' => Crypto::fingerprint()]);
        $encrypt = $mode !== 'minimal';

        // IBAN
        $iban = (string) (DB::run("SELECT `value` FROM settings WHERE `key` = 'invoice_iban'")->fetchColumn() ?: '');
        if ($iban !== '' && Crypto::isEncrypted($iban) !== $encrypt) {
            if ($encrypt) {
                $new = Crypto::encrypt($iban);
                $ok = Crypto::decrypt($new) === $iban;
            } else {
                $new = Crypto::decrypt($iban);
                $ok = $new !== null && $new !== '';
            }
            if ($ok) {
                DB::exec("UPDATE settings SET `value` = ? WHERE `key` = 'invoice_iban' AND `value` = ?", [$new, $iban]);
                $res['settings']++;
            } else {
                $res['failed']++;
            }
        }

        // Datenbankfelder: Spalten im Zielzustand verschlüsseln, alle anderen entschlüsseln.
        foreach (FieldCrypt::allColumns() as $table => $cols) {
            foreach ($cols as $c) {
                $want = self::wanted($table, $c, $mode);
                $cond = $want ? "`$c` IS NOT NULL AND `$c` <> '' AND `$c` NOT LIKE 'v1:%'" : "`$c` LIKE 'v1:%'";
                $last = 0;
                while (microtime(true) < $deadline) {
                    $rows = DB::run("SELECT id, `$c` AS v FROM `$table` WHERE id > ? AND $cond ORDER BY id LIMIT 200", [$last])->fetchAll();
                    if (!$rows) {
                        break;
                    }
                    foreach ($rows as $r) {
                        $last = (int) $r['id'];
                        $old = (string) $r['v'];
                        if ($want) {
                            $new = Crypto::encrypt($old);
                            $ok = Crypto::decrypt($new) === $old;
                        } else {
                            $new = Crypto::decrypt($old);
                            $ok = $new !== null;
                        }
                        if (!$ok) {
                            $res['failed']++;
                            continue;
                        }
                        $res['rows'] += DB::exec("UPDATE `$table` SET `$c` = ? WHERE id = ? AND `$c` = ?", [$new, $r['id'], $old]);
                    }
                }
            }
        }

        // Dateien
        foreach (self::files() as $f) {
            if (microtime(true) >= $deadline) {
                break;
            }
            $raw = @file_get_contents($f);
            if ($raw === false) {
                $res['failed']++;
                continue;
            }
            if (Crypto::isEncryptedBytes($raw) === $encrypt) {
                continue;
            }
            try {
                if ($encrypt) {
                    $out = Crypto::encryptBytes($raw);
                    if (Crypto::decryptBytes($out) !== $raw) {
                        throw new RuntimeException('Kontrolle fehlgeschlagen');
                    }
                } else {
                    $out = Crypto::decryptBytes($raw);
                }
                $tmp = $f . '.tmp' . bin2hex(random_bytes(4));
                if (file_put_contents($tmp, $out) !== strlen($out) || !@rename($tmp, $f)) {
                    @unlink($tmp);
                    throw new RuntimeException('Schreiben fehlgeschlagen');
                }
                @chmod($f, 0640);
                $res['files']++;
            } catch (Throwable) {
                $res['failed']++;
            }
        }

        $done = self::status()['all_done'];
        $res['ok'] = $res['failed'] === 0;
        $res['message'] = $done
            ? 'Alle Daten entsprechen dem Modus «' . self::LABELS[$mode] . '».'
            : ($res['failed'] > 0 ? $res['failed'] . ' Element(e) konnten nicht umgewandelt werden und blieben unverändert.' : 'Teilweise umgewandelt – der Cron setzt fort (oder erneut starten).');
        if ($res['rows'] + $res['files'] + $res['settings'] > 0) {
            Audit::log('encryption_run', "Modus {$mode}: {$res['rows']} Felder, {$res['files']} Dateien, {$res['settings']} Einstellungen umgewandelt", null, null, null);
        }
        return $res;
    }

    /**
     * Cron: setzt eine gestartete Umwandlung fort. In den Modi «standard» und «maximum» werden ausserdem Daten nachgezogen,
     * die über interne SQL-Pfade unverschlüsselt entstanden sind.
     */
    public static function cron(): string
    {
        $mode = FieldCrypt::mode();
        $auto = Settings::get('encryption_auto', '') === '1';
        if (!$auto && Settings::get('encryption_started', '') !== '1') {
            return 'Datenverschlüsselung: Umwandlung nicht gestartet';
        }
        if (!$auto && $mode === 'minimal') {
            return 'Datenverschlüsselung: Modus Minimal';
        }
        if (!$auto && self::status()['all_done']) {
            return 'Datenverschlüsselung: Modus ' . self::LABELS[$mode] . ', alles aktuell';
        }
        $r = self::run(25, false);
        if (self::status()['all_done']) {
            Settings::set(['encryption_auto' => '']);
        }
        return 'Datenverschlüsselung: ' . $r['message'];
    }
}
