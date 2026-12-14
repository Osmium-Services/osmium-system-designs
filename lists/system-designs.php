<?php

declare(strict_types=1);

/**
 * Designs sent from the site's planner, rendered by Osmium\Modules\Admin\Core\ListView. Read only: each row links to
 * the PDF report the site builds for it.
 */
return [
    'designs' => [
        'id' => 'system-designs',
        'title' => 'System Designs',
        'icon' => 'bx-ruler',
        'noun' => ['design', 'designs'],
        'order' => [8, 'desc'], // Submitted, newest first
        'emptyText' => 'No system designs yet',
        'columns' => [
            ['key' => 'reference', 'label' => 'Reference', 'type' => 'text', 'nowrap' => true],
            ['key' => 'name', 'label' => 'Name', 'type' => 'text', 'nowrap' => true],
            [
                'key' => 'email',
                'label' => 'Contact',
                'type' => 'html',
                'nowrap' => true,
                'render' => function (array $row, array $context): string {
                    $email = \htmlspecialchars((string) ($row['email'] ?? ''));
                    $phone = \htmlspecialchars((string) ($row['phone'] ?? ''));

                    return '<a href="mailto:' . $email . '">' . $email . '</a><br><small class="text-muted">' . $phone . '</small>';
                },
            ],
            ['key' => 'vehicle', 'label' => 'Vehicle', 'type' => 'text', 'fill' => true],
            ['key' => 'watts', 'label' => 'Watts', 'type' => 'text', 'nowrap' => true],
            [
                'key' => 'total',
                'label' => 'Estimate',
                'type' => 'text',
                'nowrap' => true,
                'format' => fn(string $value): string => '£' . \number_format((float) $value, 2),
            ],
            [
                'key' => 'token',
                'label' => 'Report',
                'type' => 'html',
                'nowrap' => true,
                'render' => function (array $row, array $context): string {
                    $token = \rawurlencode((string) ($row['token'] ?? ''));
                    $html = '<a href="/api/system-builder/report/' . $token . '/" target="_blank" rel="noopener">PDF</a>';
                    // a revised design keeps what the customer first sent
                    if (!empty($row['has_original'])) $html .= ' <span class="text-muted">&middot;</span> <a href="/api/system-builder/original/' . $token . '/" target="_blank" rel="noopener">Original</a>';

                    return $html;
                },
            ],
            [
                'key' => 'id',
                'label' => 'Live',
                'type' => 'html',
                'nowrap' => true,
                'render' => function (array $row, array $context): string {
                    if (empty($context['liveReady'])) return '';

                    return '<button type="button" class="btn btn-sm btn-outline-primary" data-live-design="' . (int) ($row['id'] ?? 0) . '">Start live session</button>';
                },
            ],
            [
                'key' => 'created_at',
                'label' => 'Submitted',
                'type' => 'text',
                'small' => true,
                'nowrap' => true,
                'sortKey' => 'created_at',
                'format' => fn(string $value): string => \date('j M Y, g:ia', (\strtotime($value) ?: 0)),
            ],
        ],
    ],
];
