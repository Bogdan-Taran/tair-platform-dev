<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class EmailCodeMessage extends Mailable
{
    public function __construct(public string $code, public string $purpose) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: match ($this->purpose) {
            'register', 'email_change' => 'Подтверждение электронной почты',
            'password' => 'Восстановление пароля',
            'sign' => 'Подтверждение подписания договора',
            default => 'Код входа в ТАИР.Договоры',
        });
    }

    public function content(): Content
    {
        return new Content(text: 'contracts.mail-code');
    }
}
