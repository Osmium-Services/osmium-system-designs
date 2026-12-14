<?php

declare(strict_types=1);

namespace Osmium\Services\SystemDesigns\Models;

use Osmium\Core\Library\OsmiumPDO;

/**
 * Live planner sessions (the site's system_live table): staff start one, work on the planner with the staff link, and
 * the customer watches with the viewer link. The table belongs to the site, like system_designs.
 */
class LiveSession
{
    public const HOURS = 48;

    public function __construct(private OsmiumPDO $database)
    {
    }

    private function table(): string
    {
        return $this->database->tablePrefix() . 'system_live';
    }

    public function isReady(): bool
    {
        $found = $this->database->prepare(
            sql: 'SELECT COUNT(*) AS n FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :name',
            bindings: [':name' => $this->table()],
        )->single();

        return (int) ($found['n'] ?? 0) > 0;
    }

    /**
     * Starts a session for one saved design: named for its customer and, when the design kept its layout, opened on it.
     *
     * @return array{id: int, viewerToken: string, editorToken: string}|null null when there is no such design
     */
    public function createFromDesign(int $designId): ?array
    {
        $designs = $this->database->tablePrefix() . 'system_designs';
        $row = $this->database->prepare(
            sql: "SELECT name, layout FROM {$designs} WHERE id = :id",
            bindings: [':id' => $designId],
        )->single();
        if (!$row) return null;

        $viewer = \bin2hex(\random_bytes(16));
        $editor = \bin2hex(\random_bytes(16));
        $layout = $row['layout'] === null || $row['layout'] === '' ? null : (string) $row['layout'];
        $this->database->prepare(
            sql: 'INSERT INTO ' . $this->table() . ' (viewer_token, editor_token, label, design_id, design, rev, expires_at)
                  VALUES (:viewer, :editor, :label, :designId, :design, :rev, DATE_ADD(NOW(), INTERVAL ' . self::HOURS . ' HOUR))',
            bindings: [':viewer' => $viewer, ':editor' => $editor, ':label' => \mb_substr((string) $row['name'], 0, 100), ':designId' => $designId, ':design' => $layout, ':rev' => $layout === null ? 0 : 1],
        );
        $this->database->execute();

        return ['id' => (int) $this->database->lastInsertId(), 'viewerToken' => $viewer, 'editorToken' => $editor];
    }

    /** @return array<int, array<string, mixed>> Sessions still open, newest first */
    public function listOpen(): array
    {
        return $this->database->prepare(
            sql: 'SELECT id, viewer_token, editor_token, label, rev, created_at, expires_at FROM ' . $this->table()
                . ' WHERE ended_at IS NULL AND expires_at > NOW() ORDER BY created_at DESC, id DESC',
            bindings: [],
        )->resultset();
    }

    public function end(int $id): void
    {
        $this->database->prepare(
            sql: 'UPDATE ' . $this->table() . ' SET ended_at = NOW() WHERE id = :id AND ended_at IS NULL',
            bindings: [':id' => $id],
        );
        $this->database->execute();
    }
}
