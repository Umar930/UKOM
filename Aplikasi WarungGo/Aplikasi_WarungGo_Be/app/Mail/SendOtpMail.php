<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SendOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public $otp;
    public $type;

    public function __construct($otp, string $type = 'register')
    {
        $this->otp = $otp;
        $this->type = $type;
    }

    public function build()
    {
        if ($this->type === 'forgot_password') {
            $subject = 'Kode Verifikasi OTP Reset Password WarungGo';
            $title = 'Reset Password Akun WarungGo';
            $description = 'Kami menerima permintaan untuk mereset password akun WarungGo Anda. Gunakan kode OTP berikut untuk melanjutkan:';
            $warning = 'Jika Anda tidak merasa meminta reset password, abaikan email ini dan jangan bagikan kode kepada siapa pun.';
        } else {
            $subject = 'Kode Verifikasi OTP Registrasi WarungGo';
            $title = 'Verifikasi Pendaftaran WarungGo';
            $description = 'Terima kasih telah mendaftar di WarungGo. Masukkan kode OTP berikut untuk menyelesaikan pendaftaran akun Anda:';
            $warning = 'Jangan bagikan kode verifikasi ini kepada siapa pun.';
        }

        $html = "
            <div style='font-family: Arial, sans-serif; max-width: 480px; margin: auto; padding: 20px; border: 1px solid #e0e0e0; border-radius: 8px;'>
                <h2 style='color: #2E7D32; margin-top: 0;'>{$title}</h2>
                <p>{$description}</p>
                <div style='background: #F4F6F8; padding: 14px; text-align: center; border-radius: 6px; margin: 20px 0;'>
                    <span style='font-size: 28px; font-weight: bold; letter-spacing: 6px; color: #111;'>{$this->otp}</span>
                </div>
                <p>Kode ini berlaku selama <strong>5 menit</strong>.</p>
                <p style='font-size: 12px; color: #666;'>{$warning}</p>
            </div>
        ";

        return $this->subject($subject)->html($html);
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Send Otp Mail',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'view.name',
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
