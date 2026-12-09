<?php

namespace App\Services;

use App\Models\Faq;
use App\Models\FaqChatLog;
use App\Models\FaqHandover;
use App\Models\FaqSetting;
use App\Models\FaqUnansweredQuestion;
use App\Models\HelpdeskChat;
use App\Models\Ticket;
use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;

class FaqChatService
{
    protected Client $httpClient;

    /**
     * Fallback candidate models for Gemini API (ordered by preference)
     */
    protected array $geminiModels = [
        'gemini-3.5-flash',
        'gemini-3.1-flash-lite',
        'gemini-3.5-flash-lite',
        'gemini-flash-latest',
    ];

    public function __construct()
    {
        $this->httpClient = new Client([
            'timeout' => 20,
            'connect_timeout' => 6,
        ]);
    }

    /**
     * Normalize multi-word Indonesian Dukcapil phrases, abbreviations, and full expansions
     * into canonical tokens BEFORE tokenization so abbreviations & expansions match seamlessly.
     */
    protected function canonicalizePhrases(string $text): string
    {
        static $phraseMap = [
            // Ekspansi <-> Singkatan Domain Dukcapil & SIAK
            'sistem informasi administrasi kependudukan terpusat' => 'siak',
            'sistem informasi administrasi kependudukan' => 'siak',
            'aplikasi siak terpusat' => 'siak',
            'siak terpusat' => 'siak',
            'identitas kependudukan digital' => 'ikd',
            'ktp digital' => 'ikd',
            'kartu tanda penduduk elektronik' => 'ktpel',
            'ktp elektronik' => 'ktpel',
            'e ktp' => 'ktpel',
            'ektp' => 'ktpel',
            'ktp el' => 'ktpel',
            'tanda tangan elektronik' => 'tte',
            'tandatangan elektronik' => 'tte',
            'ttd elektronik' => 'tte',
            'kartu keluarga' => 'kk',
            'kartu identitas anak' => 'kia',
            'nomor induk kependudukan' => 'nik',
            'jaringan komunikasi data' => 'jarkomdat',
            'jaringan data' => 'jarkomdat',
            'administrator database' => 'adb',
            'admin database' => 'adb',
            'balai sertifikasi elektronik' => 'bsre',
            'sertifikat elektronik' => 'bsre',
            'surat keterangan pindah wni' => 'skpwni',
            'surat keterangan pindah' => 'skpwni',
            'surat pindah' => 'skpwni',
            'direktorat jenderal kependudukan dan pencatatan sipil' => 'dukcapil',
            'dinas kependudukan dan pencatatan sipil' => 'dukcapil',
            'disdukcapil' => 'dukcapil',
            'kementerian dalam negeri' => 'kemendagri',
            'akta kelahiran' => 'aktalahir',
            'akte kelahiran' => 'aktalahir',
            'akta lahir' => 'aktalahir',
            'akte lahir' => 'aktalahir',
            'akta kematian' => 'aktamati',
            'akte kematian' => 'aktamati',
            'kode qr' => 'qrcode',
            'qr code' => 'qrcode',
            'kata sandi' => 'sandi',
            'user id' => 'akun',
            'username' => 'akun',
            // Frasa kendala umum
            'tidak bisa' => 'gagal',
            'tidak dapat' => 'gagal',
            'tak bisa' => 'gagal',
            'ga bisa' => 'gagal',
            'gak bisa' => 'gagal',
            'gabisa' => 'gagal',
            'nggak bisa' => 'gagal',
            'log in' => 'login',
            'sign in' => 'login',
            'log out' => 'logout',
            'keluar sendiri' => 'logout',
            'otomatis keluar' => 'logout',
            'sesi habis' => 'session expired',
            'sesi berakhir' => 'session expired',
            'waktu habis' => 'timeout',
            'tidak muncul' => 'hilang',
            'tidak tampil' => 'hilang',
            'tidak keluar' => 'hilang',
            'tidak tersimpan' => 'gagal simpan',
            'tidak bisa dibuka' => 'gagal buka',
            'tidak dapat dibuka' => 'gagal buka',
            'tidak bisa diakses' => 'gagal akses',
            'tidak dapat diakses' => 'gagal akses',
            'sidik jari' => 'biometrik',
            'rekam iris' => 'biometrik',
            'bersama sama' => 'bersama',
        ];

        foreach ($phraseMap as $phrase => $canonical) {
            if (str_contains($text, $phrase)) {
                $text = preg_replace('/\b' . preg_quote($phrase, '/') . '\b/u', $canonical, $text) ?? $text;
            }
        }

        return trim(preg_replace('/\s+/', ' ', $text) ?? $text);
    }

    /**
     * Normalize text: lowercase, strip punctuation, and canonicalize domain phrases.
     */
    public function cleanText(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        $text = preg_replace('/[-_\/]/', ' ', $text);
        $text = preg_replace('/[^\p{L}\p{N}\s]/u', '', $text);
        $text = preg_replace('/\s+/', ' ', $text);
        return $this->canonicalizePhrases(trim($text));
    }

    /**
     * Split text into array of clean lowercase words.
     */
    public function tokenize(string $text): array
    {
        $cleaned = $this->cleanText($text);
        if ($cleaned === '') {
            return [];
        }
        return explode(' ', $cleaned);
    }

    /**
     * Normalize token using Indonesian root forms, domain synonyms, and common typo aliases.
     */
    protected function normalizeToken(string $word): string
    {
        static $map = [
            'notif' => 'pesan', 'notifikasi' => 'pesan', 'peringatan' => 'pesan', 'pemberitahuan' => 'pesan', 'popup' => 'pesan',
            'password' => 'sandi', 'pasword' => 'sandi', 'pswd' => 'sandi', 'pass' => 'sandi', 'pwd' => 'sandi', 'pw' => 'sandi',
            'lemot' => 'lambat', 'lelet' => 'lambat', 'ngelag' => 'lambat', 'lag' => 'lambat', 'loading' => 'lambat',
            'dobel' => 'ganda', 'double' => 'ganda', 'duplikat' => 'ganda',
            'terkunci' => 'kunci', 'mengunci' => 'kunci', 'kelock' => 'kunci', 'lock' => 'kunci', 'locked' => 'kunci',
            'terblokir' => 'blokir', 'diblokir' => 'blokir', 'memblokir' => 'blokir', 'blocked' => 'blokir',
            'disimpan' => 'simpan', 'tersimpan' => 'simpan', 'menyimpan' => 'simpan',
            'diubah' => 'ubah', 'mengubah' => 'ubah', 'perubahan' => 'ubah', 'edit' => 'ubah',
            'memperbaiki' => 'baik', 'diperbaiki' => 'baik', 'perbaiki' => 'baik', 'perbaikan' => 'baik',
            'dipindai' => 'scan', 'memindai' => 'scan', 'pemindai' => 'scan', 'scanning' => 'scan',
            'pencetakan' => 'cetak', 'mencetak' => 'cetak', 'tercetak' => 'cetak', 'print' => 'cetak', 'ngeprint' => 'cetak',
            'mengunduh' => 'unduh', 'diunduh' => 'unduh', 'download' => 'unduh',
            'eror' => 'error',
            'pemohon' => 'penduduk', 'warga' => 'penduduk',
            'tertunda' => 'pending', 'menggantung' => 'pending',
            'ponsel' => 'hp', 'handphone' => 'hp', 'hape' => 'hp',
            'digunakan' => 'guna', 'menggunakan' => 'guna', 'penggunaan' => 'guna',
            'diminta' => 'minta', 'meminta' => 'minta',
            'ditemukan' => 'temu', 'menemukan' => 'temu',
            'berjalan' => 'jalan',
            'berbeda' => 'beda', 'perbedaan' => 'beda',
            'membantu' => 'bantu', 'bantuan' => 'bantu',
            'mengganti' => 'ganti', 'pergantian' => 'ganti',
            'menjelaskan' => 'jelas', 'penjelasan' => 'jelas',
            'mendaftarkan' => 'daftar', 'pendaftaran' => 'daftar',
            'mengaktifkan' => 'aktif', 'diaktifkan' => 'aktif', 'aktivasi' => 'aktif',
            'mencari' => 'cari', 'pencarian' => 'cari',
            'menghubungi' => 'hubungi', 'dihubungi' => 'hubungi',
            'menyertakan' => 'serta', 'disertakan' => 'serta',
            'melaporkan' => 'lapor', 'laporan' => 'lapor',
            'memakai' => 'pakai', 'dipakai' => 'pakai',
            'mengirim' => 'kirim', 'dikirim' => 'kirim',
            'mengisi' => 'isi',
            'masuk' => 'login', 'signin' => 'login',
            'tdk' => 'tidak', 'gak' => 'tidak', 'gakbisa' => 'gagal', 'ga' => 'tidak', 'nggak' => 'tidak', 'tak' => 'tidak',
            'shif' => 'shift', 'sift' => 'shift',
            'heldesk' => 'helpdesk', 'helpdes' => 'helpdesk', 'helpesk' => 'helpdesk', 'helpdek' => 'helpdesk',
            'capil' => 'dukcapil', 'disduk' => 'dukcapil',
            'putus' => 'putus', 'terputus' => 'putus', 'disconnect' => 'putus', 'disconnected' => 'putus', 'offline' => 'putus',
            'biaya' => 'biaya', 'tarif' => 'biaya', 'bayar' => 'biaya', 'berbayar' => 'biaya', 'pungutan' => 'biaya', 'gratis' => 'biaya',
            'sinkronisasi' => 'sinkron', 'tersinkron' => 'sinkron', 'mensinkronkan' => 'sinkron', 'sync' => 'sinkron',
            'perekaman' => 'rekam', 'merekam' => 'rekam', 'terekam' => 'rekam',
            'penghapusan' => 'hapus', 'dihapus' => 'hapus', 'menghapus' => 'hapus', 'terhapus' => 'hapus',
            'pencabutan' => 'cabut', 'dicabut' => 'cabut',
            'verifikasi' => 'verif', 'verif' => 'verif', 'terverifikasi' => 'verif',
            'passphrase' => 'passphrase', 'pasphrase' => 'passphrase', 'pasfrase' => 'passphrase',
            'ktp' => 'ktpel', 'ektp' => 'ktpel', 'ktpel' => 'ktpel',
            'ttd' => 'tte', 'tandatangan' => 'tte',
            'jaringan' => 'jarkomdat', 'koneksi' => 'jarkomdat', 'vpn' => 'jarkomdat',
            'buka' => 'buka', 'dibuka' => 'buka', 'membuka' => 'buka',
            'akses' => 'akses', 'diakses' => 'akses', 'mengakses' => 'akses',
            'muncul' => 'muncul', 'tampil' => 'muncul',
            'hilang' => 'hilang', 'kosong' => 'hilang',
            'error' => 'error', 'gangguan' => 'error', 'kendala' => 'error', 'bermasalah' => 'error', 'masalah' => 'error',
            'foto' => 'foto', 'swafoto' => 'foto', 'selfie' => 'foto',
            'kamera' => 'kamera', 'camera' => 'kamera',
        ];

        if (isset($map[$word])) {
            return $map[$word];
        }

        // Lightweight Indonesian affix stripping untuk bentuk turunan kata yang belum ada di kamus
        $len = mb_strlen($word);
        if ($len >= 6) {
            foreach (['nya', 'kan', 'an'] as $suf) {
                if (str_ends_with($word, $suf) && mb_strlen($word) - mb_strlen($suf) >= 4) {
                    $stem = mb_substr($word, 0, mb_strlen($word) - mb_strlen($suf));
                    if (isset($map[$stem])) {
                        return $map[$stem];
                    }
                    $word = $stem;
                    break;
                }
            }
            foreach (['meng', 'meny', 'men', 'mem', 'ter', 'ber', 'per', 'di'] as $pre) {
                if (str_starts_with($word, $pre) && mb_strlen($word) - mb_strlen($pre) >= 4) {
                    $stem = mb_substr($word, mb_strlen($pre));
                    if (isset($map[$stem])) {
                        return $map[$stem];
                    }
                    return $stem;
                }
            }
        }

        return $word;
    }

