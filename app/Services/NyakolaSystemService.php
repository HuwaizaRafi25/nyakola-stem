<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\EmailLog;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class NyakolaSystemService
{
    /** Model bawaan bila GEMINI_MODEL kosong. */
    public const GEMINI_MODEL = 'gemini-3.6-flash';

    public static function logActivity(
        ?User $actor,
        string $action,
        string $description,
        ?string $targetType = null,
        ?int $targetId = null
    ): ActivityLog {
        return ActivityLog::create([
            'user_id' => $actor?->id,
            'actor_name' => $actor?->name ?? 'Sistem Nyakola',
            'actor_role' => $actor?->role ?? 'system',
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'description' => $description,
            'ip_address' => request()?->ip(),
        ]);
    }

    public static function sendAndLogEmail(
        User $recipient,
        string $category,
        string $subject,
        string $bodyHtml,
        ?string $logHtml = null
    ): EmailLog {
        return self::sendAndLogEmailTo($recipient, $recipient->email, $recipient->name, $category, $subject, $bodyHtml, $logHtml);
    }

    /**
     * Mengirim email, juga ke orang yang belum punya akun ($recipient null).
     * $logHtml menggantikan isi yang disimpan bila emailnya memuat tautan rahasia.
     */
    public static function sendAndLogEmailTo(
        ?User $recipient,
        string $email,
        string $name,
        string $category,
        string $subject,
        string $bodyHtml,
        ?string $logHtml = null
    ): EmailLog {
        $status = 'logged_local';

        if (config('mail.default') === 'smtp' && ! empty(config('mail.mailers.smtp.username'))) {
            try {
                Mail::html($bodyHtml, function ($message) use ($email, $name, $subject): void {
                    $message->to($email, $name)->subject($subject);
                });
                $status = 'sent';
            } catch (\Throwable $e) {
                Log::warning('SMTP email dispatch failed, falling back to local log.', ['error' => $e->getMessage()]);
                $status = 'logged_local';
            }
        }

        $log = EmailLog::create([
            'user_id' => $recipient?->id,
            'recipient_email' => $email,
            'recipient_name' => $name,
            'category' => $category,
            'subject' => $subject,
            'body_html' => $logHtml ?? $bodyHtml,
            'delivery_status' => $status,
            'sent_at' => now(),
        ]);

        self::logActivity(
            $recipient,
            'email.dispatched',
            "Email kategori {$category} berjudul \"{$subject}\" dikirim".($recipient ? " ke {$email}" : '')." ({$status}).",
            'EmailLog',
            $log->id
        );

        return $log;
    }

    public static function hasGeminiKey(): bool
    {
        $apiKey = trim((string) config('services.gemini.key', ''));

        return $apiKey !== '' && $apiKey !== 'isi_api_key_gemini_kamu_di_sini';
    }

    public static function isVertexExpressKey(string $apiKey): bool
    {
        return str_starts_with(trim($apiKey), 'AQ.');
    }

    public static function isGeminiStatusHealthy(?string $status): bool
    {
        if (! self::hasGeminiKey()) {
            return false;
        }

        $s = (string) ($status ?? '');

        return $s === 'configured' || str_starts_with($s, 'ok:');
    }

    /**
     * Normalize chat contents so turns always start with 'user' and strictly alternate roles.
     *
     * @param  array<int, array{role: string, parts: array<int, array{text: string}>}>  $contents
     * @return array<int, array{role: string, parts: array<int, array{text: string}>}>
     */
    protected static function normalizeContents(array $contents): array
    {
        $normalized = [];

        foreach ($contents as $turn) {
            $role = ($turn['role'] ?? 'user') === 'model' ? 'model' : 'user';
            $text = trim((string) ($turn['parts'][0]['text'] ?? ''));
            if ($text === '') {
                continue;
            }

            if (empty($normalized) && $role === 'model') {
                continue;
            }

            $lastIdx = count($normalized) - 1;
            if ($lastIdx >= 0 && $normalized[$lastIdx]['role'] === $role) {
                $normalized[$lastIdx]['parts'][0]['text'] .= "\n\n" . $text;
            } else {
                $normalized[] = [
                    'role' => $role,
                    'parts' => [['text' => $text]],
                ];
            }
        }

        return $normalized;
    }

    /**
     * Extract visible text from Gemini response parts (ignoring internal thought parts).
     */
    protected static function extractResponseText(array $json): ?string
    {
        $parts = $json['candidates'][0]['content']['parts'] ?? null;
        if (! is_array($parts)) {
            return null;
        }

        $chunks = [];
        foreach ($parts as $part) {
            if (! is_array($part) || ! empty($part['thought'])) {
                continue;
            }
            if (isset($part['text']) && is_string($part['text']) && trim($part['text']) !== '') {
                $chunks[] = trim($part['text']);
            }
        }

        if (empty($chunks)) {
            return null;
        }

        return trim(implode("\n", $chunks));
    }

    /**
     * Call Gemini generateContent API (auto-supports Google AI Studio & Vertex AI Express keys).
     *
     * @param  array<int, array{role: string, parts: array<int, array{text: string}>}>  $contents
     */
    public static function callGemini(
        array $contents,
        ?string $systemInstruction = null,
        bool $jsonMode = false,
        float $temperature = 0.5,
        int $maxOutputTokens = 512,
        int $timeoutSeconds = 14
    ): ?string {
        if (! self::hasGeminiKey()) {
            Cache::put('nyakola_gemini_last_status', 'unconfigured', now()->addMinutes(15));

            return null;
        }

        $cleanContents = self::normalizeContents($contents);
        if (empty($cleanContents)) {
            return null;
        }

        $apiKey = trim((string) config('services.gemini.key'));
        $isVertexExpress = self::isVertexExpressKey($apiKey);
        $provider = $isVertexExpress ? 'vertex_express' : 'ai_studio';
        // Semua percobaan berbagi satu batas waktu, supaya siswa tidak menunggu beberapa kali lipat saat API macet.
        $deadline = microtime(true) + $timeoutSeconds + 6;

        foreach (self::geminiModels($isVertexExpress) as $model) {
            $payload = [
                'contents' => $cleanContents,
                'generationConfig' => [
                    'temperature' => $temperature,
                    // Token berpikir ikut dihitung di batas ini, jadi diberi ruang agar jawabannya tidak terpotong.
                    'maxOutputTokens' => max(320, $maxOutputTokens) + 1024,
                    'thinkingConfig' => str_contains($model, '2.5') ? ['thinkingBudget' => 0] : ['thinkingLevel' => 'low'],
                ],
            ];

            if ($systemInstruction !== null && trim($systemInstruction) !== '') {
                $payload['systemInstruction'] = [
                    'parts' => [['text' => trim($systemInstruction)]],
                ];
            }

            if ($jsonMode) {
                $payload['generationConfig']['responseMimeType'] = 'application/json';
            }

            $endpoint = $isVertexExpress
                ? "https://aiplatform.googleapis.com/v1/publishers/google/models/{$model}:generateContent"
                : "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

            $send = function () use ($endpoint, $apiKey, &$payload, $timeoutSeconds, $deadline) {
                $left = (int) floor($deadline - microtime(true));

                return Http::connectTimeout(5)
                    ->timeout(max(1, min($timeoutSeconds, $left)))
                    ->withHeaders(['x-goog-api-key' => $apiKey])
                    ->asJson()
                    ->post($endpoint, $payload);
            };

            if ($deadline - microtime(true) < 2) {
                break;
            }

            try {
                $response = $send();
                if ($response->status() === 400 && str_contains(mb_strtolower($response->body()), 'thinking')) {
                    // Model ini tidak mengenal pengaturan berpikir di atas: ulangi sekali tanpa pengaturan itu.
                    unset($payload['generationConfig']['thinkingConfig']);
                    $response = $send();
                }

                if ($response->successful()) {
                    $json = $response->json() ?? [];
                    $text = self::extractResponseText($json);
                    if ($text !== null && $text !== '') {
                        Cache::put('nyakola_gemini_last_status', 'ok:'.$model, now()->addMinutes(15));

                        return $text;
                    }

                    Log::warning('Gemini API returned no text.', [
                        'provider' => $provider,
                        'model' => $model,
                        'finish_reason' => $json['candidates'][0]['finishReason'] ?? null,
                        'block_reason' => $json['promptFeedback']['blockReason'] ?? null,
                    ]);
                    Cache::put('nyakola_gemini_last_status', 'empty', now()->addMinutes(10));

                    continue;
                }

                $statusCode = $response->status();
                Log::warning('Gemini API non-successful response.', [
                    'provider' => $provider,
                    'model' => $model,
                    'status' => $statusCode,
                    'error' => self::redactKey((string) ($response->json('error.status') ?? ''), $apiKey),
                    'message' => self::redactKey((string) ($response->json('error.message') ?? ''), $apiKey),
                ]);
                Cache::put('nyakola_gemini_last_status', 'http_'.$statusCode, now()->addMinutes(10));

                // Kunci ditolak atau permintaan salah: model lain akan menjawab sama.
                if (! in_array($statusCode, [404, 429, 500, 502, 503, 504], true)) {
                    break;
                }
            } catch (\Throwable $e) {
                Log::warning('Gemini API request exception.', [
                    'provider' => $provider,
                    'model' => $model,
                    'error' => self::redactKey($e->getMessage(), $apiKey),
                ]);
                Cache::put('nyakola_gemini_last_status', 'exception', now()->addMinutes(10));
            }
        }

        return null;
    }

    /**
     * Model yang dicoba berurutan: pilihan GEMINI_MODEL, lalu model stabil yang masih dilayani.
     * Daftar model yang dihentikan: https://ai.google.dev/gemini-api/docs/deprecations (dicek 26 Desember 2026).
     *
     * @return list<string>
     */
    private static function geminiModels(bool $isVertexExpress): array
    {
        $primary = preg_replace('#^models/#', '', trim((string) config('services.gemini.model')));
        // Alias "-latest" hanya ada di Google AI Studio.
        if ($isVertexExpress && str_ends_with($primary, '-latest')) {
            $primary = '';
        }
        $models = [$primary, self::GEMINI_MODEL, 'gemini-3.5-flash-lite'];
        if (! $isVertexExpress) {
            $models[] = 'gemini-flash-latest';
        }

        return array_values(array_unique(array_filter($models)));
    }

    /** Pesan galat dari luar bisa memuat kunci; kunci tidak boleh masuk log. */
    private static function redactKey(string $message, string $apiKey): string
    {
        return mb_substr(str_replace($apiKey, '[kunci disembunyikan]', $message), 0, 300);
    }
}
