<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One SMS sent (or logged in test mode) by the app.
 */
class SmsMessage extends Model
{
    public const STATUS_SENT = 'sent';

    public const STATUS_FAILED = 'failed';

    public const STATUS_TEST = 'test';

    /** Why a message was sent => label shown in the log. */
    public const TYPES = [
        'test' => 'Test',
        'custom' => 'Custom message',
        'rent_due_soon' => 'Rent due soon',
        'rent_due_today' => 'Rent due today',
        'rent_overdue' => 'Rent overdue',
        'rent_still_overdue' => 'Rent still overdue',
        'rent_receipt' => 'Rent receipt',
    ];

    protected $table = 'sms_messages';

    protected $fillable = [
        'tenant_id', 'phone', 'message', 'type', 'reference', 'status',
        'response_code', 'response', 'segments', 'sent_by',
    ];

    protected function casts(): array
    {
        return ['segments' => 'integer'];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    public function typeLabel(): string
    {
        return __(self::TYPES[$this->type] ?? ucfirst(str_replace('_', ' ', $this->type)));
    }
}
