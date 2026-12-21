<?php
declare(strict_types=1);

/** Verschlüsselung gespeicherter Daten (Notizen, IBAN, Anhänge, Unterschriften). Nur Administratoren. */
final class EncryptionController
{
    public function index(): void
    {
        Auth::requireAdmin();
        view('admin/encryption/index', [
            'status' => DataEncryption::status(),
            'problem' => DataEncryption::keyProblem(),
            'enabled' => FieldCrypt::enabled(),
            'fingerprint' => DataEncryption::keyOk() ? Crypto::fingerprint() : '',
            'backup' => (string) Settings::get('encryption_backup_done', ''),
            'auto' => Settings::get('encryption_auto', '') === '1',
        ]);
    }

    public function start(): void
    {
        $user = Auth::requireAdmin();
        if (empty($_POST['confirm_key'])) {
            flash('error', 'Bitte bestätigen Sie, dass der App-Schlüssel gesichert ist.');
            redirect('admin/encryption');
        }
        @set_time_limit(60);
        $r = DataEncryption::run(25, true);
        if (!$r['ok'] || !DataEncryption::status()['all_done']) {
            Settings::set(['encryption_auto' => '1']);
        }
        Audit::log('encryption_start', $r['message'], null, null, $user);
        $msg = $r['message'] . ' (Felder: ' . $r['rows'] . ', Dateien: ' . $r['files'] . ', Einstellungen: ' . $r['settings'] . ')';
        flash($r['ok'] ? 'success' : 'error', $msg);
        redirect('admin/encryption');
    }

    public function toggle(): void
    {
        $user = Auth::requireAdmin();
        $on = !empty($_POST['data_encryption']);
        if ($on && ($p = DataEncryption::keyProblem())) {
            flash('error', $p);
            redirect('admin/encryption');
        }
        Settings::set(['data_encryption' => $on ? '1' : '0']);
        Audit::log('encryption_toggle', 'Verschlüsselung neuer Daten: ' . ($on ? 'ein' : 'aus'), null, null, $user);
        flash('success', 'Gespeichert. Bereits verschlüsselte Daten bleiben lesbar.');
        redirect('admin/encryption');
    }
}