    /**
     * Extract normalized key subject tokens excluding stopwords.
     */
    protected function extractSubjectTokens(string $cleanedText): array
    {
        if ($cleanedText === '') {
            return [];
        }

        $stopwords = $this->getStopwords();
        $allowedTwoChar = ['wa' => true, 'qr' => true, 'hp' => true, 'kk' => true, 'rt' => true, 'rw' => true];

        $tokens = [];
        foreach (explode(' ', $cleanedText) as $word) {
            if ($word === '') {
                continue;
            }
            $norm = $this->normalizeToken($word);
            if (isset($stopwords[$word]) || isset($stopwords[$norm])) {
                continue;
            }
            if (mb_strlen($norm) <= 2 && !isset($allowedTwoChar[$norm])) {
                continue;
            }
            $tokens[] = $norm;
        }

        return array_values(array_unique($tokens));
    }

    /**
     * Indonesian stopwords list to filter out common conversational glue words.
     */
    protected function getStopwords(): array
    {
        return [
            'yang' => true, 'yg' => true, 'di' => true, 'ke' => true, 'dari' => true,
            'dan' => true, 'atau' => true, 'ini' => true, 'itu' => true, 'dengan' => true,
            'adalah' => true, 'yaitu' => true, 'saya' => true, 'kami' => true, 'anda' => true,
            'kamu' => true, 'dia' => true, 'mereka' => true, 'ada' => true, 'bisa' => true,
            'bisakah' => true, 'bolehkah' => true, 'buat' => true, 'cara' => true, 'bagaimana' => true,
            'gimana' => true, 'kenapa' => true, 'mengapa' => true, 'apakah' => true, 'tolong' => true,
            'mohon' => true, 'kak' => true, 'min' => true, 'apa' => true, 'terus' => true,
            'lalu' => true, 'bagaimanakah' => true, 'harus' => true, 'dilakukan' => true, 'kalo' => true,
            'kalau' => true, 'pada' => true, 'untuk' => true, 'jika' => true, 'bila' => true,
            'ketika' => true, 'saat' => true, 'kata' => true, 'akan' => true, 'sedang' => true,
            'masih' => true, 'sudah' => true, 'mau' => true, 'ingin' => true, 'nya' => true,
            'kah' => true, 'dong' => true, 'nih' => true, 'ya' => true, 'yah' => true,
            'sih' => true, 'dapat' => true, 'dalam' => true, 'perlu' => true, 'tentang' => true,
            'seputar' => true, 'mengenai' => true, 'hanya' => true, 'saja' => true, 'tersebut' => true,
            'muncul' => true, 'terjadi' => true, 'mengalami' => true, 'menindaklanjuti' => true,
            'menangani' => true, 'menjawab' => true, 'mengarahkan' => true, 'sampaikan' => true,
            'terkait' => true, 'prosedur' => true, 'panduan' => true, 'langkah' => true, 'awal' => true,
        ];
    }

    /**
     * Bangun bobot IDF (Inverse Document Frequency) dari seluruh FAQ aktif agar kata spesifik
     * (mis. jarkomdat, expired, passphrase, qrcode, skpwni) berbobot lebih tinggi dari kata umum.
     */
    protected function buildIdfMap($activeFaqs): array
    {
        $docFreq = [];
        $totalDocs = max(1, count($activeFaqs));

        foreach ($activeFaqs as $faq) {
            $docText = $this->cleanText(
                ($faq->question ?? '') . ' ' .
                ($faq->variations ?? '') . ' ' .
                ($faq->keywords ?? '') . ' ' .
                ($faq->category ?? '')
            );
            $uniqueTokens = $this->extractSubjectTokens($docText);
            foreach ($uniqueTokens as $t) {
                $docFreq[$t] = ($docFreq[$t] ?? 0) + 1;
            }
        }

        $idf = [];
        foreach ($docFreq as $token => $df) {
            $idf[$token] = log(($totalDocs + 1) / ($df + 1)) + 1.0;
        }

        return $idf;
    }

    /**
     * Smart-Learning History: ambil FAQ yang sebelumnya diberi feedback 'helped' pada pertanyaan serupa.
     */
    protected function getLearnedBoostMap(array $queryTokens): array
    {
        if (empty($queryTokens)) {
            return [];
        }

        $helpedLogs = FaqChatLog::where('feedback_status', 'helped')
            ->whereNotNull('faq_id')
            ->latest('id')
            ->take(150)
            ->get(['question', 'faq_id']);

        $boosts = [];
        foreach ($helpedLogs as $log) {
            $logTokens = $this->extractSubjectTokens($this->cleanText((string) $log->question));
            if (empty($logTokens)) {
                continue;
            }
            $matches = 0;
            foreach ($queryTokens as $qt) {
                if (in_array($qt, $logTokens, true)) {
                    $matches++;
                }
            }
            $cov = $matches / max(1, count($queryTokens));
            $logCov = $matches / max(1, count($logTokens));
            if ($matches >= 2 && $cov >= 0.65 && $logCov >= 0.6) {
                $fid = (int) $log->faq_id;
                $boosts[$fid] = max($boosts[$fid] ?? 0, (int) round(min(18, $cov * 18)));
            }
        }

        return $boosts;
    }

    /**
     * Cek kecocokan 2 token (exact, typo ringan, atau awalan kata panjang).
     */
    protected function tokensMatch(string $a, string $b): bool
    {
        if ($a === $b) {
            return true;
        }
        $la = mb_strlen($a);
        $lb = mb_strlen($b);
        if ($la >= 5 && $lb >= 5) {
            $maxDist = ($la >= 8 && $lb >= 8) ? 2 : 1;
            if (levenshtein($a, $b) <= $maxDist) {
                return true;
            }
            if (str_starts_with($a, $b) || str_starts_with($b, $a)) {
                return abs($la - $lb) <= 3;
            }
        }
        return false;
    }

    /**
     * Calculate similarity score (0 to 100) between query and FAQ item.
     * Supports phrase/abbreviation canonicalization, IDF weighting, answer-body relevance, and history boost.
     */
    public function calculateScore(string $query, Faq $faq, array $idfMap = [], int $learnedBoost = 0): int
    {
        // 1. Cocokkan dengan Pertanyaan Utama dan seluruh Variasi Pertanyaan, ambil skor tertinggi.
        $best = $this->scoreAgainstCandidate($query, (string) $faq->question, $faq, $idfMap);

        foreach ($faq->variationList() as $variation) {
            if ($best >= 100) {
                break;
            }
            $best = max($best, $this->scoreAgainstCandidate($query, $variation, $faq, $idfMap));
        }

        // 2. Cocokkan juga dengan isi Jawaban + Kategori + Keywords (ketika user bertanya lewat konteks isi, bukan tag judul)
        $cleanedQuery = $this->cleanText($query);
        $queryTokens = $this->extractSubjectTokens($cleanedQuery);
        if (!empty($queryTokens) && $best < 92) {
            $bodyText = $this->cleanText(
                ($faq->category ?? '') . ' ' .
                ($faq->category_code ?? '') . ' ' .
                ($faq->module ?? '') . ' ' .
                ($faq->keywords ?? '') . ' ' .
                strip_tags((string) $faq->answer)
            );
            $bodyTokens = $this->extractSubjectTokens($bodyText);

            if (!empty($bodyTokens)) {
                $qWeightSum = 0.0;
                $matchedWeight = 0.0;
                $matchedCount = 0;

                foreach ($queryTokens as $qw) {
                    $w = $idfMap[$qw] ?? 2.2;
                    $qWeightSum += $w;
                    foreach ($bodyTokens as $bw) {
                        if ($this->tokensMatch($qw, $bw)) {
                            $matchedWeight += $w;
                            $matchedCount++;
                            break;
                        }
                    }
                }

                if ($matchedCount >= 2 && $qWeightSum > 0) {
                    $bodyCov = $matchedWeight / $qWeightSum;
                    $bodyScore = (int) round($bodyCov * 74);
                    // Jika seluruh token query muncul di gabungan judul+jawaban, naikkan skor dengan aman
                    if ($matchedCount === count($queryTokens) && count($queryTokens) >= 2) {
                        $bodyScore = max($bodyScore, 68);
                    }
                    $best = max($best, $bodyScore);
                }
            }
        }

        if ($learnedBoost > 0 && $best >= 40) {
            $best = min(98, $best + $learnedBoost);
        }

        return min(100, $best);
    }

