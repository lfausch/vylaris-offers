<?php
declare(strict_types=1);

/** Sicherheitsmodi (Verschlüsselung gespeicherter Daten). Nur Administratoren; die Oberfläche liegt in Einstellungen → Sicherheit. */
final class EncryptionController
{
    public function index(): void
    {
        Auth::requireAdmin();
        redirect('admin/settings?tab=security');
    }

    /** Modus wählen und bestehende Daten umwandeln. */
    public function mode(): void
    {
        $user = Auth::requireAdmin();
        $mode = (string) ($_POST['security_mode'] ?? '');
        if (!in_array($mode, FieldCrypt::MODES, true)) {
            flash('error', 'Ungültiger Sicherheitsmodus.');
            redirect('admin/settings?tab=security');
        }
        $current = FieldCrypt::mode();
        if ($mode === $current && empty($_POST['resume'])) {
            flash('success', 'Der Modus «' . DataEncryption::LABELS[$mode] . '» ist bereits aktiv.');
            redirect('admin/settings?tab=security');
        }
        if (empty($_POST['confirm_key'])) {
            flash('error', 'Bitte bestätigen Sie das Kästchen zum Sichern des App-Schlüssels.');
            redirect('admin/settings?tab=security');
        }
        if ($p = DataEncryption::keyProblem()) {
            flash('error', $p);
            redirect('admin/settings?tab=security');
        }
        @set_time_limit(60);
        Settings::set(['security_mode' => $mode, 'data_encryption' => $mode === 'minimal' ? '0' : '1', 'encryption_started' => '1', 'encryption_backup_done' => '']);
        $r = DataEncryption::run(25, true);
        if (!DataEncryption::status()['all_done']) {
            Settings::set(['encryption_auto' => '1']);
        }
        Audit::log('security_mode', 'Sicherheitsmodus: ' . DataEncryption::LABELS[$current] . ' → ' . DataEncryption::LABELS[$mode] . '. ' . $r['message'], null, null, $user);
        flash($r['ok'] ? 'success' : 'error', 'Modus «' . DataEncryption::LABELS[$mode] . '» gewählt. ' . $r['message'] . ' (Felder: ' . $r['rows'] . ', Dateien: ' . $r['files'] . ', Einstellungen: ' . $r['settings'] . ')');
        redirect('admin/settings?tab=security');
    }
}
