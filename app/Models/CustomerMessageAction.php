<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerMessageAction extends Model
{
    public const LABELS = [
        'invoice' => 'View Invoice',
        'receipt' => 'View Receipt',
        'pay' => 'Pay Now',
        'fitting' => 'Manage Fitting',
        'collection' => 'Confirm Collection',
        'directions' => 'Get Directions',
        'feedback' => 'Leave Feedback',
    ];

    public const EVENTS = [
        'invoice' => ['order_created', 'order_balance_reminder', 'order_ready'],
        'receipt' => ['order_payment'],
        'pay' => ['order_balance_reminder', 'custom_order_progress_update'],
        'fitting' => ['appointment_confirmed', 'appointment_rescheduled', 'appointment_reminder'],
        'collection' => ['order_ready'],
        'directions' => ['order_ready'],
        'feedback' => ['order_completed'],
    ];

    public static function buttonLabel(string $action, string $language): string
    {
        if ($language === 'sw') {
            return match ($action) {
                'invoice' => 'Angalia Ankara',
                'receipt' => 'Angalia Risiti',
                'pay' => 'Lipa Sasa',
                'fitting' => 'Panga Jaribio',
                'collection' => 'Thibitisha Kuchukua',
                'directions' => 'Pata Maelekezo',
                'feedback' => 'Toa Maoni',
            };
        }

        return self::LABELS[$action];
    }

    protected $guarded = ['id'];

    protected $hidden = ['token_digest', 'phone'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'revoked_at' => 'datetime', 'responded_at' => 'datetime', 'response' => 'array'];
    }
}
