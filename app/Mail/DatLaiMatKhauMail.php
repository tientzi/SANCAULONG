<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DatLaiMatKhauMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $hoTen,
        public string $lienKetDatLai,
        public int $soPhutHieuLuc = 60,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Đặt lại mật khẩu - Sân Cầu Lông Ngôi Sao',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.dat-lai-mat-khau',
        );
    }
}
