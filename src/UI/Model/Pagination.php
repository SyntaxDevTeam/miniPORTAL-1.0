<?php

declare(strict_types=1);

namespace SyntaxDevTeam\MiniPortal\UI\Model;

final readonly class Pagination
{
    public int $pageCount;

    public function __construct(
        public int $page,
        public int $pageSize,
        public int $totalItems,
    ) {
        if ($page < 1 || $pageSize < 1 || $pageSize > 250 || $totalItems < 0) {
            throw new \InvalidArgumentException('Pagination values are outside their supported range.');
        }

        $this->pageCount = max(1, (int) ceil($totalItems / $pageSize));
        if ($page > $this->pageCount) {
            throw new \InvalidArgumentException('Pagination page exceeds the available page count.');
        }
    }
}
