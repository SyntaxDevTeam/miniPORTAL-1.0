<?php

declare(strict_types=1);

namespace SyntaxDevTeam\MiniPortal\UI\Component;

use SyntaxDevTeam\MiniPortal\UI\Contract\Component;
use SyntaxDevTeam\MiniPortal\UI\Model\ComponentIdentity;
use SyntaxDevTeam\MiniPortal\UI\Model\PageAction;
use SyntaxDevTeam\MiniPortal\UI\Model\UiState;

final readonly class StatePanel implements Component
{
    public function __construct(
        public UiState $state,
        public string $title,
        public string $message,
        public ?PageAction $action = null,
        private ?ComponentIdentity $componentIdentity = null,
    ) {
        if ($state === UiState::Success || trim($title) === '' || trim($message) === '') {
            throw new \InvalidArgumentException('State panel requires a non-success state, title and message.');
        }
    }

    public static function componentType(): string { return 'state_panel'; }
    public function identity(): ?ComponentIdentity { return $this->componentIdentity; }
    public function children(): array { return []; }
}
