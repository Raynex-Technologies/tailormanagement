<?php

namespace App\Models;

use App\Enums\SmsStatus;
use App\Models\Concerns\BranchScoped;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Query\Builder as QueryBuilder;

class SmsLog extends Model
{
    use BranchScoped, HasFactory, SoftDeletes;

    protected $fillable = [
        'branch_id',
        'provider',
        'template_code',
        'to',
        'message',
        'status',
        'skip_reason',
        'provider_message_id',
        'whatsapp_message_id',
        'provider_response',
        'reference_type',
        'reference_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => SmsStatus::class,
        ];
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    protected function message(): Attribute
    {
        return Attribute::get(fn (?string $value) => $this->template_code === 'booking_verification'
            ? '[Verification code redacted]' : $value);
    }

    protected function providerResponse(): Attribute
    {
        return Attribute::get(function (?string $value): ?string {
            if ($this->template_code !== 'booking_verification' || $value === null) {
                return $value;
            }

            return json_encode(array_intersect_key(json_decode($value, true) ?: [], array_flip(['http_status', 'outcome_unknown', 'skipped', 'reason'])));
        });
    }

    public function deliveryLabel(): string
    {
        $response = json_decode($this->provider_response ?? '{}', true) ?: [];
        if ($this->status === SmsStatus::Failed && (($response['outcome_unknown'] ?? false) || ($response['error_code'] ?? null) === 'delivery_unknown')) {
            return __('Delivery unknown');
        }
        if ($this->status === SmsStatus::Sent && ($this->provider === 'beem' || ($response['status'] ?? null) === 'accepted')) {
            return __('Accepted by provider');
        }

        return $this->status->label();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function whatsappMessage(): BelongsTo
    {
        return $this->belongsTo(WhatsappMessage::class);
    }

    public function scopeResolvedFailedRetries(Builder $query): Builder
    {
        return $query
            ->where('status', SmsStatus::Failed->value)
            ->whereExists(function (QueryBuilder $subquery) {
                $subquery
                    ->selectRaw('1')
                    ->from('sms_logs as successful_retries')
                    ->whereIn('successful_retries.status', [SmsStatus::Sent->value, SmsStatus::Delivered->value])
                    ->whereColumn('successful_retries.created_at', '>', 'sms_logs.created_at')
                    ->whereColumn('successful_retries.provider', 'sms_logs.provider')
                    ->whereColumn('successful_retries.to', 'sms_logs.to')
                    ->whereColumn('successful_retries.message', 'sms_logs.message');

                $this->whereNullableColumnsMatch($subquery, 'successful_retries.branch_id', 'sms_logs.branch_id');
                $this->whereNullableColumnsMatch($subquery, 'successful_retries.template_code', 'sms_logs.template_code');
                $this->whereNullableColumnsMatch($subquery, 'successful_retries.reference_type', 'sms_logs.reference_type');
                $this->whereNullableColumnsMatch($subquery, 'successful_retries.reference_id', 'sms_logs.reference_id');
            });
    }

    public function scopeUnresolvedFailedRetries(Builder $query): Builder
    {
        return $query
            ->where('status', SmsStatus::Failed->value)
            ->whereNotExists(function (QueryBuilder $subquery) {
                $subquery
                    ->selectRaw('1')
                    ->from('sms_logs as successful_retries')
                    ->whereIn('successful_retries.status', [SmsStatus::Sent->value, SmsStatus::Delivered->value])
                    ->whereColumn('successful_retries.created_at', '>', 'sms_logs.created_at')
                    ->whereColumn('successful_retries.provider', 'sms_logs.provider')
                    ->whereColumn('successful_retries.to', 'sms_logs.to')
                    ->whereColumn('successful_retries.message', 'sms_logs.message');

                $this->whereNullableColumnsMatch($subquery, 'successful_retries.branch_id', 'sms_logs.branch_id');
                $this->whereNullableColumnsMatch($subquery, 'successful_retries.template_code', 'sms_logs.template_code');
                $this->whereNullableColumnsMatch($subquery, 'successful_retries.reference_type', 'sms_logs.reference_type');
                $this->whereNullableColumnsMatch($subquery, 'successful_retries.reference_id', 'sms_logs.reference_id');
            });
    }

    public function scopeWithoutResolvedFailedRetries(Builder $query): Builder
    {
        return $query->where(function (Builder $query) {
            $query
                ->where('status', '!=', SmsStatus::Failed->value)
                ->orWhere(fn (Builder $failedQuery) => $failedQuery->unresolvedFailedRetries());
        });
    }

    protected function whereNullableColumnsMatch(QueryBuilder $query, string $leftColumn, string $rightColumn): void
    {
        $query->where(function (QueryBuilder $query) use ($leftColumn, $rightColumn) {
            $query
                ->whereColumn($leftColumn, $rightColumn)
                ->orWhere(function (QueryBuilder $query) use ($leftColumn, $rightColumn) {
                    $query
                        ->whereNull($leftColumn)
                        ->whereNull($rightColumn);
                });
        });
    }
}
