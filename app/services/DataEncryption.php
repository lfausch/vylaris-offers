<?php
/**
 * Nachträgliche Verschlüsselung bestehender Daten (Notizen, IBAN, Anhänge, Unterschriften).
 *
 * Sicherheitsprinzipien:
 *  - Nur auf ausdrücklichen Start durch einen Administrator (danach setzt der Cron fort).
 *  - Vorher wird ein Datenbank-Backup erstellt.
 *  - Jeder Wert/jede Datei wird erst verschlüsselt, dann zur Kontrolle wieder entschlüsselt und mit dem Original
 *    verglichen. Nur bei Übereinstimmung wird überschrieben (Dateien über temporäre Datei + rename).
 *  - Idempotent: bereits verschlüsselte Daten werden übersprungen, ein Abbruch ist jederzeit gefahrlos.
 *  - Der Fingerabdruck des App-Schlüssels wird gespeichert; bei abweichendem Schlüssel wird nichts angefasst.
 */
declare(strict_types=1);

final class DataEncryption
{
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

    /** @return array{rows_total:int,rows_done:int,files_total:int,files_done:int,settings_total:int,settings_done:int,all_done:bool} */
    public static function status(): array
    {
        $rt = $rd = 0;
        foreach (FieldCrypt::COLUMNS as $table => $cols) {
            foreach ($cols as $c) {
                $rt += (int) DB::val("SELECT COUNT(*) FROM `$table` WHERE `$c` IS NOT NULL AND `$c` <> ''");
                $rd += (int) DB::val("SELECT COUNT(*) FROM `$table` WHERE `$c` LIKE 'v1:%'");
            }
        }
        [$ft, $fd] = self::fileCounts();
        $iban = (string) (DB::run("SELECT `value` FROM settings WHERE `key` = 'invoice_iban'")->fetchColumn() ?: '');
        $st = $iban !== '' ? 1 : 0;
        $sd = Crypto::isEncrypted($iban) ? 1 : 0;
        return [
            'rows_total' => $rt, 'rows_done' => $rd, 'files_total' => $ft, 'files_done' => $fd,
            'settings_total' => $st, 'settings_done' => $sd,
            'all_done' => $rt === $rd && $ft === $fd && $st === $sd,
        ];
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

    /**
     * Verschlüsselt bis zu $maxSeconds lang Bestehendes. Gibt Zähler zurück.
     * @return array{ok:bool,message:string,rows:int,files:int,settings:int,failed:int,backup:?string}
     */
    public static function run(int $maxSeconds = 20, bool $backup = true): array
    {
        $res = ['ok' => false, 'message' => '', 'rows' => 0, 'files' => 0, 'settings' => 0, 'failed' => 0, 'backup' => null];
        if ($p = self::keyProblem()) {
            $res['message'] = $p;
            return $res;
        }
        // Selbsttest des Schlüssels.
        if (Crypto::decrypt(Crypto::encrypt('vylaris-selftest')) !== 'vylaris-selftest') {
            $res['message'] = 'Selbsttest der Verschlüsselung fehlgeschlagen (OpenSSL/AES-256-GCM nicht verfügbar?). Es wurde nichts verändert.';
            return $res;
        }
        $deadline = microtime(true) + max(3, $maxSeconds);
        if ($backup && Settings::get('encryption_backup_done', '') === '') {
            try {
                $dir = UpdateService::dir();
                $file = $dir . '/vor-verschluesselung-' . date('Ymd-His') . '.sql.gz';
                BackupService::dumpTo($file);
                @chmod($file, 0600);
                $res['backup'] = basename($file);
                Settings::set(['encryption_backup_done' => basename($file)]);
            } catch (Throwable $e) {
                $res['message'] = 'Das Sicherheits-Backup konnte nicht erstellt werden – es wurde nichts verändert: ' . $e->getMessage();
                return $res;
            }
        }
        Settings::set(['encryption_key_fp' => Crypto::fingerprint(), 'data_encryption' => '1']);

        // Einstellungen (IBAN)
        $iban = (string) (DB::run("SELECT `value` FROM settings WHERE `key` = 'invoice_iban'")->fetchColumn() ?: '');
        if ($iban !== '' && !Crypto::isEncrypted($iban)) {
            $enc = Crypto::encrypt($iban);
            if (Crypto::decrypt($enc) === $iban) {
                DB::exec("UPDATE settings SET `value` = ? WHERE `key` = 'invoice_iban' AND `value` = ?", [$enc, $iban]);
                $res['settings']++;
            } else {
                $res['failed']++;
            }
        }

        // Datenbankfelder
        foreach (FieldCrypt::COLUMNS as $table => $cols) {
            foreach ($cols as $c) {
                while (microtime(true) < $deadline) {
                    $rows = DB::run("SELECT id, `$c` AS v FROM `$table` WHERE `$c` IS NOT NULL AND `$c` <> '' AND `$c` NOT LIKE 'v1:%' ORDER BY id LIMIT 200")->fetchAll();
                    if (!$rows) {
                        break;
                    }
                    $progress = 0;
                    foreach ($rows as $r) {
                        $enc = Crypto::encrypt((string) $r['v']);
                        if (Crypto::decrypt($enc) !== (string) $r['v']) {
                            $res['failed']++;
                            continue;
                        }
                        $n = DB::exec("UPDATE `$table` SET `$c` = ? WHERE id = ? AND `$c` = ?", [$enc, $r['id'], $r['v']]);
                        $res['rows'] += $n;
                        $progress += $n;
                    }
                    if ($progress === 0) {
                        break; // nichts mehr veränderbar (z. B. gleichzeitige Änderung) – im nächsten Lauf erneut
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
            if (Crypto::isEncryptedBytes($raw)) {
                continue;
            }
            try {
                $enc = Crypto::encryptBytes($raw);
                if (Crypto::decryptBytes($enc) !== $raw) {
                    throw new RuntimeException('Kontrolle fehlgeschlagen');
                }
                $tmp = $f . '.tmp' . bin2hex(random_bytes(4));
                if (file_put_contents($tmp, $enc) !== strlen($enc) || !@rename($tmp, $f)) {
                    @unlink($tmp);
                    throw new RuntimeException('Schreiben fehlgeschlagen');
                }
                @chmod($f, 0640);
                $res['files']++;
            } catch (Throwable $e) {
                $res['failed']++;
            }
        }

        $st = self::status();
        $res['ok'] = $res['failed'] === 0;
        $res['message'] = $st['all_done']
            ? 'Alle bestehenden Daten sind verschlüsselt.'
            : ($res['failed'] > 0 ? $res['failed'] . ' Element(e) konnten nicht verschlüsselt werden und blieben unverändert.' : 'Teilweise verschlüsselt – bitte erneut starten (Zeitlimit).');
        if ($res['rows'] + $res['files'] + $res['settings'] > 0) {
            Audit::log('encryption_run', "Verschlüsselt: {$res['rows']} Felder, {$res['files']} Dateien, {$res['settings']} Einstellungen", null, null, null);
        }
        return $res;
    }

    /** Cron: setzt eine vom Administrator gestartete Verschlüsselung fort. */
    public static function cron(): string
    {
        if (Settings::get('encryption_auto', '') !== '1') {
            return 'Datenverschlüsselung: nicht gestartet';
        }
        $r = self::run(25, false);
        if (self::status()['all_done']) {
            Settings::set(['encryption_auto' => '']);
        }
        return 'Datenverschlüsselung: ' . $r['message'];
    }
}
