<?php
declare(strict_types=1);

/** Nachfassen bei offenen Offerten ohne Antwort. */
final class FollowUpController
{
    public function index(): void
    {
        Auth::requireUser();
        view('admin/followups/index', ['due' => FollowUpService::due(), 'days' => FollowUpService::days()]);
    }

    public function compose(string $id): void
    {
        Auth::requireUser();
        $offer = $this->offer((int) $id);
        view('admin/followups/compose', ['offer' => $offer, 'draft' => FollowUpService::draft($offer)]);
    }

    public function send(string $id): void
    {
        $user = Auth::requireUser();
        $offer = $this->offer((int) $id);
        $subject = input_str('subject', 190) ?: FollowUpService::draft($offer)['subject'];
        $text = trim((string) input('text', ''));
        if ($text === '') {
            flash('error', 'Bitte geben Sie einen Text ein.');
            redirect('admin/offers/' . $offer['id'] . '/followup');
        }
        if (Notifier::offerFollowUp($offer, $subject, mb_substr($text, 0, 5000))) {
            History::add('offer', (int) $offer['id'], 'followup', null, null, 'Nachgefasst bei ' . ($offer['customer']['email'] ?? ''), false, $user);
            flash('success', 'Die Nachfass-Mail wurde an ' . ($offer['customer']['email'] ?? '') . ' gesendet.');
            redirect('admin/followups');
        }
        flash('error', 'Die E-Mail konnte nicht gesendet werden: ' . Notifier::$lastError);
        redirect('admin/offers/' . $offer['id'] . '/followup');
    }

    public function snooze(string $id): void
    {
        $user = Auth::requireUser();
        $offer = $this->offer((int) $id);
        $days = max(1, min(365, input_int('days') ?: 3));
        FollowUpService::snooze((int) $offer['id'], $days, $user);
        flash('success', $days >= 90 ? 'Nachfassen für diese Offerte ausgeblendet.' : 'Erinnerung in ' . $days . ' Tagen.');
        redirect('admin/followups');
    }

    private function offer(int $id): array
    {
        $o = OfferService::find($id);
        if (!$o || $o['status'] !== 'open') {
            throw new HttpException(404, 'Offene Offerte nicht gefunden.');
        }
        return $o;
    }
}
