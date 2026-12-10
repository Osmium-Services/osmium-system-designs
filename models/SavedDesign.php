<?php

declare(strict_types=1);

namespace Osmium\Services\SystemDesigns\Models;

use Osmium\Core\Library\OsmiumPDO;
use Osmium\Core\Models\Model;

/**
 * Designs saved by a site's planner (the system_designs table).
 */
class SavedDesign extends Model
{
    protected ?string $sqlDir = __DIR__ . '/sql';

    public function __construct(OsmiumPDO $database)
    {
        parent::__construct(database: $database, tableName: 'system_designs');
    }

    /** The table belongs to the site, not this service, so a site without it gets a notice and not an error. */
    public function isReady(): bool
    {
        $found = $this->database->prepare(
            sql: 'SELECT COUNT(*) AS n FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :name',
            bindings: [':name' => $this->database->tablePrefix() . 'system_designs'],
        )->single();

        return (int) ($found['n'] ?? 0) > 0;
    }

    /** @return array<int, array<string, mixed>> Every design, newest first, without its drawings */
    public function listAll(): array
    {
        $rows = $this->database->prepare(sql: $this->loadSqlFile('system-design-list.sql'), bindings: [])->resultset();

        return \array_map([self::class, 'present'], $rows);
    }

    /**
     * Adds what the list shows from the saved quote.
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    public static function present(array $row): array
    {
        $quote = \json_decode((string) ($row['quote'] ?? ''), true);
        $row['watts'] = (int) ($quote['watts'] ?? 0);
        $row['vehicle'] = (string) ($quote['vehicle'] ?? '');
        $row['reference'] = 'SB-' . \str_pad((string) $row['id'], 5, '0', STR_PAD_LEFT);

        return $row;
    }
}
