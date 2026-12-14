<?php

declare(strict_types=1);

namespace Osmium\Services\SystemDesigns\Models;

use Osmium\Core\Library\MailerFactory;

/**
 * System Designs' email for the admin Email settings test tool, offered through the email.samples hook. It is the real
 * email built from made-up data (no customer, a link that opens no session) and sent to the address given and nobody else.
 */
final class LiveSessionSamples
{
    public const SAMPLE_NAME = 'Jane Doe';
    public const SAMPLE_TOKEN = '00000000000000000000000000000000';

    /**
     * @param array<string, mixed> $payload
     * @return array<int, array{id: string, label: string, group: string, handler: string}>
     */
    public static function samples(array $payload): array
    {
        return [
            ['id' => 'system-designs.live_link', 'label' => 'Live design session link (sample data)', 'group' => 'System Designs', 'handler' => self::class . '::sendLink'],
        ];
    }

    /**
     * @param array{toEmail: string, osmium: \Osmium\Core\Osmium} $payload
     * @return array{success: bool, error?: string}
     */
    public static function sendLink(array $payload): array
    {
        $config = $payload['osmium']->config ?? throw new \LogicException('The service needs the site config');
        $link = \rtrim((string) $config->site->FQDN, '/') . '/system-builder/?watch=' . self::SAMPLE_TOKEN;
        $mail = LiveSessionMail::build(customerName: self::SAMPLE_NAME, link: $link, siteName: (string) $config->site->name);

        return MailerFactory::make($config)->send(
            recipients: [['email' => $payload['toEmail'], 'name' => '']],
            subject: $mail['subject'],
            htmlBody: $mail['html'],
        );
    }
}
