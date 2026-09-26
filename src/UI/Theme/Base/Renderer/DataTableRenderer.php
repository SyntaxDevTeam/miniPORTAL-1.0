<?php

declare(strict_types=1);

namespace SyntaxDevTeam\MiniPortal\UI\Theme\Base\Renderer;

use SyntaxDevTeam\MiniPortal\UI\Component\DataTable;
use SyntaxDevTeam\MiniPortal\UI\Component\StatePanel;
use SyntaxDevTeam\MiniPortal\UI\Contract\Component;
use SyntaxDevTeam\MiniPortal\UI\Model\ActionIntent;
use SyntaxDevTeam\MiniPortal\UI\Model\SortDirection;
use SyntaxDevTeam\MiniPortal\UI\Model\UiState;
use SyntaxDevTeam\MiniPortal\UI\Rendering\ComponentRenderer;
use SyntaxDevTeam\MiniPortal\UI\Rendering\ComponentRendererIdentity;
use SyntaxDevTeam\MiniPortal\UI\Rendering\Html;
use SyntaxDevTeam\MiniPortal\UI\Rendering\RendererRegistry;

final class DataTableRenderer implements ComponentRenderer
{
    public function render(Component $component, RendererRegistry $registry): string
    {
        if (!$component instanceof DataTable) {
            throw new \LogicException('DataTableRenderer received an unsupported component.');
        }

        $toolbar = $this->toolbar($component);
        $content = $component->state === UiState::Success
            ? $this->table($component)
            : $registry->render(new StatePanel(
                $component->state,
                $this->stateTitle($component->state),
                (string) $component->stateMessage,
            ));

        return '<section class="mp-data-table"' . Html::identityAttribute(new ComponentRendererIdentity($component)) . '>'
            . '<div class="mp-data-table__header"><h2>' . Html::escape($component->caption) . '</h2>' . $toolbar . '</div>'
            . $content . $this->pagination($component) . '</section>';
    }

    private function toolbar(DataTable $table): string
    {
        $filters = '';
        foreach ($table->filters as $name => $value) {
            $filters .= '<input type="hidden" name="' . Html::escape($name) . '" value="' . Html::escape($value) . '">';
        }
        if ($table->sortKey !== null) {
            $filters .= '<input type="hidden" name="sort" value="' . Html::escape($table->sortKey) . '">'
                . '<input type="hidden" name="direction" value="' . $table->sortDirection->value . '">';
        }

        return '<form class="mp-data-table__search" action="' . Html::escape($table->baseUrl) . '" method="get" role="search">'
            . $filters . '<label><span class="mp-visually-hidden">Szukaj w tabeli</span><input type="search" name="search"'
            . ($table->searchTerm === null ? '' : ' value="' . Html::escape($table->searchTerm) . '"')
            . ' placeholder="Szukaj…"></label><button type="submit">Szukaj</button></form>';
    }

