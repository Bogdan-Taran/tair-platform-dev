<?php

namespace App\Mail;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\MessageConverter;

class SmtpBzTransport extends AbstractTransport
{
    private const ENDPOINT = 'https://api.smtp.bz/v1/smtp/send';

    public function __construct(private readonly string $apiKey)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        if (trim($this->apiKey) === '') {
            throw new TransportException('The SMTP.BZ API key is missing.');
        }

        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $recipients = $message->getEnvelope()->getRecipients();

        if (count($recipients) !== 1 || $email->getAttachments() !== []) {
            throw new TransportException('This SMTP.BZ transport supports one recipient and no attachments.');
        }

        $sender = $email->getFrom()[0] ?? $message->getEnvelope()->getSender();
        $recipient = $recipients[0];
        $text = $email->getTextBody() ?? '';

        try {
            $response = Http::asMultipart()
                ->acceptJson()
                ->withHeaders(['Authorization' => $this->apiKey])
                ->withoutRedirecting()
                ->connectTimeout(3)
                ->timeout(10)
                ->post(self::ENDPOINT, [
                    'from' => $sender->getAddress(),
                    'name' => $sender->getName(),
                    'to' => $recipient->getAddress(),
                    'to_name' => $recipient->getName(),
                    'subject' => $email->getSubject() ?? '',
                    'html' => $email->getHtmlBody() ?? nl2br(e($text)),
                    'text' => $text,
                ]);
        } catch (ConnectionException) {
            throw new TransportException('Could not connect to SMTP.BZ.');
        }

        if (! $response->successful() || $response->json('result') !== true) {
            throw new TransportException('SMTP.BZ did not accept the email (HTTP '.$response->status().').');
        }
    }

    public function __toString(): string
    {
        return 'smtp-bz';
    }
}
