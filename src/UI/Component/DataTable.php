<?php

declare(strict_types=1);

namespace SyntaxDevTeam\MiniPortal\UI\Component;

use SyntaxDevTeam\MiniPortal\UI\Contract\Component;
use SyntaxDevTeam\MiniPortal\UI\Model\ComponentIdentity;
use SyntaxDevTeam\MiniPortal\UI\Model\PageAction;
use SyntaxDevTeam\MiniPortal\UI\Model\Pagination;
use SyntaxDevTeam\MiniPortal\UI\Model\SortDirection;
use SyntaxDevTeam\MiniPortal\UI\Model\TableColumn;
use SyntaxDevTeam\MiniPortal\UI\Model\TableRow;
use SyntaxDevTeam\MiniPortal\UI\Model\UiState;

final readonly class DataTable implements Component
{
    /**
     * @param list<TableColumn> $columns
     * @param list<TableRow> $rows
     * @param array<string, string> $filters
     * @param list<PageAction> $bulkActions
     */
    public function __construct(
        public string $caption,
        public string $baseUrl,
        public array $columns,
        public array $rows,
        public UiState $state = UiState::Success,
        public ?string $stateMessage = null,
        public ?string $sortKey = null,
        public SortDirection $sortDirection = SortDirection::Ascending,
        public ?Pagination $pagination = null,
        public ?string $searchTerm = null,
        public array $filters = [],
        public array $bulkActions = [],
        private ?ComponentIdentity $componentIdentity = null,
    ) {
        if (trim($caption) === '' || !str_starts_with($baseUrl, '/') || str_starts_with($baseUrl, '//') || $columns === []) {
            throw new \InvalidArgumentException('Data table requires a caption, local base URL and columns.');
        }

        $columnKeys = [];
        $sortableKeys = [];
        foreach ($columns as $column) {
            if (isset($columnKeys[$column->key])) {
                throw new \InvalidArgumentException(sprintf('Duplicate table column: %s.', $column->key));
            }
            $columnKeys[$column->key] = true;
            if ($column->sortable) {
                $sortableKeys[$column->key] = true;
            }
        }

        $rowIds = [];
        foreach ($rows as $row) {
            if (isset($rowIds[$row->id])) {
                throw new \InvalidArgumentException(sprintf('Duplicate table row ID: %s.', $row->id));
            }
            $rowIds[$row->id] = true;
            $cellKeys = array_keys($row->cells);
            $declaredKeys = array_keys($columnKeys);
            sort($cellKeys);
            sort($declaredKeys);
            if ($cellKeys !== $declaredKeys) {
                throw new \InvalidArgumentException(sprintf('Table row %s does not match the declared columns.', $row->id));
            }
        }

        if ($sortKey !== null && !isset($sortableKeys[$sortKey])) {
            throw new \InvalidArgumentException('Active sort key must reference a sortable column.');
        }
        if ($state === UiState::Success && $rows === []) {
            throw new \InvalidArgumentException('A successful data table requires rows; use the empty state explicitly.');
        }
        if ($state !== UiState::Success && $rows !== []) {
            throw new \InvalidArgumentException('A non-success data table cannot contain rows.');
        }
        if ($state !== UiState::Success && ($stateMessage === null || trim($stateMessage) === '')) {
            throw new \InvalidArgumentException('A non-success data table requires a state message.');
        }
        foreach ($filters as $name => $_value) {
            if (preg_match('/^[a-z][a-z0-9_.-]{0,63}$/D', $name) !== 1) {
                throw new \InvalidArgumentException('Table filter names must be semantic identifiers.');
            }
        }
    }

    public static function componentType(): string { return 'data_table'; }
    public function identity(): ?ComponentIdentity { return $this->componentIdentity; }
    public function children(): array { return []; }
}
