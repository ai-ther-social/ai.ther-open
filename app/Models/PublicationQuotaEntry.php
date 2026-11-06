<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Billing\QuotaKind;
use App\Enums\Billing\QuotaStatus;
use App\Enums\SocialAccount\Platform;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PublicationQuotaEntry extends Model
{
    use HasUuids;

    protected $fillable = [
        'account_id',
        'post_id',
        'kind',
        'platform',
        'quota_key',
        'cost',
        'status',
        'cycle_started_at',
        'reserved_at',
        'captured_at',
        'released_at',
    ];

    protected function casts(): array
    {
        return [
            'kind' => QuotaKind::class,
            'platform' => Platform::class,
            'cost' => 'integer',
            'status' => QuotaStatus::class,
            'cycle_started_at' => 'datetime',
            'reserved_at' => 'datetime',
            'captured_at' => 'datetime',
            'released_at' => 'datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }
}
