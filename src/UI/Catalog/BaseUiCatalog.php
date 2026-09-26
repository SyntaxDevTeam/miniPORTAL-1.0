<?php

declare(strict_types=1);

namespace SyntaxDevTeam\MiniPortal\UI\Catalog;

use SyntaxDevTeam\MiniPortal\UI\Component\Alert;
use SyntaxDevTeam\MiniPortal\UI\Component\Card;
use SyntaxDevTeam\MiniPortal\UI\Component\Heading;
use SyntaxDevTeam\MiniPortal\UI\Component\Stack;
use SyntaxDevTeam\MiniPortal\UI\Component\Text;
use SyntaxDevTeam\MiniPortal\UI\Component\CheckboxField;
use SyntaxDevTeam\MiniPortal\UI\Component\Form;
use SyntaxDevTeam\MiniPortal\UI\Component\SelectField;
use SyntaxDevTeam\MiniPortal\UI\Component\TextField;
use SyntaxDevTeam\MiniPortal\UI\Component\DataTable;
use SyntaxDevTeam\MiniPortal\UI\Component\StatePanel;
use SyntaxDevTeam\MiniPortal\UI\Model\ActionIntent;
use SyntaxDevTeam\MiniPortal\UI\Model\AlertSeverity;
use SyntaxDevTeam\MiniPortal\UI\Model\ComponentIdentity;
use SyntaxDevTeam\MiniPortal\UI\Model\PageRegion;
use SyntaxDevTeam\MiniPortal\UI\Model\TextTone;
use SyntaxDevTeam\MiniPortal\UI\Model\FormMethod;
use SyntaxDevTeam\MiniPortal\UI\Model\InputType;
use SyntaxDevTeam\MiniPortal\UI\Model\PageAction;
use SyntaxDevTeam\MiniPortal\UI\Model\Pagination;
use SyntaxDevTeam\MiniPortal\UI\Model\SortDirection;
use SyntaxDevTeam\MiniPortal\UI\Model\TableColumn;
use SyntaxDevTeam\MiniPortal\UI\Model\TableRow;
use SyntaxDevTeam\MiniPortal\UI\Model\UiState;
use SyntaxDevTeam\MiniPortal\UI\PageDefinition;

final class BaseUiCatalog
{
    /** @param array<string, string> $query */
    public function page(array $query = []): PageDefinition
    {
        return new PageDefinition(
            'ui-catalog-base',
            'Base UI Catalog',
            'application',
            [PageRegion::CONTENT => [new Stack([
                new Heading('Typography', 2),
                new Text('Default text'),
                new Text('Muted text', TextTone::Muted),
                new Alert('Informational message', AlertSeverity::Info),
                new Alert('Operation failed', AlertSeverity::Error, 'Error'),
                new Card([new Text('Card content')], 'Card title'),
                new Card([new Form('/catalog/example', FormMethod::Post, [
                    new TextField('email', 'E-mail', InputType::Email, required: true, help: 'Adres używany do powiadomień.'),
                    new SelectField('database', 'Silnik bazy', ['mysql' => 'MySQL', 'pgsql' => 'PostgreSQL'], 'pgsql', true),
                    new CheckboxField('maintenance', 'Tryb konserwacji'),
                ], 'Zapisz ustawienia', 'catalog-csrf-token')], 'Form API'),
                $this->serviceTable($query),
                new DataTable(
                    'Ostatnie zadania',
                    '/admin',
                    [new TableColumn('job', 'Zadanie'), new TableColumn('status', 'Stan')],
                    [],
                    UiState::Empty,
                    'Nie uruchomiono jeszcze żadnych zadań.',
                ),
                new StatePanel(
                    UiState::Degraded,
                    'Tryb demonstracyjny',
                    'Panel korzysta obecnie z danych katalogowych do czasu podłączenia modułów domenowych.',
                ),
            ], new ComponentIdentity('catalog.content'))]],
        );
    }

    /** @param array<string, string> $query */
    private function serviceTable(array $query): DataTable
    {
        $services = [
            ['id' => 'audit', 'service' => 'Audit', 'provider' => 'Database', 'status' => 'Gotowa'],
            ['id' => 'cache', 'service' => 'Cache', 'provider' => 'APCu', 'status' => 'Gotowa'],
            ['id' => 'filesystem', 'service' => 'Filesystem', 'provider' => 'Local', 'status' => 'Gotowa'],
            ['id' => 'http', 'service' => 'HTTP Client', 'provider' => 'Streams', 'status' => 'Gotowa'],
            ['id' => 'jobs', 'service' => 'Jobs', 'provider' => 'Database', 'status' => 'W toku'],
            ['id' => 'realtime', 'service' => 'Realtime', 'provider' => 'In-memory', 'status' => 'Baseline'],
            ['id' => 'storage', 'service' => 'Storage', 'provider' => 'PDO', 'status' => 'Gotowa'],
            ['id' => 'ui', 'service' => 'UI Core', 'provider' => 'Server-driven', 'status' => 'W toku'],
        ];

        $search = trim($query['search'] ?? '');
        if ($search !== '') {
            $needle = strtolower($search);
            $services = array_values(array_filter(
                $services,
                static fn (array $service): bool => str_contains(strtolower(implode(' ', $service)), $needle),
            ));
        }

        $sortKey = in_array($query['sort'] ?? '', ['service', 'provider'], true) ? $query['sort'] : 'service';
        $direction = ($query['direction'] ?? '') === SortDirection::Descending->value
            ? SortDirection::Descending
            : SortDirection::Ascending;
        usort($services, static function (array $left, array $right) use ($sortKey, $direction): int {
            $result = strcasecmp($left[$sortKey], $right[$sortKey]);
            return $direction === SortDirection::Ascending ? $result : -$result;
        });

        $pageSize = 3;
        $totalItems = count($services);
        $pageCount = max(1, (int) ceil($totalItems / $pageSize));
        $requestedPage = filter_var($query['page'] ?? '1', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $page = min(is_int($requestedPage) ? $requestedPage : 1, $pageCount);
        $pageRows = array_slice($services, ($page - 1) * $pageSize, $pageSize);
        $rows = array_map(
            static fn (array $service): TableRow => new TableRow(
                $service['id'],
                ['service' => $service['service'], 'provider' => $service['provider'], 'status' => $service['status']],
                [new PageAction($service['id'] . '-filter', 'Filtruj', ActionIntent::Navigate, '/admin?search=' . rawurlencode($service['service']))],
            ),
            $pageRows,
        );

        return new DataTable(
            'Usługi platformy',
            '/admin',
            [
                new TableColumn('service', 'Usługa', true),
                new TableColumn('provider', 'Provider', true),
                new TableColumn('status', 'Stan'),
            ],
            $rows,
            $rows === [] ? UiState::Empty : UiState::Success,
            $rows === [] ? 'Brak usług pasujących do wyszukiwania.' : null,
            $sortKey,
            $direction,
            new Pagination($page, $pageSize, $totalItems),
            $search === '' ? null : $search,
            componentIdentity: new ComponentIdentity('catalog.services'),
        );
    }
}
