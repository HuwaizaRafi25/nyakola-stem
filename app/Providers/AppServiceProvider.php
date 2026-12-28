<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // Tanggal dan waktu selalu berbahasa Indonesia, apa pun APP_LOCALE di server. "5 jam lalu", bukan "5 jam yang lalu".
        Carbon::setLocale('id');
        Carbon::getTranslator()->setMessages('id', ['ago' => ':time lalu']);

        Paginator::defaultView('components.pagination');
        Paginator::defaultSimpleView('components.pagination-simple');

        // Bilah dunia NYAKOLA di header: runtut, tetes hari ini, target, surat belum dibaca, dan lencana baru untuk dirayakan.
        View::composer('layouts.app', function ($view): void {
            $user = auth()->user();
            if (! $user) {
                return;
            }
            $unread = \App\Models\EmailLog::where('user_id', $user->id)->whereNull('read_at')->count();
            $world = ['unread' => $unread];
            $celebrationBadges = collect();
            if ($user->isStudent() && ! $user->needsOnboarding()) {
                $rewards = app(\App\Services\Gamification::class);
                $world += [
                    'streak' => $rewards->streak($user),
                    'today' => $rewards->tetesOn($user, $rewards->today()),
                    'goal' => max(1, (int) $user->daily_goal),
                ];
                if (request()->isMethod('GET') && ! request()->expectsJson() && ! request()->routeIs('learn.player.package')) {
                    $celebrationBadges = $rewards->takeUnseen($user);
                }
            }
            $view->with('world', $world);
            $view->with('celebrationBadges', $celebrationBadges);
        });

        ResetPassword::toMailUsing(function ($notifiable, string $token) {
            $url = route('password.reset', ['token' => $token, 'email' => $notifiable->getEmailForPasswordReset()]);

            return (new MailMessage)
                ->subject('Atur ulang kata sandi NYAKOLA')
                ->greeting('Halo, '.$notifiable->name)
                ->line('Kami menerima permintaan untuk membuat kata sandi baru bagi akunmu.')
                ->action('Buat kata sandi baru', $url)
                ->line('Tautan ini berlaku 60 menit. Kalau kamu tidak memintanya, abaikan email ini; kata sandimu tetap sama.')
                ->salutation('Salam, NYAKOLA');
        });

        if (
            $this->app->environment('production')
            && (str_starts_with((string) config('app.url'), 'https://') || request()->header('X-Forwarded-Proto') === 'https')
        ) {
            URL::forceScheme('https');
        }
    }
}
