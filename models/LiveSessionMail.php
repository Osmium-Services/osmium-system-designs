<?php

declare(strict_types=1);

namespace Osmium\Services\SystemDesigns\Models;

/**
 * The email that gives a customer the link to watch their design live. One builder, so the real email and the sample in
 * Settings > Email are the same words. Free of the database and the mailer.
 */
final class LiveSessionMail
{
    /** @return array{subject: string, html: string} */
    public static function build(string $customerName, string $link, string $siteName): array
    {
        $h = fn (string $text): string => \htmlspecialchars($text, ENT_QUOTES);

        return [
            'subject' => "Watch your {$siteName} system design live",
            'html' => '<p>Hello ' . $h($customerName) . ',</p>'
                . '<p>Here is your private link to watch your system design on screen while we talk it through. You can only watch: we make the changes, and you will see them as we go.</p>'
                . '<p><a href="' . $h($link) . '"><strong>Watch your design live</strong></a></p>'
                . '<p>The link stops working after ' . LiveSession::HOURS . ' hours.</p>',
        ];
    }
}
