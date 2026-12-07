<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class FaqHandover extends Model
{
    use HasFactory;

    protected $table = 'faq_handovers';

    protected $fillable = [
        'reference_code',
        'session_id',
        'user_id',
        'last_question',
        'message_count',
        'status',
        'resolved_at',
        'resolved_by',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function resolver()
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function chatLogs()
    {
        return $this->hasMany(FaqChatLog::class, 'session_id', 'session_id')->orderBy('id', 'asc');
    }

    /**
     * Generate unique reference code matching format HO-YYMMDD-XXXX (e.g. HO-261114-XH54)
     */
    public static function generateReferenceCode(): string
    {
        $prefix = 'HO-' . date('ymd') . '-';
        $chars = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ'; // Human friendly characters

        do {
            $random = '';
            for ($i = 0; $i < 4; $i++) {
                $random .= $chars[random_int(0, strlen($chars) - 1)];
            }
            $code = $prefix . $random;
        } while (self::where('reference_code', $code)->exists());

        return $code;
    }

    /**
     * Record or update a handover request for a session (strictly scoped per user_id + session_id).
     */
    public static function recordHandover(string $sessionId, ?int $userId, string $lastQuestion): self
    {
        $msgCount = FaqChatLog::where('session_id', $sessionId)
            ->when($userId !== null, fn ($q) => $q->where('user_id', $userId))
            ->where('question', 'not like', 'action:%')
            ->where('question', 'not like', 'feedback:%')
            ->count();
        $totalMsg = max(1, $msgCount + 1);

        $existing = self::where('session_id', $sessionId)
            ->when($userId !== null, fn ($q) => $q->where('user_id', $userId), fn ($q) => $q->whereNull('user_id'))
            ->where('status', 'belum')
            ->latest('id')
            ->first();

        if ($existing) {
            $existing->update([
                'last_question' => $lastQuestion,
                'message_count' => $totalMsg,
            ]);
            return $existing;
        }

        return self::create([
            'reference_code' => self::generateReferenceCode(),
            'session_id' => $sessionId,
            'user_id' => $userId,
            'last_question' => $lastQuestion,
            'message_count' => $totalMsg,
            'status' => 'belum',
        ]);
    }
}

