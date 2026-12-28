<?php

namespace App\Mail;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\MessageConverter;
use Throwable;

class BrevoTransport extends AbstractTransport
{
    public function __construct(private readonly ?string $apiKey)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        if (blank($this->apiKey)) {
            Log::error('Brevo mail request skipped because BREVO_API_KEY is not configured.');

            return;
        }

        try {
            $email = MessageConverter::toEmail($message->getOriginalMessage());
            $payload = [
                'sender' => $this->formatAddress($email->getFrom()[0]),
                'to' => array_map($this->formatAddress(...), $email->getTo()),
                'subject' => $email->getSubject(),
            ];

            foreach (['cc', 'bcc', 'replyTo'] as $field) {
                $addresses = match ($field) {
                    'cc' => $email->getCc(),
                    'bcc' => $email->getBcc(),
                    'replyTo' => $email->getReplyTo(),
                };

                if ($addresses !== []) {
                    $payload[$field] = array_map($this->formatAddress(...), $addresses);
                }
            }

            if ($email->getHtmlBody() !== null) {
                $payload['htmlContent'] = $email->getHtmlBody();
            }

            if ($email->getTextBody() !== null) {
                $payload['textContent'] = $email->getTextBody();
            }

            $response = Http::acceptJson()
                ->withHeaders(['api-key' => $this->apiKey])
                ->timeout(10)
                ->post('https://api.brevo.com/v3/smtp/email', $payload);

            if (! $response->successful()) {
                Log::error('Brevo email API returned a non-success response.', [
                    'status' => $response->status(),
                    'response' => $response->body(),
                ]);
            }
        } catch (Throwable $exception) {
            Log::error('Brevo email request failed.', [
                'exception' => $exception->getMessage(),
            ]);
        }
    }

    public function __toString(): string
    {
        return 'brevo';
    }

    /** @return array{email: string, name?: string} */
    private function formatAddress(Address $address): array
    {
        $formatted = ['email' => $address->getAddress()];

        if ($address->getName() !== '') {
            $formatted['name'] = $address->getName();
        }

        return $formatted;
    }
}