    protected function scoreAgainstCandidate(string $query, string $candidate, Faq $faq, array $idfMap = []): int
    {
        $cleanedQuery = $this->cleanText($query);
        $cleanedQuestion = $this->cleanText($candidate);

        if ($cleanedQuery === $cleanedQuestion) {
            return 100;
        }

        if ($cleanedQuery === '' || $cleanedQuestion === '') {
            return 0;
        }

        $queryTokens = $this->extractSubjectTokens($cleanedQuery);
        $questionTokens = $this->extractSubjectTokens($cleanedQuestion);

        // Exact substring match with reasonable length (either direction when >= 2 subject tokens match)
        if (
            (str_contains($cleanedQuestion, $cleanedQuery) && mb_strlen($cleanedQuery) >= 8 && count($queryTokens) >= 2) ||
            (str_contains($cleanedQuery, $cleanedQuestion) && mb_strlen($cleanedQuestion) >= 8 && count($questionTokens) >= 2)
        ) {
            return 95;
        }

        if (empty($queryTokens) || empty($questionTokens)) {
            return 0;
        }

        // Hitung kecocokan berbobot IDF agar istilah spesifik lebih menentukan daripada kata umum
        $matchedTokens = 0;
        $qWeightTotal = 0.0;
        $qWeightMatched = 0.0;
        $cWeightTotal = 0.0;
        $cWeightMatched = 0.0;

        foreach ($queryTokens as $qw) {
            $w = $idfMap[$qw] ?? 2.0;
            $qWeightTotal += $w;
            foreach ($questionTokens as $qtw) {
                if ($this->tokensMatch($qw, $qtw)) {
                    $matchedTokens++;
                    $qWeightMatched += $w;
                    break;
                }
            }
        }

        if ($matchedTokens === 0) {
            return 0;
        }

        foreach ($questionTokens as $qtw) {
            $w = $idfMap[$qtw] ?? 2.0;
            $cWeightTotal += $w;
            foreach ($queryTokens as $qw) {
                if ($this->tokensMatch($qw, $qtw)) {
                    $cWeightMatched += $w;
                    break;
                }
            }
        }

        $qCount = count($queryTokens);
        $cCount = count($questionTokens);
        $queryCov = $qWeightTotal > 0 ? ($qWeightMatched / $qWeightTotal) : ($matchedTokens / $qCount);
        $candCov = $cWeightTotal > 0 ? ($cWeightMatched / $cWeightTotal) : ($matchedTokens / $cCount);

        // Definitional single-subject match (mis. "apa itu siak?", "apa itu ikd?", "jarkomdat adalah")
        if ($matchedTokens === 1) {
            if ($qCount === 1 && $cCount <= 2 && preg_match('/\b(apa|definisi|pengertian|fungsi|kegunaan|arti|maksud)\b/u', $cleanedQuery)) {
                return 94;
            }
            return min(58, (int) round(max($queryCov * 0.65, min($queryCov, $candCov)) * 58));
        }

        // High-confidence multi-concept match
        if ($candCov >= 0.95 && $queryCov >= 0.65) {
            return (int) min(98, round(88 + ($queryCov * 10)));
        }
        if ($queryCov >= 0.95 && $candCov >= 0.50) {
            return (int) min(97, round(86 + ($candCov * 11)));
        }

        // Keywords & Category bonus
        $keywordBonus = 0;
        $metaTokens = [];
        if (!empty($faq->keywords)) {
            foreach (explode(',', $faq->keywords) as $k) {
                foreach ($this->extractSubjectTokens($this->cleanText($k)) as $kt) {
                    $metaTokens[] = $kt;
                }
            }
        }
        foreach ($this->extractSubjectTokens($this->cleanText(($faq->category ?? '') . ' ' . ($faq->category_code ?? '') . ' ' . ($faq->module ?? ''))) as $ct) {
            $metaTokens[] = $ct;
        }
        $metaTokens = array_values(array_unique($metaTokens));

        if (!empty($metaTokens)) {
            $kwMatches = 0;
            foreach ($queryTokens as $qw) {
                foreach ($metaTokens as $mt) {
                    if ($this->tokensMatch($qw, $mt)) {
                        $kwMatches++;
                        break;
                    }
                }
            }
            if ($kwMatches >= 2) {
                $keywordBonus = 12;
            } elseif ($kwMatches === 1) {
                $keywordBonus = 5;
            }
        }

        // Beri bobot sedikit lebih besar pada queryCov (cakupan pertanyaan user) agar pertanyaan singkat tetap ketemu
        $balanced = (0.6 * $queryCov + 0.4 * $candCov);
        $finalScore = (int) round(($balanced * 88) + $keywordBonus);

        // Guard: partial overlap lemah tidak boleh loncat ke exact direct match (>= 90)
        if ($candCov < 0.65 && $queryCov < 0.70) {
            $finalScore = min(78, $finalScore);
        }

        return min(100, $finalScore);
    }

    /**
     * Smart-Learning Synthesis: rangkum jawaban dari 1-3 FAQ paling relevan pada dataset lokal
     * saat pertanyaan user mendekati namun berbeda redaksi/singkatan/gabungan topik.
     */
    protected function synthesizeSmartAnswer(string $query, array $rankedMatches): string
    {
        $topMatches = array_slice($rankedMatches, 0, 3);
        if (count($topMatches) === 1) {
            $faq = $topMatches[0]['faq'];
            return "Berdasarkan panduan resmi **{$faq->question}**, berikut solusinya:\n\n" . trim((string) $faq->answer);
        }

        $queryTokens = $this->extractSubjectTokens($this->cleanText($query));
        $lines = [
            "Berikut **rangkuman solusi** dari panduan resmi SIAK Dukcapil yang paling mendekati pertanyaan Anda:",
            "",
        ];

        foreach ($topMatches as $idx => $entry) {
            /** @var Faq $faq */
            $faq = $entry['faq'];
            $cleanAns = trim(strip_tags((string) $faq->answer));
            $sentences = preg_split('/(?<=[\.\!\?\n])\s+/u', $cleanAns) ?: [$cleanAns];
            $sentences = array_values(array_filter(array_map('trim', $sentences), fn ($s) => $s !== ''));

            // Pilih kalimat paling relevan dengan token pertanyaan (maks 2-3 kalimat per topik agar ringkas)
            $scoredSents = [];
            foreach ($sentences as $sIdx => $sent) {
                $sTokens = $this->extractSubjectTokens($this->cleanText($sent));
                $hit = 0;
                foreach ($queryTokens as $qt) {
                    foreach ($sTokens as $st) {
                        if ($this->tokensMatch($qt, $st)) {
                            $hit++;
                            break;
                        }
                    }
                }
                // Kalimat pertama selalu mendapat sedikit prioritas konteks
                $scoredSents[] = ['idx' => $sIdx, 'text' => $sent, 'score' => $hit + ($sIdx === 0 ? 0.5 : 0)];
            }

            usort($scoredSents, fn ($a, $b) => $b['score'] <=> $a['score']);
            $chosen = array_slice($scoredSents, 0, $idx === 0 ? 3 : 2);
            usort($chosen, fn ($a, $b) => $a['idx'] <=> $b['idx']);
            $excerpt = implode(' ', array_column($chosen, 'text'));
            if (mb_strlen($excerpt) > 360) {
                $excerpt = mb_substr($excerpt, 0, 357) . '...';
            }

            $num = $idx + 1;
            $lines[] = "**{$num}. {$faq->question}**";
            $lines[] = $excerpt;
            $lines[] = "";
        }

        $lines[] = "_Anda juga dapat mengklik topik terkait di bawah untuk membaca panduan lengkapnya._";

        return trim(implode("\n", $lines));
    }

