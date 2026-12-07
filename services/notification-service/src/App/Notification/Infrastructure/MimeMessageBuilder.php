<?php

declare(strict_types=1);

namespace App\Notification\Infrastructure;

use App\Notification\Domain\EmailNotification;
use Ramsey\Uuid\Uuid;

final class MimeMessageBuilder
{
    public static function build(EmailNotification $email, string $sender, string $id, ?string $pdf = null, ?string $invoiceHtml = null): string
    {
        if (!filter_var($sender, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $sender) || !Uuid::isValid($id)) {
            throw new \InvalidArgumentException('Invalid message envelope');
        }
        if (($email->invoiceId !== null) !== ($pdf !== null)) {
            throw new \InvalidArgumentException('Missing or unexpected invoice attachment');
        }

        $headers = "From: <$sender>\r\nTo: <{$email->recipient}>\r\n"
            . 'Subject: ' . self::subject($email->subject) . "\r\n"
            . "Message-ID: <$id@bro-world.local>\r\n"
            . 'Date: ' . gmdate('D, d M Y H:i:s') . " +0000\r\nMIME-Version: 1.0\r\n";

        if ($invoiceHtml !== null && ($pdf === null || $email->html !== null)) {
            throw new \InvalidArgumentException('Invalid invoice HTML alternative');
        }
        $html = $email->html ?? $invoiceHtml;
        $body = self::part('text/plain; charset=UTF-8', $email->body);
        if ($html !== null) {
            $body = self::multipart('alternative', [
                $body, self::part('text/html; charset=UTF-8', $html),
            ]);
        }
        if ($pdf !== null) {
            $body = self::multipart('mixed', [
                $body, self::part('application/pdf', $pdf, $email->invoiceNumber . '.pdf'),
            ]);
        }

        return $headers . $body;
    }

    private static function subject(string $subject): string
    {
        if (!mb_check_encoding($subject, 'UTF-8')) {
            throw new \InvalidArgumentException('Invalid subject encoding');
        }

        $words = [];
        while ($subject !== '') {
            $chunk = mb_strcut($subject, 0, 42, 'UTF-8');
            $words[] = '=?UTF-8?B?' . base64_encode($chunk) . '?=';
            $subject = substr($subject, strlen($chunk));
        }

        return implode("\r\n ", $words);
    }

    private static function part(string $type, string $body, ?string $filename = null): string
    {
        return "Content-Type: $type\r\n"
            . ($filename === null ? '' : "Content-Disposition: attachment; filename=\"$filename\"\r\n")
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($body), 76, "\r\n");
    }

    private static function multipart(string $type, array $parts): string
    {
        $boundary = 'bw_' . bin2hex(random_bytes(16));
        return "Content-Type: multipart/$type; boundary=\"$boundary\"\r\n\r\n"
            . implode('', array_map(static fn (string $part): string => "--$boundary\r\n" . $part, $parts))
            . "--$boundary--\r\n";
    }
}
