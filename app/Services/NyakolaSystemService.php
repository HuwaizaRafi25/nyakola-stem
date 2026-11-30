<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\EmailLog;
use App\Models\User;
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
                Mail::html($bodyHtml, function ($message) use ($recipient, $subject) {
                    $message->to($recipient->email, $recipient->name)->subject($subject);
                });
                $status = 'sent';
            } catch (\Throwable $e) {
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
}
