<?php

declare(strict_types=1);

namespace SyntaxDevTeam\MiniPortal\Tests\UI;

use PHPUnit\Framework\TestCase;
use SyntaxDevTeam\MiniPortal\UI\Component\DataTable;
use SyntaxDevTeam\MiniPortal\UI\Model\ActionIntent;
use SyntaxDevTeam\MiniPortal\UI\Model\PageAction;
use SyntaxDevTeam\MiniPortal\UI\Model\Pagination;
use SyntaxDevTeam\MiniPortal\UI\Model\SortDirection;
use SyntaxDevTeam\MiniPortal\UI\Model\TableColumn;
use SyntaxDevTeam\MiniPortal\UI\Model\TableRow;
use SyntaxDevTeam\MiniPortal\UI\Model\UiState;
use SyntaxDevTeam\MiniPortal\UI\Theme\Base\BaseTheme;

final class DataTableTest extends TestCase
{
    public function testRendersEscapedRowsSortLinksActionsAndPagination(): void
    {
        $table = new DataTable(
            'Servers <all>',
            '/servers',
            [new TableColumn('name', 'Name', true), new TableColumn('status', 'Status')],
            [new TableRow('srv-1', ['name' => '<Alpha>', 'status' => 'Online & ready'], [
                new PageAction('open', 'Open', ActionIntent::Navigate, '/servers/1'),
            ])],
            sortKey: 'name',
            sortDirection: SortDirection::Ascending,
            pagination: new Pagination(1, 1, 2),
            searchTerm: 'alpha & beta',
        );

        $html = (new BaseTheme())->renderers()->render($table);

        self::assertStringContainsString('Servers &lt;all&gt;', $html);
        self::assertStringContainsString('&lt;Alpha&gt;', $html);
        self::assertStringContainsString('Online &amp; ready', $html);
        self::assertStringContainsString('aria-sort="ascending"', $html);
        self::assertStringContainsString('direction=desc', $html);
        self::assertStringContainsString('rel="next"', $html);
        self::assertStringContainsString('href="/servers/1"', $html);
        self::assertStringNotContainsString('<Alpha>', $html);
    }

    public function testRendersExplicitEmptyState(): void
    {
        $table = new DataTable(
            'Servers',
            '/servers',
            [new TableColumn('name', 'Name')],
            [],
            UiState::Empty,
            'No servers found.',
        );

        $html = (new BaseTheme())->renderers()->render($table);

        self::assertStringContainsString('mp-state--empty', $html);
        self::assertStringContainsString('No servers found.', $html);
        self::assertStringNotContainsString('<table>', $html);
    }

    public function testRejectsRowsThatDoNotMatchColumns(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new DataTable(
            'Servers',
            '/servers',
            [new TableColumn('name', 'Name')],
            [new TableRow('srv-1', ['other' => 'value'])],
        );
    }

    public function testRequiresExplicitEmptyStateForNoRows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new DataTable('Servers', '/servers', [new TableColumn('name', 'Name')], []);
    }
}
