<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'nik',
        'email',
        'no_hp',
        'assigned_device',
        'password',
        'gender',
        'photo',
        'surat_tugas',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function hticket()
    {
        return $this->hasMany(HistoryTicket::class, 'customer');
    }

    public function comment()
    {
        return $this->hasMany(Comment::class);
    }

    public function attendance()
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * Normalisasi nomor telepon menjadi digit WhatsApp internasional Indonesia (mis. 6281234567890).
     */
    public static function normalizeWhatsappDigits(?string $phone): ?string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $phone);
        if ($digits === '' || strlen($digits) < 8) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (!str_starts_with($digits, '62')) {
            $digits = '62' . $digits;
        }

        return $digits;
    }

    /**
     * Format nomor telepon agar mudah dibaca (tetap aman jika sudah ada format).
     */
    public static function formatPhoneDisplay(?string $phone): ?string
    {
        $trimmed = trim((string) $phone);
        if ($trimmed === '') {
            return null;
        }

        $wa = self::normalizeWhatsappDigits($trimmed);
        if ($wa === null) {
            return $trimmed;
        }

        // Format +62 8xx-xxxx-xxxx secara alami
        $local = substr($wa, 2);
        if (strlen($local) >= 9) {
            return '+62 ' . preg_replace('/^(\d{3})(\d{4})(\d+)$/', '$1-$2-$3', $local);
        }

        return '+62 ' . $local;
    }

    /**
     * Cek apakah user memiliki setidaknya satu peran yang diizinkan menggunakan Chatbot.
     */
    public function canUseChatbot(): bool
    {
        return $this->roles()->where('can_use_chatbot', true)->exists();
    }
}
