<?php

declare(strict_types=1);

namespace SyntaxDevTeam\MiniPortal\UI\Theme\Base\Renderer;

use SyntaxDevTeam\MiniPortal\UI\Component\StatePanel;
use SyntaxDevTeam\MiniPortal\UI\Contract\Component;
use SyntaxDevTeam\MiniPortal\UI\Model\ActionIntent;
use SyntaxDevTeam\MiniPortal\UI\Rendering\ComponentRenderer;
use SyntaxDevTeam\MiniPortal\UI\Rendering\ComponentRendererIdentity;
use SyntaxDevTeam\MiniPortal\UI\Rendering\Html;
use SyntaxDevTeam\MiniPortal\UI\Rendering\RendererRegistry;

final class StatePanelRenderer implements ComponentRenderer
{
    public function render(Component $component, RendererRegistry $_registry): string
    {
        if (!$component instanceof StatePanel) {
            throw new \LogicException('StatePanelRenderer received an unsupported component.');
        }

        $role = in_array($component->state->value, ['error', 'permission_denied'], true) ? 'alert' : 'status';
        $action = '';
        if ($component->action !== null) {
            $label = Html::escape($component->action->label);
            $action = $component->action->intent === ActionIntent::Navigate && $component->action->url !== null
                ? '<a class="mp-state__action" href="' . Html::escape($component->action->url) . '">' . $label . '</a>'
                : '<button class="mp-state__action" type="button" data-action-intent="' . $component->action->intent->value . '"'
                    . ($component->action->url === null ? '' : ' data-action-url="' . Html::escape($component->action->url) . '"') . '>' . $label . '</button>';
        }

        return '<section class="mp-state mp-state--' . $component->state->value . '" role="' . $role . '"'
            . Html::identityAttribute(new ComponentRendererIdentity($component)) . '><h2 class="mp-state__title">'
            . Html::escape($component->title) . '</h2><p>' . Html::escape($component->message) . '</p>' . $action . '</section>';
    }
}
