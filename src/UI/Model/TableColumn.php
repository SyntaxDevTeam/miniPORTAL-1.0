<?php

declare(strict_types=1);

namespace SyntaxDevTeam\MiniPortal\UI\Model;

final readonly class TableColumn
{
    public function __construct(
        public string $key,
        public string $label,
        public bool $sortable = false,
    ) {
        if (preg_match('/^[a-z][a-z0-9_.-]{0,63}$/D', $key) !== 1 || trim($label) === '') {
            throw new \InvalidArgumentException('Table column requires a valid key and label.');
        }
    }
}
