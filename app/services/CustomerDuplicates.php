<?php
/** Erkennt ähnliche Kunden (Firma, Name, Telefon) und führt Duplikate zusammen. */
declare(strict_types=1);

final class CustomerDuplicates
{
    private const LEGAL = ['ag', 'gmbh', 'sa', 'sarl', 'sàrl', 'ltd', 'inc', 'co', 'kg', 'ug', 'llc', 'ohg', 'gbr', 'und', 'the'];

    public static function normName(string $s): string
    {
        $s = mb_strtolower(trim($s));
        $s = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $s) ?? $s;
        $parts = array_values(array_filter(preg_split('/\s+/u', $s) ?: [], static fn($t) => $t !== '' && !in_array($t, self::LEGAL, true)));
        return implode(' ', $parts);
    }

    public static function normPhone(?string $p): string
    {
        $d = preg_replace('/\D+/', '', (string) $p) ?? '';
        return strlen($d) >= 7 ? substr($d, -9) : '';
    }

    /** Schlüssel eines Kunden: ['c:firma', 'n:vorname nachname', 'p:telefon' …]. */
    public static function keys(array $c): array
    {
        $keys = [];
        $co = self::normName((string) ($c['company'] ?? ''));
        if (mb_strlen($co) >= 3) {
            $keys[] = 'c:' . $co;
        }
        $nm = self::normName(trim((string) ($c['first_name'] ?? '') . ' ' . (string) ($c['last_name'] ?? '')));
        if ($nm !== '' && str_contains($nm, ' ')) {
            $keys[] = 'n:' . $nm;
        }
        foreach (['phone', 'mobile'] as $f) {
            if (($p = self::normPhone($c[$f] ?? null)) !== '') {
                $keys[] = 'p:' . $p;
            }
        }
        return $keys;
    }

    /** Ähnliche Kunden zu Eingabewerten (für den Hinweis im Formular). */
    public static function similar(array $in, int $excludeId = 0, int $limit = 5): array
    {
        $mine = self::keys($in);
        if (!$mine) {
            return [];
        }
        $out = [];
        foreach (DB::all('SELECT id, customer_no, company, first_name, last_name, email, phone, mobile, city FROM customers WHERE id <> ? AND anonymized_at IS NULL', [$excludeId]) as $c) {
            $hit = array_values(array_intersect($mine, self::keys($c)));
            if ($hit) {
                $c['why'] = self::why($hit[0]);
                $out[] = $c;
                if (count($out) >= $limit) {
                    break;
                }
            }
        }
        return $out;
    }

    private static function why(string $key): string
    {
        return match ($key[0]) { 'c' => 'gleicher Firmenname', 'n' => 'gleicher Name', default => 'gleiche Telefonnummer' };
    }

    /** Gruppen wahrscheinlicher Duplikate (Union-Find über gemeinsame Schlüssel). @return list<array{rows:list<array>,why:string}> */
    public static function groups(): array
    {
        $rows = DB::all("SELECT c.*, (SELECT COUNT(*) FROM offers o WHERE o.customer_id = c.id) AS n_offers, (SELECT COUNT(*) FROM invoices i WHERE i.customer_id = c.id) AS n_invoices FROM customers c WHERE c.anonymized_at IS NULL ORDER BY c.id");
        $parent = [];
        $find = static function (int $x) use (&$parent, &$find): int {
            return $parent[$x] === $x ? $x : ($parent[$x] = $find($parent[$x]));
        };
        $byKey = [];
        $byId = [];
        foreach ($rows as $r) {
            $id = (int) $r['id'];
            $parent[$id] = $id;
            $byId[$id] = $r;
            foreach (self::keys($r) as $k) {
                $byKey[$k][] = $id;
            }
        }
        $why = [];
        foreach ($byKey as $k => $ids) {
            for ($i = 1; $i < count($ids); $i++) {
                $parent[$find($ids[$i])] = $find($ids[0]);
                $why[$find($ids[0])] = self::why($k);
            }
        }
        $groups = [];
        foreach ($byId as $id => $r) {
            $groups[$find($id)][] = $r;
        }
        $out = [];
        foreach ($groups as $root => $g) {
            if (count($g) > 1) {
                $out[] = ['rows' => $g, 'why' => $why[$root] ?? 'ähnliche Angaben'];
            }
        }
        return $out;
    }

    /** Führt $dropId in $keepId zusammen: Belege wechseln den Kunden, der Rest wird in den Notizen vermerkt. */
    public static function merge(int $keepId, int $dropId, ?array $user = null): void
    {
        if ($keepId === $dropId) {
            throw new ValidationException('Bitte wählen Sie zwei verschiedene Kunden.');
        }
        $keep = DB::one('SELECT * FROM customers WHERE id = ?', [$keepId]);
        $drop = DB::one('SELECT * FROM customers WHERE id = ?', [$dropId]);
        if (!$keep || !$drop) {
            throw new ValidationException('Kunde nicht gefunden.');
        }
        DB::tx(static function () use ($keep, $drop, $user): void {
            foreach (['offers', 'orders', 'invoices', 'subscriptions', 'inquiries', 'portal_messages'] as $t) {
                if (DB::val('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', [$t, 'customer_id'])) {
                    DB::exec("UPDATE `$t` SET customer_id = ? WHERE customer_id = ?", [$keep['id'], $drop['id']]);
                }
            }
            DB::exec("DELETE FROM login_tokens WHERE subject_type = 'customer' AND subject_id = ?", [$drop['id']]);
            $note = 'Zusammengeführt am ' . date('d.m.Y') . ' mit ' . $drop['customer_no'] . ' (' . customer_name($drop) . ', ' . $drop['email'] . ')';
            $notes = trim((string) $keep['notes'] . "\n" . $note . ((string) $drop['notes'] !== '' ? "\nNotizen von " . $drop['customer_no'] . ': ' . $drop['notes'] : ''));
            $upd = ['notes' => mb_substr($notes, 0, 10000), 'updated_at' => now()];
            foreach (['phone', 'mobile', 'website', 'vat_id', 'company'] as $f) {
                if (trim((string) $keep[$f]) === '' && trim((string) $drop[$f]) !== '') {
                    $upd[$f] = $drop[$f];
                }
            }
            DB::update('customers', $upd, 'id = :id', [':id' => $keep['id']]);
            DB::exec('DELETE FROM customers WHERE id = ?', [$drop['id']]);
            Audit::log('customer_merged', $drop['customer_no'] . ' → ' . $keep['customer_no'], 'customer', (int) $keep['id'], $user);
        });
    }
}
