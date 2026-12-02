<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class FaqSetting extends Model
{
    use HasFactory;

    protected $table = 'faq_settings';

    protected $fillable = [
        'key',
        'value',
        'updated_by',
    ];

    /**
     * Ambil nilai pengaturan berdasarkan key dengan nilai default aman.
     */
    public static function getValue(string $key, ?string $default = null): ?string
    {
        try {
            if (!Schema::hasTable('faq_settings')) {
                return $default;
            }
            $val = self::where('key', $key)->value('value');
            return $val !== null ? (string) $val : $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    /**
     * Simpan atau perbarui nilai pengaturan.
     */
    public static function setValue(string $key, ?string $value, ?int $updatedBy = null): void
    {
        self::updateOrCreate(
            ['key' => $key],
            [
                'value' => $value,
                'updated_by' => $updatedBy,
            ]
        );
    }

    /**
     * Cek apakah fitur jawaban AI (Gemini) untuk chatbot sedang aktif.
     */
    public static function isAiEnabled(): bool
    {
        $val = self::getValue('ai_enabled', '1');
        return in_array(strtolower(trim((string) $val)), ['1', 'true', 'yes', 'on'], true);
    }

    /**
     * Aktifkan atau nonaktifkan fitur jawaban AI chatbot.
     */
    public static function setAiEnabled(bool $enabled, ?int $updatedBy = null): void
    {
        self::setValue('ai_enabled', $enabled ? '1' : '0', $updatedBy);
    }
}

