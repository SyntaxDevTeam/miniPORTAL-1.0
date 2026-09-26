<?php

declare(strict_types=1);

namespace SyntaxDevTeam\MiniPortal\UI\Model;

final readonly class TableRow
{
    /** @var array<string, scalar|null> */
    public array $cells;

    /**
     * @param array<string, mixed> $cells
     * @param list<PageAction> $actions
     */
    public function __construct(
        public string $id,
        array $cells,
        public array $actions = [],
    ) {
        if (preg_match('/^[A-Za-z0-9][A-Za-z0-9_.:-]{0,127}$/D', $id) !== 1 || $cells === []) {
            throw new \InvalidArgumentException('Table row requires a valid ID and cells.');
        }
        $validatedCells = [];
        foreach ($cells as $key => $value) {
            if (preg_match('/^[a-z][a-z0-9_.-]{0,63}$/D', $key) !== 1 || (!is_scalar($value) && $value !== null)) {
                throw new \InvalidArgumentException('Table cells require semantic keys and scalar or null values.');
            }
            $validatedCells[$key] = $value;
        }
        $this->cells = $validatedCells;

        $actionIds = [];
        foreach ($actions as $action) {
            if (isset($actionIds[$action->id])) {
                throw new \InvalidArgumentException(sprintf('Duplicate row action ID: %s.', $action->id));
            }
            $actionIds[$action->id] = true;
        }
    }
}
