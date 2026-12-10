<?php
/** Erkennt gleichzeitige Änderungen (zwei Personen bearbeiten denselben Datensatz). */
declare(strict_types=1);

final class VersionGuard
{
    /** Tabellen, deren Version abgefragt werden darf. */
    private const TABLES = ['customer' => 'customers', 'doc_template' => 'doc_templates'];

    public static function table(string $type): ?string
    {
        return self::TABLES[$type] ?? null;
    }

    /** Meldung, wenn der Datensatz seit dem Öffnen des Formulars geändert wurde, sonst null. */
    public static function conflict(string $seen, ?string $current): ?string
    {
        if ($seen === '' || $seen === (string) $current) {
            return null;
        }
        return 'Jemand anderes hat ihn seit dem Öffnen gespeichert (' . ($current ? fmt_datetime($current) : 'zuvor') . '). Ihre Eingaben stehen noch im Formular. Prüfen Sie die Änderung (Seite in einem neuen Tab öffnen) und speichern Sie erneut, um sie zu überschreiben.';
    }
}
