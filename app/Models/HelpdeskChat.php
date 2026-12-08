<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HelpdeskChat extends Model
{
    use HasFactory;

    protected $table = 'helpdesk_chats';

    protected $fillable = [
        'chat_code',
        'user_id',
        'helpdesk_user_id',
        'handover_id',
        'chatbot_session_id',
        'initial_question',
        'shift_label',
        'status',
        'last_message_at',
        'closed_at',
        'closed_by',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
        'closed_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function helpdesk()
    {
        return $this->belongsTo(User::class, 'helpdesk_user_id');
    }

    public function closedBy()
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function isClosed(): bool
    {
        return $this->status === 'closed' || $this->closed_at !== null;
    }

    public function handover()
    {
        return $this->belongsTo(FaqHandover::class, 'handover_id');
    }

    public function messages()
    {
        return $this->hasMany(HelpdeskChatMessage::class, 'helpdesk_chat_id')->orderBy('id', 'asc');
    }

    public function latestMessage()
    {
        return $this->hasOne(HelpdeskChatMessage::class, 'helpdesk_chat_id')->latestOfMany('id');
    }

    /**
     * Generate unique live chat code LC-YYMMDD-XXXX.
     */
    public static function generateChatCode(): string
    {
        $prefix = 'LC-' . date('ymd') . '-';
        $chars = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

        do {
            $random = '';
            for ($i = 0; $i < 4; $i++) {
                $random .= $chars[random_int(0, strlen($chars) - 1)];
            }
            $code = $prefix . $random;
        } while (self::where('chat_code', $code)->exists());

        return $code;
    }

    /**
     * Check whether a user may view/participate in this live chat room.
     */
    public function canAccess(User $actor): bool
    {
        if ($actor->hasRole('Admin')) {
            return true;
        }
        if ((int) $this->user_id === (int) $actor->id) {
            return true;
        }
        if ($this->helpdesk_user_id !== null && (int) $this->helpdesk_user_id === (int) $actor->id) {
            return true;
        }
        if ($this->helpdesk_user_id === null && $actor->hasRole('Helpdesk')) {
            return true;
        }
        if ($this->isClosed() && $actor->hasRole('Helpdesk')) {
            return true;
        }

        return false;
    }

    /**
     * Scope chats visible to the authenticated user.
     */
    public function scopeVisibleTo($query, User $actor)
    {
        if ($actor->hasRole('Admin')) {
            return $query;
        }

        if ($actor->hasRole('Helpdesk')) {
            return $query->where(function ($q) use ($actor) {
                $q->where('helpdesk_user_id', $actor->id)
                    ->orWhereNull('helpdesk_user_id')
                    ->orWhere('user_id', $actor->id);
            });
        }

        return $query->where('user_id', $actor->id);
    }

    /**
     * Count unread incoming messages across conversations visible to this user.
     */
    public static function countTotalUnreadForUser(User $actor): int
    {
        $chatIds = self::visibleTo($actor)->pluck('id');
        if ($chatIds->isEmpty()) {
            return 0;
        }

        return HelpdeskChatMessage::whereIn('helpdesk_chat_id', $chatIds)
            ->where('sender_id', '!=', $actor->id)
            ->where('is_read', false)
            ->count();
    }
}

