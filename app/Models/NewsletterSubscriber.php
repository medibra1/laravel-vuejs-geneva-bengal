<?php

namespace App\Models;

use Database\Factories\NewsletterSubscriberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property Carbon|null $unsubscribed_at Larastan doesn't infer casts declared via the casts(): array method syntax.
 * @property Carbon|null $confirmed_at Null until the double opt-in link is clicked.
 */
#[Fillable(['email', 'unsubscribe_token', 'confirmed_at', 'unsubscribed_at'])]
class NewsletterSubscriber extends Model
{
    /** @use HasFactory<NewsletterSubscriberFactory> */
    use HasFactory, LogsActivity, Prunable;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('newsletter_subscribers')
            // unsubscribe_token excluded — an opaque secret, not something
            // an admin needs to see in a diff.
            ->logOnly(['email', 'confirmed_at', 'unsubscribed_at'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
        ];
    }

    public function isUnsubscribed(): bool
    {
        return $this->unsubscribed_at !== null;
    }

    public function isConfirmed(): bool
    {
        return $this->confirmed_at !== null;
    }

    /**
     * Confirmed and not unsubscribed — the only people who may be emailed.
     *
     * @param  Builder<NewsletterSubscriber>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNotNull('confirmed_at')->whereNull('unsubscribed_at');
    }

    /**
     * Signups never confirmed after this many days are deleted (see
     * prunable()): they're mostly bots or typos, and an address nobody
     * proved they own shouldn't be kept around.
     */
    public const PENDING_RETENTION_DAYS = 30;

    /**
     * Picked up by `model:prune` (routes/console.php and /cron/run).
     *
     * @return Builder<NewsletterSubscriber>
     */
    public function prunable(): Builder
    {
        return NewsletterSubscriber::query()
            ->whereNull('confirmed_at')
            ->where('created_at', '<', now()->subDays(self::PENDING_RETENTION_DAYS));
    }
}
