<?php

declare(strict_types=1);

namespace SyntaxDevTeam\MiniPortal\UI\Model;

enum UiState: string
{
    case Success = 'success';
    case Loading = 'loading';
    case Empty = 'empty';
    case Degraded = 'degraded';
    case Error = 'error';
    case PermissionDenied = 'permission_denied';
}
