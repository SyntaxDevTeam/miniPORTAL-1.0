<?php

declare(strict_types=1);

namespace SyntaxDevTeam\MiniPortal\UI\Rendering;

use SyntaxDevTeam\MiniPortal\UI\Contract\Component;
use SyntaxDevTeam\MiniPortal\UI\Contract\Theme;
use SyntaxDevTeam\MiniPortal\UI\Model\PageRegion;
use SyntaxDevTeam\MiniPortal\UI\PageDefinition;

final readonly class UiRenderer
{
    public function __construct(private Theme $theme)
    {
    }

    public function page(PageDefinition $page, string $language = 'pl'): string
    {
        return $this->theme->render($page, $language);
    }

    public function region(PageDefinition $page, string $region): string
    {
        PageRegion::validate($region);
        return '<section data-page-region="' . Html::escape($region) . '">'
            . $this->theme->renderers()->renderMany($page->region($region)) . '</section>';
    }

    public function component(Component $component): string
    {
        return $this->theme->renderers()->render($component);
    }

    public function outOfBand(Component $component): string
    {
        $identity = $component->identity()?->value;
        if ($identity === null) {
            throw new \InvalidArgumentException('Out-of-band rendering requires a component identity.');
        }
        return '<div data-out-of-band="true" data-component-target="' . Html::escape($identity) . '">'
            . $this->component($component) . '</div>';
    }

    public function errorReplacement(Component $component, string $target): string
    {
        if (preg_match('/^[a-z][a-z0-9_.-]{0,127}$/D', $target) !== 1) {
            throw new \InvalidArgumentException('Error replacement requires a semantic target.');
        }
        return '<div data-error-replacement="' . Html::escape($target) . '">' . $this->component($component) . '</div>';
    }
}
