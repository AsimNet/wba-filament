<?php

namespace Asimnet\WbaFilament\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WbaQuickReply extends Model
{
    protected $table = 'wba_quick_replies';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_shared' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Get the user that owns the quick reply
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'user_id');
    }

    /**
     * Scope for user's own quick replies
     */
    public function scopeOwnedBy($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope for shared quick replies
     */
    public function scopeShared($query)
    {
        return $query->where('is_shared', true);
    }

    /**
     * Scope for quick replies available to a user (own + shared)
     */
    public function scopeAvailableTo($query, int $userId)
    {
        return $query->where(function ($q) use ($userId) {
            $q->where('user_id', $userId)
                ->orWhere('is_shared', true);
        });
    }

    /**
     * Scope ordered by sort order
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('title');
    }

    /**
     * Get quick replies available to a specific user
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, WbaQuickReply>
     */
    public static function getAvailableForUser(int $userId): \Illuminate\Database\Eloquent\Collection
    {
        return self::availableTo($userId)
            ->ordered()
            ->get();
    }
}
