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

    /**
     * Sessions still open, newest first, each with the email and name of the customer whose saved design it was started
     * from (empty for a session without one).
     *
     * @return array<int, array<string, mixed>>
     */
    public function listOpen(): array
    {
        $designs = $this->database->tablePrefix() . 'system_designs';

        return $this->database->prepare(
            sql: 'SELECT s.id, s.viewer_token, s.editor_token, s.label, s.rev, s.created_at, s.expires_at, d.email AS customer_email'
                . ' FROM ' . $this->table() . " s LEFT JOIN {$designs} d ON d.id = s.design_id"
                . ' WHERE s.ended_at IS NULL AND s.expires_at > NOW() ORDER BY s.created_at DESC, s.id DESC',
            bindings: [],
        )->resultset();
    }

    /**
     * The viewer token and the customer's name and email for an open session started from a saved design.
     *
     * @return array{viewerToken: string, name: string, email: string}|null
     */
    public function customerLink(int $id): ?array
    {
        $designs = $this->database->tablePrefix() . 'system_designs';
        $row = $this->database->prepare(
            sql: 'SELECT s.viewer_token, d.name, d.email FROM ' . $this->table() . " s JOIN {$designs} d ON d.id = s.design_id"
                . ' WHERE s.id = :id AND s.ended_at IS NULL AND s.expires_at > NOW()',
            bindings: [':id' => $id],
        )->single();

        return $row ? ['viewerToken' => (string) $row['viewer_token'], 'name' => (string) $row['name'], 'email' => (string) $row['email']] : null;
    }

    public function end(int $id): void
    {
        $this->database->prepare(
            sql: 'UPDATE ' . $this->table() . ' SET ended_at = NOW() WHERE id = :id AND ended_at IS NULL',
            bindings: [':id' => $id],
        );
        $this->database->execute();
    }

    /** Ends every open session on a design, so a deleted design cannot be worked on or watched. */
    public function endForDesign(int $designId): void
    {
        $this->database->prepare(
            sql: 'UPDATE ' . $this->table() . ' SET ended_at = NOW() WHERE design_id = :id AND ended_at IS NULL',
            bindings: [':id' => $designId],
        );
        $this->database->execute();
    }

    /** Removes a design's sessions along with the design. */
    public function removeForDesign(int $designId): void
    {
        $this->database->prepare(sql: 'DELETE FROM ' . $this->table() . ' WHERE design_id = :id', bindings: [':id' => $designId]);
        $this->database->execute();
    }
}
