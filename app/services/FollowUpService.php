<?php
/**
 * Nachfassen: offene, versendete Offerten ohne Antwort nach X Tagen vorschlagen – mit Mailvorlage.
 * Der Verlauf liegt in status_history (Ereignisse «followup» und «followup_snooze»), es ist keine Schema-Änderung nötig.
 */
declare(strict_types=1);

final class FollowUpService
{
    public static function days(): int
    {
        return max(0, min(90, (int) Settings::get('followup_days')));
    }

    /** Fällige Offerten, geöffnete zuerst. @return list<array> */
    public static function due(): array
    {
        $days = self::days();
        if ($days <= 0) {
            return [];
        }
        $rows = DB::all("SELECT o.id, o.number, o.title, o.total, o.currency, o.sent_at, o.viewed_at, o.valid_until, o.customer_snapshot, o.customer_id,
                c.company, c.first_name, c.last_name, c.email,
                (SELECT MAX(h.created_at) FROM status_history h WHERE h.entity_type = 'offer' AND h.entity_id = o.id AND h.event = 'followup') AS last_followup,
                (SELECT MAX(h.status_to) FROM status_history h WHERE h.entity_type = 'offer' AND h.entity_id = o.id AND h.event = 'followup_snooze') AS snooze_until
            FROM offers o JOIN customers c ON c.id = o.customer_id
            WHERE o.status = 'open' AND o.sent_at IS NOT NULL AND (o.valid_until IS NULL OR o.valid_until >= CURDATE())
            ORDER BY o.sent_at");
        $out = [];
        $today = date('Y-m-d');
        $limit = time() - $days * 86400;
        foreach ($rows as $r) {
            $ref = max(strtotime((string) $r['sent_at']), $r['last_followup'] ? strtotime((string) $r['last_followup']) : 0);
            if ($ref > $limit || ($r['snooze_until'] && (string) $r['snooze_until'] > $today)) {
                continue;
            }
            $r['days_since'] = (int) floor((time() - $ref) / 86400);
            $r['followed_up'] = $r['last_followup'] !== null;
            $out[] = $r;
        }
        usort($out, static fn($a, $b) => [$b['viewed_at'] !== null, $b['days_since']] <=> [$a['viewed_at'] !== null, $a['days_since']]);
        return $out;
    }

    public static function count(): int
    {
        return count(self::due());
    }

    /** Vorschlagstext (ohne Anrede) mit ersetzten Platzhaltern. */
    public static function draft(array $offer): array
    {
        $valid = !empty($offer['valid_until']) ? 'Die Offerte ist noch bis ' . fmt_date($offer['valid_until']) . ' gültig.' : '';
        $text = strtr((string) Settings::get('followup_text'), [
            '{nummer}' => (string) $offer['number'], '{titel}' => (string) $offer['title'],
            '{firma}' => (string) Settings::get('company_name'), '{gueltig}' => $valid,
        ]);
        return ['subject' => 'Rückfrage zu Ihrer Offerte ' . $offer['number'], 'text' => trim(preg_replace("/[ \t]+\n/", "\n", $text) ?? $text)];
    }

    public static function snooze(int $offerId, int $days, array $user): void
    {
        $days = max(1, min(365, $days));
        History::add('offer', $offerId, 'followup_snooze', null, date('Y-m-d', time() + $days * 86400), 'Nachfassen zurückgestellt um ' . $days . ' Tage', false, $user);
    }
}