    /**
     * Process user query:
     * 1. If explicit $faqId is provided (user clicked a template), directly return that template.
     * 2. If user typed a message:
     *    - Check if it strictly matches a FAQ template (score >= 90).
     *    - Otherwise, engage Google Gemini AI with multi-turn conversation history.
     */
    public function askQuestion(?int $userId, string $sessionId, string $message, ?int $faqId = null): array
    {
        $message = trim($message);

        // ==================== 1. EXPLICIT TEMPLATE CLICK ====================
        if ($faqId !== null) {
            $faq = Faq::where('is_active', true)->find($faqId);
            if ($faq) {
                $displayedQ = !empty($message) ? $message : $faq->question;

                // Log turn so follow-up questions can reference this template in AI history!
                FaqChatLog::create([
                    'user_id' => $userId,
                    'session_id' => $sessionId,
                    'question' => $displayedQ,
                    'faq_id' => $faq->id,
                    'source' => 'template',
                    'ai_response' => null,
                    'confidence_score' => 100,
                    'is_answer_found' => true,
                    'created_at' => now(),
                ]);

                return [
                    'found' => true,
                    'source' => 'template',
                    'message' => $faq->answer,
                    'faq' => [
                        'id' => $faq->id,
                        'question' => $faq->question,
                        'category' => $faq->category,
                        'document_url' => $faq->document_url,
                        'document_name' => $faq->document_name,
                    ],
                    'suggestions' => $this->getRelatedSuggestions($faq->id, $faq->category),
                    'confidence' => 100,
                    'session_id' => $sessionId,
                    'is_multi_turn' => false,
                ];
            }
        }

        if ($message === '') {
            return [
                'found' => false,
                'source' => 'template',
                'message' => 'Pertanyaan tidak boleh kosong.',
                'faq' => null,
                'suggestions' => [],
                'confidence' => 0,
                'session_id' => $sessionId,
                'is_multi_turn' => false,
            ];
        }

        $lowerMsg = mb_strtolower($message);

        // ==================== 1.5 DIRECT APPLICATION INTENTS (WA, TICKET, SHIFT, PRIORITY) ====================
        $directResponse = $this->handleDirectApplicationIntents($message, $lowerMsg, $userId, $sessionId);
        if ($directResponse !== null) {
            return $directResponse;
        }

        // Escalation check
        if (
            $lowerMsg === 'admin' || $lowerMsg === 'cs' || $lowerMsg === 'operator' || $lowerMsg === 'helpdesk' ||
            str_contains($lowerMsg, 'panggil admin') || str_contains($lowerMsg, 'hubungi admin') ||
            str_contains($lowerMsg, 'chat admin') || str_contains($lowerMsg, 'bicara dengan admin') ||
            str_contains($lowerMsg, 'hubungi cs') || str_contains($lowerMsg, 'customer service')
        ) {
            $isNonHelpdesk = $this->isNonHelpdeskUser($userId);
            $handover = FaqHandover::recordHandover($sessionId, $userId, $message);
            $reply = $this->buildHandoverReplyMessage($handover->reference_code, $message, false);

            FaqChatLog::create([
                'user_id' => $userId,
                'session_id' => $sessionId,
                'question' => $message,
                'source' => 'template',
                'ai_response' => $reply,
                'confidence_score' => 100,
                'is_answer_found' => true,
                'escalation_action' => 'contact_admin',
                'created_at' => now(),
            ]);

            return [
                'found' => true,
                'source' => 'helpdesk_standby',
                'message' => $reply,
                'faq' => null,
                'suggestions' => [],
                'confidence' => 100,
                'session_id' => $sessionId,
                'show_escalation' => true,
                'handover_options' => $this->buildHandoverOptions(
                    $handover->reference_code,
                    $sessionId,
                    $message,
                    $isNonHelpdesk,
                    'user_requested',
                    $handover->id
                ),
                'is_multi_turn' => false,
            ];
        }

        // ==================== 2. SMART-LEARNING SEMANTIC SEARCH ====================
        $activeFaqs = Faq::where('is_active', true)->get();
        $idfMap = $this->buildIdfMap($activeFaqs);
        $querySubjectTokens = $this->extractSubjectTokens($this->cleanText($message));
        $learnedBoosts = $this->getLearnedBoostMap($querySubjectTokens);

        $rankedMatches = [];
        foreach ($activeFaqs as $faq) {
            $boost = $learnedBoosts[(int) $faq->id] ?? 0;
            $score = $this->calculateScore($message, $faq, $idfMap, $boost);
            if ($score >= 42) {
                $rankedMatches[] = [
                    'faq' => $faq,
                    'score' => $score,
                ];
            }
        }

        usort($rankedMatches, fn ($a, $b) => $b['score'] <=> $a['score']);

        $bestEntry = $rankedMatches[0] ?? null;
        $secondEntry = $rankedMatches[1] ?? null;
        $bestFaq = $bestEntry['faq'] ?? null;
        $highestScore = $bestEntry['score'] ?? 0;
        $secondScore = $secondEntry['score'] ?? 0;

        $suggestions = array_map(fn ($item) => [
            'id' => $item['faq']->id,
            'question' => $item['faq']->question,
            'category' => $item['faq']->category,
            'score' => $item['score'],
        ], array_slice($rankedMatches, 0, 4));

        // TIER 1: Direct High-Confidence Match (>= 76, atau >= 66 bila unggul jelas >= 12 poin dari kandidat ke-2)
        if ($bestFaq !== null && ($highestScore >= 76 || ($highestScore >= 66 && ($highestScore - $secondScore) >= 12))) {
            FaqChatLog::create([
                'user_id' => $userId,
                'session_id' => $sessionId,
                'question' => $message,
                'faq_id' => $bestFaq->id,
                'source' => 'template',
                'ai_response' => null,
                'confidence_score' => $highestScore,
                'is_answer_found' => true,
                'created_at' => now(),
            ]);

            $otherSuggestions = array_values(array_filter($suggestions, fn ($s) => (int) $s['id'] !== (int) $bestFaq->id));

            return [
                'found' => true,
                'source' => 'template',
                'is_smart_summary' => false,
                'message' => $bestFaq->answer,
                'faq' => [
                    'id' => $bestFaq->id,
                    'question' => $bestFaq->question,
                    'category' => $bestFaq->category,
                    'document_url' => $bestFaq->document_url,
                    'document_name' => $bestFaq->document_name,
                ],
                'suggestions' => array_slice($otherSuggestions, 0, 3),
                'confidence' => $highestScore,
                'session_id' => $sessionId,
                'is_multi_turn' => false,
            ];
        }

        // TIER 2: Smart-Learning Synthesis (skor 52..75 — rangkum jawaban baru dari 1-3 FAQ terdekat di dataset)
        if ($bestFaq !== null && $highestScore >= 52) {
            $closeMatches = array_values(array_filter(
                $rankedMatches,
                fn ($item) => $item['score'] >= max(48, $highestScore - 14)
            ));
            $synthesizedAnswer = $this->synthesizeSmartAnswer($message, $closeMatches);

            FaqChatLog::create([
                'user_id' => $userId,
                'session_id' => $sessionId,
                'question' => $message,
                'faq_id' => $bestFaq->id,
                'source' => 'template',
                'ai_response' => $synthesizedAnswer,
                'confidence_score' => $highestScore,
                'is_answer_found' => true,
                'created_at' => now(),
            ]);

            return [
                'found' => true,
                'source' => 'template',
                'is_smart_summary' => true,
                'message' => $synthesizedAnswer,
                'faq' => [
                    'id' => $bestFaq->id,
                    'question' => 'Rangkuman Cerdas (' . $bestFaq->category . ')',
                    'category' => $bestFaq->category,
                    'document_url' => $bestFaq->document_url,
                    'document_name' => $bestFaq->document_name,
                ],
                'suggestions' => array_slice($suggestions, 0, 3),
                'confidence' => $highestScore,
                'session_id' => $sessionId,
                'is_multi_turn' => false,
            ];
        }

        // ==================== 3. CHECK AI MODE SETTING (ON vs OFF) ====================
        // Pertanyaan relevan tanpa template resmi selalu dicatat ke antrean admin
        $unanswered = null;
        if ($this->isRelevantDukcapilQuestion($message)) {
            $unanswered = FaqUnansweredQuestion::where('question', $message)->first();
            if ($unanswered) {
                $unanswered->increment('occurrence_count');
            } else {
                $unanswered = FaqUnansweredQuestion::create([
                    'question' => $message,
                    'occurrence_count' => 1,
                    'status' => 'pending',
                ]);
            }
        }

        $isNonHelpdesk = $this->isNonHelpdeskUser($userId);

        // Jika Mode AI dinonaktifkan dari Monitoring FAQ: alihkan langsung ke kontak Helpdesk standby (WA atau Chat Langsung di Aplikasi)
        if (!FaqSetting::isAiEnabled()) {
            $handover = FaqHandover::recordHandover($sessionId, $userId, $message);
            $reply = $this->buildHandoverReplyMessage($handover->reference_code, $message, true);

            FaqChatLog::create([
                'user_id' => $userId,
                'session_id' => $sessionId,
                'question' => $message,
                'faq_id' => null,
                'source' => 'template',
                'ai_response' => $reply,
                'confidence_score' => 0,
                'is_answer_found' => false,
                'escalation_action' => 'contact_wa_operator',
                'created_at' => now(),
            ]);

            return [
                'found' => false,
                'source' => 'helpdesk_standby',
                'message' => $reply,
                'faq' => null,
                'suggestions' => array_slice($suggestions, 0, 3),
                'confidence' => 0,
                'session_id' => $sessionId,
                'show_escalation' => true,
                'handover_options' => $this->buildHandoverOptions(
                    $handover->reference_code,
                    $sessionId,
                    $message,
                    $isNonHelpdesk,
                    $isNonHelpdesk ? 'no_faq_non_helpdesk' : 'ai_off',
                    $handover->id
                ),
                'is_multi_turn' => false,
            ];
        }

        // ==================== 4. MULTI-TURN AI CHAT WITH GEMINI ====================
        // Fetch past conversation history for this session (up to 8 recent turns)
        $historyLogs = FaqChatLog::where('session_id', $sessionId)
            ->when($userId !== null, fn ($q) => $q->where('user_id', $userId))
            ->whereNotNull('question')
            ->where('question', 'not like', 'action:%')
            ->where('question', 'not like', 'feedback:%')
            ->orderBy('id', 'asc')
            ->take(8)
            ->get();

        $conversationTurns = [];
        foreach ($historyLogs as $log) {
            $botText = $log->faq ? $log->faq->answer : $log->ai_response;
            if (!empty($log->question) && !empty($botText)) {
                // Strip legacy footnotes or disclaimers from history
                $botText = preg_replace('/\s*\*?\s*\(\s*💡[^\)]*\)\.?\s*\*?/u', '', $botText);
                $botText = trim($botText);

                $conversationTurns[] = [
                    'role' => 'user',
                    'parts' => [['text' => $log->question]],
                ];
                $conversationTurns[] = [
                    'role' => 'model',
                    'parts' => [['text' => mb_substr($botText, 0, 1500)]],
                ];
            }
        }

        // Query Gemini AI with continuous multi-turn history
        $aiResult = $this->queryGeminiMultiTurn($conversationTurns, $message);

        if (!empty($aiResult['text']) && $unanswered) {
            $unanswered->update(['ai_draft_answer' => $aiResult['text']]);
        }

        $activeKeyId = \App\Models\FaqApiKey::where('is_active', true)->value('id');

        // Jika pertanyaan belum ada di FAQ resmi dari user selain Helpdesk (atau AI fallback gagal),
        // otomatis catat tracking pengalihan dan sediakan akses WhatsApp / Chat Langsung Helpdesk di Aplikasi.
        $handoverOptions = null;
        $escalationAction = null;
        if (($isNonHelpdesk && $this->isRelevantDukcapilQuestion($message)) || !$aiResult['success']) {
            $handover = FaqHandover::recordHandover($sessionId, $userId, $message);
            $escalationAction = 'contact_wa_operator';
            $handoverOptions = $this->buildHandoverOptions(
                $handover->reference_code,
                $sessionId,
                $message,
                $isNonHelpdesk,
                !$aiResult['success'] ? 'ai_unavailable' : 'no_faq_non_helpdesk',
                $handover->id
            );
        }

        // Log this AI conversation turn
        FaqChatLog::create([
            'user_id' => $userId,
            'session_id' => $sessionId,
            'question' => $message,
            'faq_id' => null,
            'api_key_id' => $activeKeyId,
            'source' => $aiResult['success'] ? 'ai_search' : 'template',
            'ai_response' => $aiResult['text'],
            'confidence_score' => $aiResult['success'] ? 90 : 0,
            'is_answer_found' => $aiResult['success'],
            'escalation_action' => $escalationAction,
            'created_at' => now(),
        ]);

        return [
            'found' => $aiResult['success'],
            'source' => 'ai_search',
            'message' => $aiResult['text'],
            'faq' => null,
            'suggestions' => array_slice($suggestions, 0, 3),
            'confidence' => $aiResult['success'] ? 90 : 0,
            'session_id' => $sessionId,
            'show_escalation' => true,
            'handover_options' => $handoverOptions,
            'is_multi_turn' => count($conversationTurns) > 0,
        ];
    }

