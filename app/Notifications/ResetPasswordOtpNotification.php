<?php

namespace App\Notifications;

use App\Models\PengaturanWebsite;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordOtpNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $otp,
        public readonly string $token,
        public readonly string $email,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $web = PengaturanWebsite::ambil();
        $namaApp = $web->nama_aplikasi ?: config('app.name', 'InvoiceUsaha');
        $url = route('password.reset', ['token' => $this->token, 'email' => $this->email]);

        return (new MailMessage)
            ->subject("Kode OTP Reset Kata Sandi - {$namaApp}")
            ->greeting('Halo,')
            ->line("Kami menerima permintaan untuk mengatur ulang kata sandi akun Anda di {$namaApp}.")
            ->line("Kode OTP Anda adalah: **{$this->otp}**")
            ->line('Kode OTP dan tautan di bawah ini hanya berlaku selama **10 menit**.')
            ->action('Atur Ulang Kata Sandi via Link', $url)
            ->line('Atau masukkan kode OTP 6 digit di atas pada halaman Lupa Kata Sandi.')
            ->line('Jika Anda tidak merasa meminta reset kata sandi, abaikan email ini.');
    }
}
