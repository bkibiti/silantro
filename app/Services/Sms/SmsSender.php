<?php

namespace App\Services\Sms;

use App\Models\SmsMessage;
use App\Models\SmsUsageSummary;
use App\Models\Tenant;

/**
 * Sends an SMS through the gateway and saves it in the message log. Everything in the app
 * that sends SMS goes through here, so every message is recorded.
 */
class SmsSender
{
    public function __construct(private MshastraGateway $gateway) {}

    /**
     * Send to the tenant's chosen number(s): main, second or both (see Tenant::smsNumbers).
     * The second number's reference gets "#2", so each number is protected from repeats
     * on its own.
     *
     * @return array<int, SmsMessage> one per number; empty when the tenant has no valid number
     */
    public function sendToTenant(Tenant $tenant, string $text, string $type = 'custom', ?string $reference = null): array
    {
        $main = Tenant::normalizePhone($tenant->phone);
        $sent = [];

        foreach ($tenant->smsNumbers() as $number) {
            $ref = $reference === null ? null : ($number === $main ? $reference : $reference.'#2');
            $sent[] = $this->send($number, $text, $type, $tenant, $ref);
        }

        return $sent;
    }

    /**
     * @param  string|null  $reference  a key such as "house:123:soon"; with one, a message that
     *                                  was already sent (or logged in test mode) is not sent again
     */
    public function send(string $phone, string $text, string $type = 'custom', ?Tenant $tenant = null, ?string $reference = null): SmsMessage
    {
        if ($reference !== null) {
            $previous = SmsMessage::where('reference', $reference)
                ->whereIn('status', [SmsMessage::STATUS_SENT, SmsMessage::STATUS_TEST])
                ->first();

            if ($previous) {
                return $previous;
            }
        }

        $result = $this->gateway->send($phone, $text);
        $segments = MshastraGateway::segments(trim($text));
        $status = ! $result['ok'] ? SmsMessage::STATUS_FAILED : ($result['test'] ? SmsMessage::STATUS_TEST : SmsMessage::STATUS_SENT);

        $sms = SmsMessage::create([
            'tenant_id' => $tenant?->id,
            'phone' => $result['phone'] ?? mb_substr($phone, 0, 20),
            'message' => trim($text),
            'type' => $type,
            'reference' => $reference,
            'status' => $status,
            'response_code' => $result['code'],
            'response' => mb_substr($result['message'], 0, 255),
            'segments' => $segments,
            'sent_by' => auth()->id(),
        ]);

        // Kept permanently, independent of sms_messages, so the log clean-up never loses a count.
        SmsUsageSummary::record($sms->created_at, $status, $segments);

        return $sms;
    }
}