    /**
     * Query Google Gemini API with continuous multi-turn context and model fallback.
     */
    protected function queryGeminiMultiTurn(array $conversationHistory, string $currentQuestion): array
    {
        $apiKey = \App\Models\FaqApiKey::where('is_active', true)->value('api_key') 
            ?: config('services.gemini.api_key', env('GEMINI_API_KEY'));

        if (empty($apiKey)) {
            return [
                'success' => false,
                'text' => "Maaf kak, saya belum menemukan jawaban yang tepat di daftar FAQ resmi kami. Pertanyaan Anda telah otomatis tersimpan untuk ditinjau oleh tim kami. Silakan klik Buat Tiket di bawah agar petugas teknis dapat segera membantu kendala Anda.",
            ];
        }

        $systemInstruction = "Anda adalah Asisten Virtual Cerdas & Helpdesk Resmi Pelayanan SIAK & Kependudukan Dukcapil Kemendagri RI.\n" .
            "Tugas Anda: Memberikan bantuan komprehensif terkait permasalahan aplikasi SIAK Terpusat, aktivasi Identitas Kependudukan Digital (IKD), kendala jaringan/VPN/timeout, perangkat keras (printer KTP-el, ribbon, card feeder), serta tata cara pengurusan dokumen kependudukan (KTP-el, Kartu Keluarga, Akta Kelahiran/Kematian, mutasi KK, pindah domisili, dan lokasi kantor pelayanan Dukcapil).\n\n" .
            "PEDOMAN MENJAWAB (SANGAT PENTING):\n" .
            "1. JAWAB LENGKAP, DETAIL, DAN TUNTAS: Jangan pernah memotong jawaban di tengah jalan atau meringkas terlalu pendek. Uraikan instruksi langkah demi langkah (1, 2, 3), persyaratan berkas yang harus disiapkan, alamat lengkap kantor pelayanan dan jam operasional jika ditanyakan, serta tips teknis terkait.\n" .
            "2. FORMAT RAPI: Gunakan poin-poin/penomoran terstruktur dan tebalkan istilah atau kata kunci penting (**kata**) agar rapi, profesional, dan sangat mudah dipahami.\n" .
            "3. INTERAKTIF & BERKELANJUTAN: Ingat konteks riwayat percakapan sebelumnya. Jika pengguna bertanya hal lanjutan (seperti 'lokasinya di mana?', 'syaratnya apa?', atau 'terus gimana?'), jawab secara langsung mengaitkan dengan konteks sebelumnya.\n" .
            "4. TIDAK PERLU DISCLAIMER: JANGAN menyertakan catatan kaki atau teks penutup seperti 'Dijawab otomatis oleh AI Assistant' atau 'Jika kendala berlanjut silakan buat tiket'. Berikan solusi langsung, ramah, dan solutif.";

        // Construct full contents array: past turns + current question
        $contents = $conversationHistory;
        $contents[] = [
            'role' => 'user',
            'parts' => [
                ['text' => $currentQuestion]
            ]
        ];

        $payload = [
            'systemInstruction' => [
                'parts' => [
                    ['text' => $systemInstruction]
                ]
            ],
            'contents' => $contents,
            'generationConfig' => [
                'temperature' => 0.4,
                'maxOutputTokens' => 4000,
            ],
        ];

        $jsonPayload = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        // Iterate through fallback models using native PHP cURL (fully compatible with web servers)
        foreach ($this->geminiModels as $model) {
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonPayload);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json; charset=utf-8']);
            curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            curl_setopt($ch, CURLOPT_TIMEOUT, 18);

            // Optional Squid Forward Proxy for isolated production servers
            $proxy = config('services.gemini.proxy') 
                ?: env('GEMINI_PROXY') 
                ?: env('https_proxy') 
                ?: env('HTTPS_PROXY') 
                ?: env('http_proxy') 
                ?: env('HTTP_PROXY');
            if (!empty($proxy)) {
                curl_setopt($ch, CURLOPT_PROXY, $proxy);
                curl_setopt($ch, CURLOPT_PROXYTYPE, CURLPROXY_HTTP);
            }

            $output = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);

            if ($httpCode === 200 && !empty($output)) {
                $data = json_decode($output, true);
                $aiText = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;

                if (!empty($aiText)) {
                    return [
                        'success' => true,
                        'text' => trim($aiText),
                    ];
                }
            }