    private function table(DataTable $table): string
    {
        $hasActions = array_filter($table->rows, static fn ($row): bool => $row->actions !== []) !== [];
        $hasBulk = $table->bulkActions !== [];
        $head = $hasBulk ? '<th scope="col"><span class="mp-visually-hidden">Wybierz</span></th>' : '';
        foreach ($table->columns as $column) {
            $label = Html::escape($column->label);
            if ($column->sortable) {
                $direction = $table->sortKey === $column->key ? $table->sortDirection->reversed() : SortDirection::Ascending;
                $ariaSort = $table->sortKey === $column->key
                    ? ' aria-sort="' . ($table->sortDirection === SortDirection::Ascending ? 'ascending' : 'descending') . '"'
                    : '';
                $label = '<a href="' . Html::escape($this->url($table, ['sort' => $column->key, 'direction' => $direction->value, 'page' => '1'])) . '">'
                    . $label . ($table->sortKey === $column->key ? ' <span aria-hidden="true">' . ($table->sortDirection === SortDirection::Ascending ? '↑' : '↓') . '</span>' : '') . '</a>';
                $head .= '<th scope="col"' . $ariaSort . '>' . $label . '</th>';
            } else {
                $head .= '<th scope="col">' . $label . '</th>';
            }
        }
        if ($hasActions) {
            $head .= '<th scope="col">Akcje</th>';
        }

        $body = '';
        foreach ($table->rows as $row) {
            $cells = $hasBulk ? '<td><input type="checkbox" name="selection[]" value="' . Html::escape($row->id) . '" aria-label="Wybierz wiersz ' . Html::escape($row->id) . '"></td>' : '';
            foreach ($table->columns as $column) {
                $value = $row->cells[$column->key];
                $cells .= '<td>' . Html::escape($value === null ? '—' : (string) $value) . '</td>';
            }
            if ($hasActions) {
                $actions = '';
                foreach ($row->actions as $action) {
                    $actions .= $this->action($action);
                }
                $cells .= '<td><div class="mp-table-actions">' . $actions . '</div></td>';
            }
            $body .= '<tr data-row-id="' . Html::escape($row->id) . '">' . $cells . '</tr>';
        }

        $bulk = '';
        if ($hasBulk) {
            foreach ($table->bulkActions as $action) {
                $bulk .= $this->action($action);
            }
            $bulk = '<div class="mp-data-table__bulk" aria-label="Akcje zbiorcze">' . $bulk . '</div>';
        }

        return $bulk . '<div class="mp-data-table__scroll"><table><caption class="mp-visually-hidden">'
            . Html::escape($table->caption) . '</caption><thead><tr>' . $head . '</tr></thead><tbody>' . $body . '</tbody></table></div>';
    }

    private function pagination(DataTable $table): string
    {
        $pagination = $table->pagination;
        if ($pagination === null || $pagination->pageCount < 2 || $table->state !== UiState::Success) {
            return '';
        }

        $previous = $pagination->page > 1
            ? '<a rel="prev" href="' . Html::escape($this->url($table, ['page' => (string) ($pagination->page - 1)])) . '">Poprzednia</a>'
            : '<span aria-disabled="true">Poprzednia</span>';
        $next = $pagination->page < $pagination->pageCount
            ? '<a rel="next" href="' . Html::escape($this->url($table, ['page' => (string) ($pagination->page + 1)])) . '">Następna</a>'
            : '<span aria-disabled="true">Następna</span>';

        return '<nav class="mp-pagination" aria-label="Stronicowanie tabeli">' . $previous . '<span>Strona '
            . $pagination->page . ' z ' . $pagination->pageCount . '</span>' . $next . '</nav>';
    }

    /** @param array<string, string> $overrides */
    private function url(DataTable $table, array $overrides): string
    {
        $query = $table->filters;
        if ($table->searchTerm !== null && $table->searchTerm !== '') {
            $query['search'] = $table->searchTerm;
        }
        if ($table->sortKey !== null) {
            $query['sort'] = $table->sortKey;
            $query['direction'] = $table->sortDirection->value;
        }
        $query = array_merge($query, $overrides);
        return $table->baseUrl . (str_contains($table->baseUrl, '?') ? '&' : '?') . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }

    private function action(\SyntaxDevTeam\MiniPortal\UI\Model\PageAction $action): string
    {
        $label = Html::escape($action->label);
        if ($action->intent === ActionIntent::Navigate && $action->url !== null) {
            return '<a href="' . Html::escape($action->url) . '">' . $label . '</a>';
        }
        return '<button type="button" data-action-intent="' . $action->intent->value . '"'
            . ($action->url === null ? '' : ' data-action-url="' . Html::escape($action->url) . '"')
            . ($action->confirmationRequired ? ' data-confirmation-required="true"' : '') . '>' . $label . '</button>';
    }

    private function stateTitle(UiState $state): string
    {
        return match ($state) {
            UiState::Loading => 'Ładowanie danych',
            UiState::Empty => 'Brak danych',
            UiState::Degraded => 'Ograniczona dostępność',
            UiState::Error => 'Nie udało się pobrać danych',
            UiState::PermissionDenied => 'Brak uprawnień',
            UiState::Success => throw new \LogicException('Success is not a table placeholder state.'),
        };
    }
}
