<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ResetPassword::toMailUsing(function (User $user, string $token): MailMessage {
            $url = rtrim(config('app.frontend_url'), '/') . '/reset-password?' . http_build_query([
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ]);
            $minutes = config('auth.passwords.' . config('auth.defaults.passwords') . '.expire');

            return (new MailMessage)
                ->subject('Reset Password HydraVision')
                ->greeting('Halo, ' . $user->name)
                ->line('Kami menerima permintaan untuk mengatur ulang password akun HydraVision Anda.')
                ->action('Buat Password Baru', $url)
                ->line("Tautan ini berlaku selama {$minutes} menit dan hanya dapat digunakan satu kali.")
                ->line('Jika Anda tidak meminta reset password, abaikan email ini. Password Anda tidak akan berubah.')
                ->salutation('Salam, Tim HydraVision');
        });
    }
}
