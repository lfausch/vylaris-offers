<?php
/**
 * Änderungsprotokoll (CHANGELOG.md im Installationsverzeichnis).
 * Wird mit jedem Update mitgeliefert und beim ersten Aufruf der Administration nach einem Update angezeigt.
 */
declare(strict_types=1);

final class Changelog
{
    private const MAX_SHOWN = 6;

    /**
     * Zerlegt Markdown in Versionen.
     * @return list<array{version:string, date:string, sections:array<string, list<string>>}>
     */
    public static function parse(string $md): array
    {
        $out = [];
        $cur = null;
        $sec = 'Neu';
        foreach (preg_split('/\R/', $md) ?: [] as $line) {
            if (preg_match('/^##\s+v?(\d+(?:\.\d+){0,3}(?:[-+][0-9A-Za-z.-]+)?)\s*(?:[–—-]\s*(.+?))?\s*$/u', $line, $m)) {
                if ($cur !== null) {
                    $out[] = $cur;
                }
                $cur = ['version' => $m[1], 'date' => trim($m[2] ?? ''), 'sections' => []];
                $sec = 'Neu';
            } elseif ($cur !== null && preg_match('/^###\s+(.+?)\s*$/u', $line, $m)) {
                $sec = $m[1];
            } elseif ($cur !== null && preg_match('/^\s*[-*]\s+(.+?)\s*$/u', $line, $m)) {
                $cur['sections'][$sec][] = $m[1];
            } elseif ($cur !== null && $cur['sections'] && preg_match('/^\s{2,}\S/', $line)) {
                // Fortsetzungszeile eines Aufzählungspunkts
                $last = array_key_last($cur['sections'][$sec] ?? []);
                if ($last !== null) {
                    $cur['sections'][$sec][$last] .= ' ' . trim($line);
                }
            }
        }
        if ($cur !== null) {
            $out[] = $cur;
        }
        return $out;
    }

    /** @return list<array{version:string, date:string, sections:array<string, list<string>>}> */
    public static function all(): array
    {
        $f = APP_ROOT . '/CHANGELOG.md';
        return is_file($f) ? self::parse((string) @file_get_contents($f)) : [];
    }

    /**
     * Einträge, die der Benutzer noch nicht gesehen hat (neuere Version als zuletzt bestätigt, höchstens die installierte).
     * Ohne bisherigen Stand wird nur die aktuelle Version angezeigt.
     */
    public static function pending(?string $seen, array $entries, string $current): array
    {
        $new = array_values(array_filter($entries, static fn ($e) => version_compare($e['version'], $current, '<=')
            && ($seen === null || $seen === '' || version_compare($e['version'], $seen, '>'))));
        if (($seen === null || $seen === '') && $new) {
            $new = [$new[0]];
        }
        return array_slice($new, 0, self::MAX_SHOWN);
    }

    public static function pendingFor(?array $user): array
    {
        if (!$user) {
            return [];
        }
        return self::pending($user['changelog_seen'] ?? null, self::all(), APP_VERSION);
    }

    public static function markSeen(int $userId): void
    {
        DB::run('UPDATE users SET changelog_seen = ? WHERE id = ?', [APP_VERSION, $userId]);
    }

    /** Sichere Darstellung: HTML wird maskiert, **fett** und `code` bleiben erhalten. */
    public static function inline(string $text): string
    {
        $h = e($text);
        $h = preg_replace('/\*\*(.+?)\*\*/u', '<strong class="font-semibold text-slate-900">$1</strong>', $h);
        $h = preg_replace('/(?<![*\w])\*([^*\n]+?)\*(?![*\w])/u', '<em>$1</em>', (string) $h);
        $h = preg_replace('/`([^`]+)`/u', '<code class="rounded bg-slate-100 px-1 py-0.5 font-mono text-[12px] text-slate-700">$1</code>', (string) $h);
        return (string) $h;
    }

    /**
     * Release-Notizen eines GitHub-Releases (Markdown aus dem Release-Workflow) als sicheres HTML.
     * Tabelle und Commit-Liste werden weggelassen; Abschnitte, Aufzählungen, Hinweise und Breaking Changes bleiben.
     */
    public static function notesHtml(string $md): string
    {
        $tones = ['emerald' => 'bg-emerald-50 text-emerald-600', 'sky' => 'bg-sky-50 text-sky-600', 'amber' => 'bg-amber-50 text-amber-600', 'rose' => 'bg-rose-50 text-rose-600', 'slate' => 'bg-slate-100 text-slate-500'];
        $out = '';
        $open = false;
        $skip = false;
        $close = static function () use (&$out, &$open): void {
            if ($open) {
                $out .= '</ul>';
                $open = false;
            }
        };
        foreach (preg_split('/\R/', $md) ?: [] as $line) {
            $t = trim($line);
            if ($t === '' || str_starts_with($t, '|')) {
                continue;
            }
            if (preg_match('/^>\s?(.*)$/u', $t, $m)) {
                $close();
                $out .= '<p class="mt-3 flex items-start gap-2 rounded-xl bg-amber-50 px-3.5 py-2.5 text-sm text-amber-800 ring-1 ring-amber-200"><i class="bx bx-info-circle mt-0.5"></i><span>' . self::inline($m[1]) . '</span></p>';
                continue;
            }
            if (preg_match('/^(#{2,3})\s+(.+)$/u', $t, $m)) {
                $close();
                $title = trim($m[2]);
                $skip = str_starts_with($title, 'Commits seit');
                if ($skip || ($m[1] === '##' && str_starts_with($title, 'Änderungen in'))) {
                    continue;
                }
                [$icon, $tone] = self::style($title === 'Breaking Changes' ? 'hinweis' : $title);
                $out .= '<p class="mt-4 flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-slate-500"><span class="grid size-6 place-items-center rounded-lg ' . $tones[$tone] . '"><i class="bx ' . $icon . ' text-sm"></i></span>' . e($title) . '</p>';
                continue;
            }
            if ($skip) {
                continue;
            }
            if (preg_match('/^[-*]\s+(.+)$/u', $t, $m)) {
                if (!$open) {
                    $out .= '<ul class="mt-2 space-y-1.5 pl-8 text-sm leading-relaxed text-slate-600">';
                    $open = true;
                }
                $out .= '<li class="list-disc marker:text-slate-300">' . self::inline($m[1]) . '</li>';
            }
        }
        $close();
        return $out;
    }

    /** Icon und Farbe je Abschnittstitel. */
    public static function style(string $section): array
    {
        return match (mb_strtolower($section)) {
            'neu'       => ['bx-star', 'emerald'],
            'verbessert' => ['bx-trending-up', 'sky'],
            'behoben'   => ['bx-wrench', 'amber'],
            'hinweis', 'wichtig' => ['bx-info-circle', 'rose'],
            default     => ['bx-chevron-right', 'slate'],
        };
    }
}
