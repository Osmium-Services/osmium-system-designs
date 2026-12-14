<?php

declare(strict_types=1);

namespace Tests\Services\SystemDesigns;

use Osmium\Services\SystemDesigns\Models\SavedDesign;
use PHPUnit\Framework\TestCase;

require_once 'app/core/admin/core/ListView.php';
require_once __DIR__ . '/../models/SavedDesign.php';

/** How the list shows a saved design: what visitors typed is escaped, and the report link is built from the token. */
final class SystemDesignsListTest extends TestCase
{
    /** @return array<string, array<string, mixed>> column definitions by key */
    private function columns(): array
    {
        $list = require __DIR__ . '/../lists/system-designs.php';

        return \array_column($list['designs']['columns'], null, 'key');
    }

    public function test_a_row_gets_its_reference_and_watts_from_the_saved_quote(): void
    {
        $row = SavedDesign::present(['id' => 7, 'quote' => '{"watts":320,"vehicle":"Ford Transit"}']);
        $this->assertSame('Ford Transit', $row['vehicle']);

        $this->assertSame('SB-00007', $row['reference']);
        $this->assertSame(320, $row['watts']);
        $this->assertSame(0, SavedDesign::present(['id' => 1, 'quote' => 'not json'])['watts']);
    }

    public function test_contact_cell_links_the_email_and_escapes_everything(): void
    {
        $cell = $this->columns()['email']['render'](['email' => 'a"b@example.com', 'phone' => '<b>01234</b>'], []);

        $this->assertStringContainsString('href="mailto:a&quot;b@example.com"', $cell);
        $this->assertStringNotContainsString('<b>', $cell);
    }

    public function test_the_report_link_cannot_be_broken_out_of(): void
    {
        $cell = $this->columns()['token']['render'](['token' => 'a"><script>'], []);

        $this->assertStringNotContainsString('<script>', $cell);
        $this->assertStringContainsString('/api/system-builder/report/', $cell);
    }

    public function test_a_revised_design_links_to_what_the_customer_first_sent(): void
    {
        $cell = $this->columns()['token']['render'](['token' => 'abc', 'has_original' => 1], []);
        $this->assertStringContainsString('/api/system-builder/report/abc/', $cell);
        $this->assertStringContainsString('/api/system-builder/original/abc/', $cell);

        $untouched = $this->columns()['token']['render'](['token' => 'abc', 'has_original' => 0], []);
        $this->assertStringNotContainsString('original', $untouched);
    }

    public function testDesignsCanBeDeletedAndRestoredFromTheBin(): void
    {
        $lists = require __DIR__ . '/../lists/system-designs.php';

        $deleteAction = \array_values(\array_filter($lists['designs']['actions'], fn(array $a): bool => ($a['action'] ?? '') === 'delete'));
        $this->assertCount(1, $deleteAction);
        $this->assertSame('system-designs/action/', $lists['designs']['endpoint']);

        $binActions = \array_column($lists['deleted']['actions'], 'action');
        $this->assertSame(['restore', 'permanently_delete'], $binActions);
        $this->assertSame('system-designs/action/', $lists['deleted']['endpoint']);
    }
}
