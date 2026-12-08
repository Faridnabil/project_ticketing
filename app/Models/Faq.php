<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Faq extends Model
{
    use HasFactory;

    protected $table = 'faqs';

    /**
     * Kode Singkatan => Nama Kategori (sesuai ChatBot-template.xlsx).
     */
    public const CATEGORY_MAP = [
        'IKD'   => 'IKD',
        'RGL'   => 'Regulasi',
        'DATA'  => 'Data',
        'TTE'   => 'TTE/Layanan',
        'INFO'  => 'Informasi',
        'KTPEL' => 'KTP Elektronik',
        'AST'   => 'Aplikasi SIAK Terpusat',
        'JKDT'  => 'Jarkomdat',
    ];

    /** Modul bawaan (= nama sheet pada template Excel). */
    public const DEFAULT_MODULES = ['IKD', 'SIAK'];

    public const DEFAULT_AUDIENCE = 'ADB/Pegawai Dukcapil';

    protected $fillable = [
        'faq_code',
        'module',
        'category_code',
        'audience',
        'question',
        'variations',
        'answer',
        'document_path',
        'document_name',
        'keywords',
        'category',
        'is_active',
        'created_by',
    ];

    protected $appends = [
        'document_url',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function getDocumentUrlAttribute(): ?string
    {
        if (empty($this->document_path)) {
            return null;
        }

        return asset('storage/' . ltrim($this->document_path, '/'));
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function chatLogs()
    {
        return $this->hasMany(FaqChatLog::class, 'faq_id');
    }

    /**
     * Daftar variasi pertanyaan sebagai array (dipisah ';' atau baris baru).
     */
    public function variationList(): array
    {
        return self::splitVariations($this->variations);
    }

    public static function splitVariations(?string $value): array
    {
        if ($value === null || trim($value) === '') {
            return [];
        }

        $parts = preg_split('/[;\r\n]+/u', $value);

        return array_values(array_filter(array_map('trim', $parts), fn ($v) => $v !== ''));
    }

    /**
     * Normalisasi modul: huruf besar tanpa spasi/simbol (mis. "siak" => "SIAK").
     */
    public static function normalizeModule(?string $module): string
    {
        $module = strtoupper(trim((string) $module));
        $module = preg_replace('/[^A-Z0-9]+/', '', $module);

        return $module !== '' ? $module : 'SIAK';
    }

    /**
     * Cari kode singkatan dari nama kategori (case-insensitive).
     */
    public static function categoryCodeFromName(?string $name): ?string
    {
        $name = mb_strtolower(trim((string) $name));
        foreach (self::CATEGORY_MAP as $code => $label) {
            if (mb_strtolower($label) === $name) {
                return $code;
            }
        }

        return null;
    }

    /**
     * Terjemahkan Kode Singkatan / Kategori menjadi pasangan [kode, nama kategori].
     */
    public static function resolveCategory(?string $code, ?string $name): array
    {
        $code = strtoupper(trim((string) $code));
        $name = trim((string) $name);

        if ($code !== '' && isset(self::CATEGORY_MAP[$code])) {
            return [$code, $name !== '' ? $name : self::CATEGORY_MAP[$code]];
        }

        if ($name !== '') {
            return [self::categoryCodeFromName($name) ?? ($code !== '' ? $code : null), $name];
        }

        return [$code !== '' ? $code : null, 'Umum'];
    }

    /**
     * Buat ID otomatis per modul: IKD-001, IKD-002, SIAK-001, ...
     */
    public static function generateCode(string $module): string
    {
        $module = self::normalizeModule($module);
        $prefix = $module . '-';

        $max = 0;
        foreach (self::where('faq_code', 'like', $prefix . '%')->pluck('faq_code') as $code) {
            $max = max($max, (int) substr($code, strlen($prefix)));
        }

        do {
            $max++;
            $code = sprintf('%s%03d', $prefix, $max);
        } while (self::where('faq_code', $code)->exists());

        return $code;
    }
}