            Log::info("Gemini model {$model} returned HTTP {$httpCode} ({$curlError}). Trying next model...");
        }

        // Fallback message if all models hit rate limit
        return [
            'success' => false,
            'text' => "Maaf kak, layanan AI sedang menerima volume pertanyaan yang sangat tinggi saat ini. Pertanyaan Anda sudah otomatis kami catat ke sistem pemantauan admin. Anda dapat langsung membuat tiket pengaduan di tombol bawah agar petugas teknis kami segera menangani kendala Anda.",
        ];
    }

    /**
     * Get related FAQ suggestions for a category.
     */
    protected function getRelatedSuggestions(int $excludeId, ?string $category): array
    {
        return Faq::where('is_active', true)
            ->where('id', '!=', $excludeId)
            ->when($category, fn($q) => $q->where('category', $category))
            ->take(3)
            ->get(['id', 'question', 'category'])
            ->toArray();
    }

    /**
     * Record feedback status (helped or not_helped) for a chat session.
     */
    public function updateFeedback(string $sessionId, ?int $faqId, string $status): bool
    {
        $log = FaqChatLog::where('session_id', $sessionId)
            ->when($faqId, fn($q) => $q->where('faq_id', $faqId))
            ->latest('id')
            ->first();

        if ($log) {
            $log->update([
                'feedback_status' => $status,
                'is_answer_found' => ($status === 'helped'),
            ]);
            return true;
        }

        FaqChatLog::create([
            'session_id' => $sessionId,
            'question' => 'feedback:' . $status,
            'faq_id' => $faqId,
            'source' => 'template',
            'confidence_score' => 100,
            'is_answer_found' => ($status === 'helped'),
            'feedback_status' => $status,
            'created_at' => now(),
        ]);

        return true;
    }

    /**
     * Record user escalation action (create_ticket or contact_admin).
     */
    public function trackEscalation(string $sessionId, string $action): bool
    {
        $userId = Auth::id();
        $log = FaqChatLog::where('session_id', $sessionId)
            ->when($userId !== null, fn ($q) => $q->where('user_id', $userId))
            ->latest('id')
            ->first();
        if ($log) {
            $log->update(['escalation_action' => $action]);
            if ($action === 'contact_admin' || $action === 'contact_wa_operator') {
                FaqHandover::recordHandover($sessionId, $userId, $log->question ?: 'Pengalihan ke Petugas WhatsApp');
            }
            return true;
        }

        FaqChatLog::create([
            'user_id' => $userId,
            'session_id' => $sessionId,
            'question' => 'action:' . $action,
            'escalation_action' => $action,
            'confidence_score' => 0,
            'is_answer_found' => false,
            'created_at' => now(),
        ]);

        if ($action === 'contact_admin' || $action === 'contact_wa_operator') {
            FaqHandover::recordHandover($sessionId, $userId, 'Pengalihan ke Petugas WhatsApp');
        }

        return true;
    }

    /**
     * Cek apakah pesan hanya sapaan / basa-basi singkat tanpa maksud kendala spesifik.
     */
    protected function isGreetingOrSmallTalk(string $text): bool
    {
        $clean = $this->cleanText($text);
        if ($clean === '') {
            return false;
        }

        if (preg_match('/^(hal+o+|ha+i+|he+y+|he+lo+|hi+|p+|ping|tes+|test+|testing|coba|ok+e*|siap+|makasih|terima\s*kasih|thanks?|thank\s*you|ass?alam.*|waalaikumsalam.*|selamat\s+(pagi|siang|sore|malam))(\s+(kak|min|admin|bro|mas|mbak|pak|bu|semua))?$/iu', $clean)) {
            return true;
        }

        return in_array($clean, ['apa kabar', 'siapa kamu', 'kamu siapa', 'asdf', 'qwerty', '12345'], true);
    }

    /**
     * Determine if a user question is relevant to Dukcapil, SIAK, or technical helpdesk,
     * and suitable to be captured as a candidate for a new FAQ template.
     */
    public function isRelevantDukcapilQuestion(string $message): bool
    {
        $clean = mb_strtolower(trim($message), 'UTF-8');

        if (mb_strlen($clean) < 3) {
            return false;
        }

        if ($this->isGreetingOrSmallTalk($clean)) {
            return false;
        }

        return true;
    }

    /**
     * Handle application-specific direct intents before calling AI:
     * 0. Warm greeting / small talk without cluttering queues
     * 1. Direct WhatsApp operator inquiry ("saya mau chat wa operator nya dong", etc.)
     * 2. Direct ticket number lookup (e.g. "TICK-000001")
     * 3. Priority ticket inquiry ("tiket prioritas", "tiket critical", etc.)
     * 4. Operational schedule & shift monitoring deduced from attendances
     */
    protected function handleDirectApplicationIntents(string $message, string $lowerMsg, ?int $userId, string $sessionId): ?array
    {
        // Normalisasi ringan typo umum (mis. "shif\"" -> "shift", "heldesk" -> "helpdesk")
        $normalizedIntentMsg = $this->cleanText($lowerMsg);
        $normalizedIntentMsg = preg_replace('/\b(shif|sift)\b/u', 'shift', $normalizedIntentMsg);
        $normalizedIntentMsg = preg_replace('/\b(heldesk|helpdes|helpesk|helpdek)\b/u', 'helpdesk', $normalizedIntentMsg);

        // 0. Sapaan singkat -> balas ramah tanpa mencatat ke antrean FAQ maupun pengalihan
        if ($this->isGreetingOrSmallTalk($normalizedIntentMsg)) {
            $reply = "Halo kak! Selamat datang di Layanan Bantuan Helpdesk Dukcapil.\n\n" .
                "Silakan ketik langsung pertanyaan atau kendala Anda, misalnya:\n" .
                "- **Kendala SIAK / IKD**: lupa kata sandi, gagal simpan data, aktivasi IKD\n" .
                "- **Lacak Tiket**: ketik nomor tiket seperti `TICK-000001` atau cek tiket prioritas\n" .
                "- **Kontak & Shift Helpdesk**: ketik `kontak helpdesk` atau `info shift jaga`";

            FaqChatLog::create([
                'user_id' => $userId,
                'session_id' => $sessionId,
                'question' => $message,
                'source' => 'template',
                'ai_response' => $reply,
                'confidence_score' => 100,
                'is_answer_found' => true,
                'created_at' => now(),
            ]);

            return [
                'found' => true,
                'source' => 'template',
                'message' => $reply,
                'faq' => null,
                'suggestions' => [],
                'confidence' => 100,
                'session_id' => $sessionId,
                'is_multi_turn' => false,
            ];
        }

        // 1. WhatsApp, Call Center & Helpdesk Handover Contact (Pengalihan ke Petugas)
        $isHandoverInquiry = (
            str_contains($normalizedIntentMsg, 'call center') ||
            str_contains($normalizedIntentMsg, 'call centre') ||
            str_contains($normalizedIntentMsg, 'hotline') ||
            str_contains($normalizedIntentMsg, 'kontak yang bisa dihubungi') ||
            str_contains($normalizedIntentMsg, 'bisa di hubungi') ||
            str_contains($normalizedIntentMsg, 'bisa dihubungi') ||
            str_contains($normalizedIntentMsg, 'hubungi siapa') ||
            str_contains($normalizedIntentMsg, 'kontak bantuan') ||
            str_contains($normalizedIntentMsg, 'wa helpdesk') ||
            str_contains($normalizedIntentMsg, 'whatsapp helpdesk') ||
            str_contains($normalizedIntentMsg, 'nomor helpdesk') ||
            str_contains($normalizedIntentMsg, 'no helpdesk') ||
            str_contains($normalizedIntentMsg, 'kontak helpdesk') ||
            str_contains($normalizedIntentMsg, 'telepon helpdesk') ||
            str_contains($normalizedIntentMsg, 'tlp helpdesk') ||
            str_contains($normalizedIntentMsg, 'hubungi helpdesk') ||
            str_contains($normalizedIntentMsg, 'chat helpdesk') ||
            str_contains($normalizedIntentMsg, 'wa operator') ||
            str_contains($normalizedIntentMsg, 'whatsapp operator') ||
            str_contains($normalizedIntentMsg, 'chat wa') ||
            str_contains($normalizedIntentMsg, 'nomor wa') ||
            str_contains($normalizedIntentMsg, 'no wa') ||
            str_contains($normalizedIntentMsg, 'kontak wa') ||
            str_contains($normalizedIntentMsg, 'wa cs') ||
            str_contains($normalizedIntentMsg, 'wa admin') ||
            str_contains($normalizedIntentMsg, 'pengalihan ke petugas') ||
            str_contains($normalizedIntentMsg, 'bicara dengan petugas') ||
            str_contains($normalizedIntentMsg, 'bicara dengan operator') ||
            str_contains($normalizedIntentMsg, 'bicara dengan helpdesk') ||
            (str_contains($normalizedIntentMsg, 'helpdesk') && (str_contains($normalizedIntentMsg, 'nomor') || str_contains($normalizedIntentMsg, 'kontak') || str_contains($normalizedIntentMsg, 'telepon') || str_contains($normalizedIntentMsg, 'chat') || str_contains($normalizedIntentMsg, 'hubungi') || str_contains($normalizedIntentMsg, 'tanya'))) ||
            (str_contains($normalizedIntentMsg, 'operator') && (str_contains($normalizedIntentMsg, 'nomor') || str_contains($normalizedIntentMsg, 'kontak') || str_contains($normalizedIntentMsg, 'telepon') || str_contains($normalizedIntentMsg, 'chat') || str_contains($normalizedIntentMsg, 'hubungi') || str_contains($normalizedIntentMsg, 'tanya'))) ||
            (str_contains($normalizedIntentMsg, 'wa') && (str_contains($normalizedIntentMsg, 'operator') || str_contains($normalizedIntentMsg, 'helpdesk') || str_contains($normalizedIntentMsg, 'chat') || str_contains($normalizedIntentMsg, 'kontak') || str_contains($normalizedIntentMsg, 'hubungi') || str_contains($normalizedIntentMsg, 'nomor')))
        );

        if ($isHandoverInquiry) {
            $isNonHelpdesk = $this->isNonHelpdeskUser($userId);
            $handover = FaqHandover::recordHandover($sessionId, $userId, $message);
            $reply = $this->buildHandoverReplyMessage($handover->reference_code, $message, false);

            FaqChatLog::create([
                'user_id' => $userId,
                'session_id' => $sessionId,
                'question' => $message,
                'source' => 'template',
                'ai_response' => $reply,
                'confidence_score' => 100,
                'is_answer_found' => true,
                'escalation_action' => 'contact_wa_operator',
                'created_at' => now(),
            ]);

            return [
                'found' => true,
                'source' => 'helpdesk_standby',
                'message' => $reply,
                'faq' => null,
                'suggestions' => [],
                'confidence' => 100,
                'session_id' => $sessionId,
                'show_escalation' => true,
                'handover_options' => $this->buildHandoverOptions(
                    $handover->reference_code,
                    $sessionId,
                    $message,
                    $isNonHelpdesk,
                    'user_requested',
                    $handover->id
                ),
                'is_multi_turn' => false,
            ];
        }

        // 2. Ticket Number Lookup (e.g. TICK-000001)
        if (preg_match('/\b(TICK[-\s]?\d{3,8})\b/i', $message, $matches)) {
            $rawTicket = strtoupper(trim($matches[1]));
            $cleanTicketNo = preg_replace('/^TICK\s*[-_]?\s*/i', 'TICK-', $rawTicket);
            
            // Standardize format: if user typed TICK-1 or TICK 000001 -> TICK-000001
            if (preg_match('/^TICK-(\d+)$/', $cleanTicketNo, $numMatches)) {
                $digits = $numMatches[1];
                if (strlen($digits) < 6) {
                    $cleanTicketNo = 'TICK-' . str_pad($digits, 6, '0', STR_PAD_LEFT);
                }
            }

            $ticket = Ticket::with(['category', 'priority', 'status', 'helpdesk', 'koordinator', 'staffSubdit', 'siakDev', 'pejabat', 'province', 'cityOrRegency'])
                ->where('no_ticket', $cleanTicketNo)
                ->orWhere('no_ticket', $rawTicket)
                ->first();

            if ($ticket) {
                $desc = strip_tags($ticket->description ?? '-');
                $desc = trim(preg_replace('/\s+/', ' ', $desc));
                if (mb_strlen($desc) > 160) {
                    $desc = mb_substr($desc, 0, 160) . '...';
                }

                $disposisi = '-';
                if ($ticket->level1 && $ticket->helpdesk) {
                    $disposisi = $ticket->helpdesk->name;
                } elseif ($ticket->level2 && $ticket->koordinator) {
                    $disposisi = $ticket->koordinator->name;
                } elseif ($ticket->level3 && $ticket->staffSubdit) {
                    $disposisi = $ticket->staffSubdit->name;
                } elseif ($ticket->level4 && $ticket->siakDev) {
                    $disposisi = $ticket->siakDev->name;
                } elseif ($ticket->level5 && $ticket->pejabat) {
                    $disposisi = $ticket->pejabat->name;
                }

                $createdDate = $ticket->created_at ? Carbon::parse($ticket->created_at)->locale('id')->isoFormat('D MMMM Y, HH:mm') . ' WIB' : '-';
                $categoryName = $ticket->category ? $ticket->category->category_name : '-';
                $priorityName = $ticket->priority ? $ticket->priority->priority_name : '-';
                $statusName = $ticket->status ? $ticket->status->status_name : '-';

                $reply = "📋 **Data Tiket Ditemukan:**\n\n" .
                    "- **Nomor Tiket**: **`{$ticket->no_ticket}`**\n" .
                    "- **Kategori**: {$categoryName}\n" .
                    "- **Prioritas**: **{$priorityName}**\n" .
                    "- **Disposisi**: {$disposisi}\n" .
                    "- **Status**: `{$statusName}`\n" .
                    "- **Tanggal Dibuat**: {$createdDate}\n" .
                    "- **Deskripsi**: {$desc}\n\n" .
                    "👉 **Tautan Tiket**: [Buka Halaman Tiket {$ticket->no_ticket}](/ticket-redirect/{$ticket->id})";

                FaqChatLog::create([
                    'user_id' => $userId,
                    'session_id' => $sessionId,
                    'question' => $message,
                    'source' => 'template',
                    'ai_response' => $reply,
                    'confidence_score' => 100,
                    'is_answer_found' => true,
                    'created_at' => now(),
                ]);

                return [
                    'found' => true,
                    'source' => 'template',
                    'message' => $reply,
                    'faq' => null,
                    'suggestions' => [],
                    'confidence' => 100,
                    'session_id' => $sessionId,
                    'is_multi_turn' => false,
                ];
            } else {
                $reply = "⚠️ Tiket dengan nomor **{$cleanTicketNo}** tidak ditemukan dalam database aplikasi.\n\n" .
                    "Pastikan penulisan nomor tiket sudah sesuai (contoh: `TICK-000001`). Anda juga dapat memantau seluruh tiket melalui menu [Semua Tiket](/admin/ticket).";

                return [
                    'found' => true,
                    'source' => 'template',
                    'message' => $reply,
                    'faq' => null,
                    'suggestions' => [],
                    'confidence' => 95,
                    'session_id' => $sessionId,
                    'is_multi_turn' => false,
                ];
            }
        }

        // 3. Operational Schedule, Shift Monitoring & Standby Helpdesk Inquiry
        $isShiftInquiry = (
            str_contains($normalizedIntentMsg, 'shift') ||
            str_contains($normalizedIntentMsg, 'operasional') ||
            str_contains($normalizedIntentMsg, 'jam kerja') ||
            str_contains($normalizedIntentMsg, 'jadwal kerja') ||
            str_contains($normalizedIntentMsg, 'jam jaga') ||
            str_contains($normalizedIntentMsg, 'siapa jaga') ||
            str_contains($normalizedIntentMsg, 'siapa yang jaga') ||
            str_contains($normalizedIntentMsg, 'petugas standby') ||
            (str_contains($normalizedIntentMsg, 'helpdesk') && str_contains($normalizedIntentMsg, 'standby')) ||
            (str_contains($normalizedIntentMsg, 'petugas') && str_contains($normalizedIntentMsg, 'standby')) ||
            (str_contains($normalizedIntentMsg, 'absen') && (str_contains($normalizedIntentMsg, 'tiket') || str_contains($normalizedIntentMsg, 'jadwal') || str_contains($normalizedIntentMsg, 'operator') || str_contains($normalizedIntentMsg, 'helpdesk')))
        );

        if ($isShiftInquiry) {
            $standbyInfo = $this->getStandbyHelpdeskContacts();
            $now = $standbyInfo['now'];
            $todayAttendancesCount = Attendance::whereDate('date_check_in', $now->toDateString())->count();
            $checkedInOfficers = $standbyInfo['standby_officers']->where('is_checked_in', true);

            $standbyLines = "";
            if ($checkedInOfficers->isNotEmpty()) {
                $standbyLines .= "\n👨‍💻 **Petugas Helpdesk Standby Saat Ini:**\n";
                foreach ($checkedInOfficers as $officer) {
                    if (!empty($officer['wa_digits'])) {
                        $waUrl = "https://wa.me/{$officer['wa_digits']}";
                        $standbyLines .= "- **{$officer['name']}** ({$officer['shift']}, masuk {$officer['check_in_at']} WIB) — 📱 [Chat WhatsApp {$officer['display_phone']}]({$waUrl})\n";
                    } else {
                        $standbyLines .= "- **{$officer['name']}** ({$officer['shift']}, masuk {$officer['check_in_at']} WIB)\n";
                    }
                }
            } else {
                $standbyLines .= "\n- **Petugas Helpdesk Standby**: Belum ada petugas yang check-in pada {$standbyInfo['shift']} saat ini.\n";
            }

            $userObj = $userId ? User::with('roles')->find($userId) : null;
            $shiftLinkLine = ($userObj && $userObj->hasRole('Admin'))
                ? "\n👉 **Menu Monitoring Shift**: [Buka Halaman Monitoring Shift](/admin/activity-log/shift)"
                : "";

            $reply = "⏰ **Jadwal Operasional & Shift Layanan Helpdesk:**\n\n" .
                "Layanan berjalan **24 Jam Penuh** dalam **3 Shift Kerja**:\n" .
                "1. **Shift 1 (Pagi)**: 07:00 – 15:00 WIB\n" .
                "2. **Shift 2 (Siang/Sore)**: 15:00 – 23:00 WIB\n" .
                "3. **Shift 3 (Malam)**: 23:00 – 07:00 WIB\n\n" .
                "📌 **Status Saat Ini:**\n" .
                "- **Waktu**: " . $now->locale('id')->isoFormat('dddd, D MMMM Y - HH:mm') . " WIB\n" .
                "- **Shift Berjalan**: **{$standbyInfo['shift_label']}**\n" .
                "- **Total Absensi Hari Ini**: {$todayAttendancesCount} personil\n" .
                $standbyLines . $shiftLinkLine;

            FaqChatLog::create([
                'user_id' => $userId,
                'session_id' => $sessionId,
                'question' => $message,
                'source' => 'template',
                'ai_response' => $reply,
                'confidence_score' => 100,
                'is_answer_found' => true,
                'created_at' => now(),
            ]);

            return [
                'found' => true,
                'source' => 'template',
                'message' => $reply,
                'faq' => null,
                'suggestions' => [],
                'confidence' => 100,
                'session_id' => $sessionId,
                'is_multi_turn' => false,
            ];
        }

        // 4. Priority Ticket Inquiry (Critical, High, Medium, Low)
        $isPriorityInquiry = (
            str_contains($lowerMsg, 'prioritas') ||
            str_contains($lowerMsg, 'critical') ||
            str_contains($lowerMsg, 'kritis') ||
            str_contains($lowerMsg, 'tiket high') ||
            str_contains($lowerMsg, 'tiket urgent') ||
            str_contains($lowerMsg, 'tiket mendesak')
        );

        if ($isPriorityInquiry) {
            $targetPriorityId = null;
            $priorityLabel = "Prioritas Tinggi & Kritis";
            $filterParam = "";

            if (str_contains($lowerMsg, 'critical') || str_contains($lowerMsg, 'kritis')) {
                $targetPriorityId = 4;
                $priorityLabel = "Critical (Kritis)";
                $filterParam = "?priority_id=4";
            } elseif (str_contains($lowerMsg, 'high') || str_contains($lowerMsg, 'tinggi')) {
                $targetPriorityId = 3;
                $priorityLabel = "High (Tinggi)";
                $filterParam = "?priority_id=3";
            } elseif (str_contains($lowerMsg, 'medium') || str_contains($lowerMsg, 'sedang')) {
                $targetPriorityId = 2;
                $priorityLabel = "Medium (Sedang)";
                $filterParam = "?priority_id=2";
            } elseif (str_contains($lowerMsg, 'low') || str_contains($lowerMsg, 'rendah')) {
                $targetPriorityId = 1;
                $priorityLabel = "Low (Rendah)";
                $filterParam = "?priority_id=1";
            }

            // Get counts per priority
            $priorityCounts = DB::table('tickets')
                ->join('priorities', 'tickets.priority_id', '=', 'priorities.id')
                ->select('priorities.priority_name', DB::raw('count(tickets.id) as total'))
                ->groupBy('priorities.priority_name')
                ->pluck('total', 'priorities.priority_name')
                ->toArray();

            // Query top 5 recent tickets
            $query = Ticket::with(['priority', 'status', 'category'])->latest();
            if ($targetPriorityId) {
                $query->where('priority_id', $targetPriorityId);
            } else {
                $query->whereIn('priority_id', [3, 4]); // Critical & High
            }
            $topTickets = $query->take(5)->get();

            $criticalCount = $priorityCounts['Critical'] ?? 0;
            $highCount = $priorityCounts['High'] ?? 0;
            $mediumCount = $priorityCounts['Medium'] ?? 0;
            $lowCount = $priorityCounts['Low'] ?? 0;

            $reply = "🚨 **Informasi & Rekap Tiket {$priorityLabel}:**\n\n" .
                "📊 **Statistik Tiket Keseluruhan:**\n" .
                "- **Critical (Kritis)**: **{$criticalCount}** tiket\n" .
                "- **High (Tinggi)**: **{$highCount}** tiket\n" .
                "- **Medium (Sedang)**: **{$mediumCount}** tiket\n" .
                "- **Low (Rendah)**: **{$lowCount}** tiket\n\n" .
                "📋 **5 Tiket Teratas ({$priorityLabel}):**\n";

            if ($topTickets->isEmpty()) {
                $reply .= "_Tidak ada tiket yang ditemukan dalam kategori prioritas ini._\n";
            } else {
                foreach ($topTickets as $t) {
                    $pName = $t->priority ? $t->priority->priority_name : '-';
                    $sName = $t->status ? $t->status->status_name : '-';
                    $cName = $t->category ? $t->category->category_name : '-';
                    $reply .= "- [{$t->no_ticket}](/ticket-redirect/{$t->id}) — **{$pName}** | {$cName} | Status: `{$sName}`\n";
                }
            }

            $reply .= "\n👉 **Buka Halaman Tiket**: [Lihat dan Kelola Tiket di Aplikasi](/admin/ticket{$filterParam})";

            FaqChatLog::create([
                'user_id' => $userId,
                'session_id' => $sessionId,
                'question' => $message,
                'source' => 'template',
                'ai_response' => $reply,
                'confidence_score' => 100,
                'is_answer_found' => true,
                'created_at' => now(),
            ]);

            return [
                'found' => true,
                'source' => 'template',
                'message' => $reply,
                'faq' => null,
                'suggestions' => [],
                'confidence' => 100,
                'session_id' => $sessionId,
                'is_multi_turn' => false,
            ];
        }

        return null;
    }

    /**
     * Tentukan shift aktif (Shift 1/2/3) dan jendela waktu absensi berdasarkan jam saat user chat (WIB).
     */
    public function getCurrentShiftInfo(?Carbon $at = null): array
    {
        $now = $at ? $at->copy()->timezone('Asia/Jakarta') : Carbon::now('Asia/Jakarta');
        $hour = (int) $now->format('H');

        if ($hour >= 7 && $hour < 15) {
            return [
                'shift' => 'Shift 1',
                'label' => 'Shift 1 (Pagi: 07:00 - 15:00 WIB)',
                'window_start' => $now->copy()->startOfDay(),
                'now' => $now,
            ];
        }

        if ($hour >= 15 && $hour < 23) {
            return [
                'shift' => 'Shift 2',
                'label' => 'Shift 2 (Siang/Sore: 15:00 - 23:00 WIB)',
                'window_start' => $now->copy()->startOfDay(),
                'now' => $now,
            ];
        }

        // Shift 3 (23:00 - 07:00 WIB) melintasi pergantian hari
        $windowStart = $hour < 7
            ? $now->copy()->subDay()->setTime(18, 0, 0)
            : $now->copy()->setTime(18, 0, 0);

        return [
            'shift' => 'Shift 3',
            'label' => 'Shift 3 (Malam: 23:00 - 07:00 WIB)',
            'window_start' => $windowStart,
            'now' => $now,
        ];
    }

    /**
     * Cek apakah sesi chatbot ini sudah di-ACC / ditangani oleh petugas Helpdesk tertentu di Live Chat.
     */
    public function hasAssignedLiveChat(string $sessionId, ?int $userId): bool
    {
        if (!$userId || $sessionId === '') {
            return false;
        }

        return HelpdeskChat::where('chatbot_session_id', $sessionId)
            ->where('user_id', $userId)
            ->whereNotNull('helpdesk_user_id')
            ->where('status', 'open')
            ->whereNull('closed_at')
            ->exists();
    }

    /**
     * Cek apakah pengguna termasuk role selain Helpdesk.
     */
    public function isNonHelpdeskUser(?int $userId): bool
    {
        if (!$userId) {
            return false;
        }
        $user = User::with('roles')->find($userId);
        return $user !== null && !$user->hasRole('Helpdesk');
    }

    /**
     * Bangun data opsi pengalihan terstruktur (WhatsApp & Chat Langsung di Aplikasi) ke Helpdesk yang bertugas.
     */
    public function buildHandoverOptions(
        string $refCode,
        string $sessionId,
        string $userQuestion,
        bool $isNonHelpdesk,
        string $reason = 'ai_off',
        ?int $handoverId = null,
        ?Carbon $at = null,
        ?int $userId = null
    ): array {
        $effectiveUserId = $userId ?? Auth::id();

        // Jika sesi ini sudah di-ACC / ditangani oleh petugas Helpdesk tertentu di Live Chat,
        // tidak perlu menampilkan kotak pengalihan lagi di Chatbot.
        if ($this->hasAssignedLiveChat($sessionId, $effectiveUserId)) {
            return [
                'show' => false,
            ];
        }

        $info = $this->getStandbyHelpdeskContacts($at);
        $shortQuestion = trim(preg_replace('/\s+/', ' ', $userQuestion));
        if (mb_strlen($shortQuestion) > 140) {
            $shortQuestion = mb_substr($shortQuestion, 0, 140) . '...';
        }

        $prefillText = "Halo Petugas Helpdesk Dukcapil, saya ingin menanyakan: \"{$shortQuestion}\" (Kode Rujukan: {$refCode})";
        $encodedText = rawurlencode($prefillText);
        $officialWaLink = "https://wa.me/{$info['official_wa_digits']}?text={$encodedText}";

        $officers = $info['standby_officers']
            ->map(function ($officer) use ($encodedText, $officialWaLink) {
                $waLink = !empty($officer['wa_digits'])
                    ? "https://wa.me/{$officer['wa_digits']}?text={$encodedText}"
                    : $officialWaLink;
                $officer['wa_link'] = $waLink;
                return $officer;
            })
            ->values()
            ->toArray();

        $primaryContactable = collect($officers)->first(fn ($o) => !empty($o['wa_digits']));
        $primaryWaLink = $primaryContactable ? $primaryContactable['wa_link'] : $officialWaLink;
        $primaryWaLabel = $primaryContactable
            ? 'Chat WhatsApp (' . $primaryContactable['name'] . ')'
            : 'Chat WhatsApp Helpdesk';

        $waitingChat = ($effectiveUserId && $sessionId !== '')
            ? HelpdeskChat::where('chatbot_session_id', $sessionId)
                ->where('user_id', $effectiveUserId)
                ->whereNull('helpdesk_user_id')
                ->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'closed'))
                ->latest('id')
                ->first()
            : null;

        return [
            'show' => true,
            'reference_code' => $refCode,
            'handover_id' => $handoverId,
            'session_id' => $sessionId,
            'question' => $userQuestion,
            'shift' => $info['shift'],
            'shift_label' => $info['shift_label'],
            'now_formatted' => $info['now_formatted'],
            'is_non_helpdesk' => $isNonHelpdesk,
            'reason' => $reason,
            'standby_count' => count($officers),
            'standby_names' => array_values(array_map(fn ($o) => $o['name'], $officers)),
            'primary_wa_link' => $primaryWaLink,
            'primary_wa_label' => $primaryWaLabel,
            'officers' => $officers,
            'official_wa_link' => $officialWaLink,
            'official_wa_display' => $info['official_wa_display'],
            'call_center_short' => $info['call_center_short'],
            'call_center_phone' => $info['call_center_phone'],
            'waiting_chat' => $waitingChat ? [
                'chat_id' => $waitingChat->id,
                'chat_code' => $waitingChat->chat_code,
                'reference_code' => $refCode,
                'redirect_url' => route('helpdesk.chat.index', ['chat_id' => $waitingChat->id]),
                'poll_url' => route('helpdesk.chat.messages', $waitingChat->id) . '?peek=1',
            ] : null,
        ];
    }

    /**
     * Cari petugas Helpdesk yang sedang standby berdasarkan absen harian pada jam user melakukan chat,
     * dengan fallback ke akun Helpdesk yang memiliki kontak agar chat in-app selalu tersedia.
     */
    public function getStandbyHelpdeskContacts(?Carbon $at = null): array
    {
        $shiftInfo = $this->getCurrentShiftInfo($at);
        $now = $shiftInfo['now'];

        $baseQuery = function () {
            return Attendance::with('user')
                ->whereHas('user', fn ($q) => $q->role('Helpdesk'))
                ->where(function ($q) {
                    $q->whereNull('check_out')->orWhere('check_out', '');
                });
        };

        // Prioritas 1: Petugas Helpdesk yang check-in pada shift aktif saat ini & belum check-out
        $attendances = $baseQuery()
            ->where('check_in', $shiftInfo['shift'])
            ->where('date_check_in', '>=', $shiftInfo['window_start'])
            ->where('date_check_in', '<=', $now->copy()->addMinutes(15))
            ->orderByDesc('date_check_in')
            ->get();

        // Prioritas 2: Backup bila belum ada check-in shift baru — cari absen Helpdesk yang masih terbuka dalam 12 jam terakhir
        if ($attendances->isEmpty()) {
            $attendances = $baseQuery()
                ->where('date_check_in', '>=', $now->copy()->subHours(12))
                ->where('date_check_in', '<=', $now->copy()->addMinutes(15))
                ->orderByDesc('date_check_in')
                ->get();
        }

        $standbyOfficers = $attendances
            ->filter(fn ($att) => $att->user !== null)
            ->unique('user_id')
            ->map(function ($att) {
                $user = $att->user;
                $waDigits = User::normalizeWhatsappDigits($user->no_hp);
                return [
                    'user_id' => $user->id,
                    'name' => $user->name,
                    'shift' => $att->check_in ?: '-',
                    'check_in_at' => $att->date_check_in ? Carbon::parse($att->date_check_in)->format('H:i') : '-',
                    'is_checked_in' => true,
                    'no_hp' => $user->no_hp,
                    'wa_digits' => $waDigits,
                    'display_phone' => User::formatPhoneDisplay($user->no_hp) ?: $user->no_hp,
                ];
            })
            ->sortByDesc(fn ($o) => !empty($o['wa_digits']) ? 1 : 0)
            ->values();

        $contactableOfficers = $standbyOfficers->filter(fn ($o) => !empty($o['wa_digits']))->values();

        return [
            'shift' => $shiftInfo['shift'],
            'shift_label' => $shiftInfo['label'],
            'now' => $now,
            'now_formatted' => $now->format('H:i') . ' WIB',
            'standby_officers' => $standbyOfficers,
            'contactable_officers' => $contactableOfficers,
            'official_wa_digits' => env('OPERATOR_WA_NUMBER', '628118005373'),
            'official_wa_display' => '+62 811-800-5373',
            'call_center_short' => '1500-537',
            'call_center_phone' => '(021) 79194075',
        ];
    }

    /**
     * Format pesan balasan pengalihan ke petugas Helpdesk standby (baik saat AI OFF maupun saat user meminta kontak operator/WA).
     */
    protected function buildHandoverReplyMessage(string $refCode, string $userQuestion, bool $dueToAiOff, ?Carbon $at = null): string
    {
        return $dueToAiOff
            ? "Halo kak! Untuk pertanyaan atau kendala tersebut, silakan langsung hubungi **Petugas Helpdesk** yang sedang bertugas melalui tombol **Chat WA** atau **Chat di Aplikasi** di bawah ini ya."
            : "Halo kak! Anda dapat langsung menghubungi **Petugas Helpdesk** yang sedang bertugas melalui tombol **Chat WA** atau **Chat di Aplikasi** di bawah ini ya.";
    }
}
