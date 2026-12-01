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
        string $bodyHtml
    ): EmailLog {
        $status = 'logged_local';

        if (config('mail.default') === 'smtp' && ! empty(config('mail.mailers.smtp.username'))) {
            try {
                Mail::html($bodyHtml, function ($message) use ($recipient, $subject): void {
                    $message->to($recipient->email, $recipient->name)->subject($subject);
                });
                $status = 'sent';
            } catch (\Throwable $e) {
                Log::warning('SMTP email dispatch failed, falling back to local log.', ['error' => $e->getMessage()]);
                $status = 'logged_local';
            }
        }

        $log = EmailLog::create([
            'user_id' => $recipient->id,
            'recipient_email' => $recipient->email,
            'recipient_name' => $recipient->name,
            'category' => $category,
            'subject' => $subject,
            'body_html' => $bodyHtml,
            'delivery_status' => $status,
            'sent_at' => now(),
        ]);

        self::logActivity(
            $recipient,
            'email.dispatched',
            "Email kategori {$category} berjudul \"{$subject}\" dikirim ke {$recipient->email} ({$status}).",
            'EmailLog',
            $log->id
        );

        return $log;
    }

    public static function hasGeminiKey(): bool
    {
        $apiKey = (string) config('services.gemini.key', '');

        return $apiKey !== '' && $apiKey !== 'isi_api_key_gemini_kamu_di_sini';
    }

    /**
     * Call Gemini generateContent API with resilient model fallback and observability.
     *
     * @param  array<int, array{role: string, parts: array<int, array{text: string}>}>  $contents
     */
    public static function callGemini(
        array $contents,
        ?string $systemInstruction = null,
        bool $jsonMode = false,
        float $temperature = 0.5,
        int $maxOutputTokens = 360
    ): ?string {
        if (! self::hasGeminiKey()) {
            Cache::put('nyakola_gemini_last_status', 'unconfigured', now()->addMinutes(15));

            return null;
        }

        $apiKey = (string) config('services.gemini.key');
        $primaryModel = (string) config('services.gemini.model', 'gemini-flash-latest');
        $candidateModels = array_values(array_unique([
            $primaryModel,
            'gemini-flash-latest',
            'gemini-2.5-flash',
            'gemini-2.0-flash',
        ]));

        $payload = [
            'contents' => $contents,
            'generationConfig' => [
                'temperature' => $temperature,
                'maxOutputTokens' => $maxOutputTokens,
            ],
        ];

        if ($systemInstruction !== null && $systemInstruction !== '') {
            $payload['systemInstruction'] = [
                'parts' => [['text' => $systemInstruction]],
            ];
        }

        if ($jsonMode) {
            $payload['generationConfig']['responseMimeType'] = 'application/json';
        }

        foreach ($candidateModels as $model) {
            try {
                $response = Http::timeout(12)->post(
                    "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}",
                    $payload
                );

                if ($response->successful()) {
                    $text = $response->json('candidates.0.content.parts.0.text');
                    if (is_string($text) && trim($text) !== '') {
                        Cache::put('nyakola_gemini_last_status', 'ok:' . $model, now()->addMinutes(15));

                        return trim($text);
                    }
                }

                $statusCode = $response->status();
                Log::warning('Gemini API non-successful response.', [
                    'model' => $model,
                    'status' => $statusCode,
                ]);
                Cache::put('nyakola_gemini_last_status', 'http_' . $statusCode, now()->addMinutes(10));

                if (! in_array($statusCode, [404, 429, 503], true)) {
                    break;
                }
            } catch (\Throwable $e) {
                Log::warning('Gemini API request exception.', [
                    'model' => $model,
                    'error' => $e->getMessage(),
                ]);
                Cache::put('nyakola_gemini_last_status', 'exception', now()->addMinutes(10));
            }
        }

        return null;
    }
}
