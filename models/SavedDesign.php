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

    /** The table belongs to the site, not this service, so a site without it (or without its deleted_at column yet) gets a notice and not an error. */
    public function isReady(): bool
    {
        $found = $this->database->prepare(
            sql: "SELECT COUNT(*) AS n FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = :name AND column_name = 'deleted_at'",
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

    /** @return array<int, array<string, mixed>> Deleted designs, most recently deleted first */
    public function listDeleted(): array
    {
        $rows = $this->database->prepare(sql: $this->loadSqlFile('system-design-deleted.sql'), bindings: [])->resultset();

        return \array_map([self::class, 'present'], $rows);
    }

    /** @return array<string, mixed>|null The design with this id, deleted or not, without its drawings */
    public function getById(int $id): ?array
    {
        $table = $this->database->tablePrefix() . 'system_designs';
        $row = $this->database->prepare(sql: "SELECT id, name, deleted_at FROM {$table} WHERE id = :id", bindings: [':id' => $id])->single();

        return $row ? (array) $row : null;
    }

    /** Soft delete: the design stays, so a restore brings it back. */
    public function softDelete(int $id): void
    {
        $table = $this->database->tablePrefix() . 'system_designs';
        $this->database->prepare(sql: "UPDATE {$table} SET deleted_at = NOW() WHERE id = :id AND deleted_at IS NULL", bindings: [':id' => $id]);
        $this->database->execute();
    }

    public function restore(int $id): void
    {
        $table = $this->database->tablePrefix() . 'system_designs';
        $this->database->prepare(sql: "UPDATE {$table} SET deleted_at = NULL WHERE id = :id", bindings: [':id' => $id]);
        $this->database->execute();
    }

    /** Gone for good. Callers only use this on a design that is already in the bin. */
    public function permanentlyDelete(int $id): void
    {
        $table = $this->database->tablePrefix() . 'system_designs';
        $this->database->prepare(sql: "DELETE FROM {$table} WHERE id = :id AND deleted_at IS NOT NULL", bindings: [':id' => $id]);
        $this->database->execute();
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
