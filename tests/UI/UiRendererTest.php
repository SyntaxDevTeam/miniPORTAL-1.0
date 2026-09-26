<?php

declare(strict_types=1);

namespace SyntaxDevTeam\MiniPortal\Tests\UI;

use PHPUnit\Framework\TestCase;
use SyntaxDevTeam\MiniPortal\UI\Component\Alert;
use SyntaxDevTeam\MiniPortal\UI\Component\Text;
use SyntaxDevTeam\MiniPortal\UI\Model\AlertSeverity;
use SyntaxDevTeam\MiniPortal\UI\Model\ComponentIdentity;
use SyntaxDevTeam\MiniPortal\UI\Model\PageRegion;
use SyntaxDevTeam\MiniPortal\UI\PageDefinition;
use SyntaxDevTeam\MiniPortal\UI\Rendering\UiRenderer;
use SyntaxDevTeam\MiniPortal\UI\Theme\Base\BaseTheme;

final class UiRendererTest extends TestCase
{
    public function testRendersPageRegionAndSingleComponentFromOneTree(): void
    {
        $text = new Text('Shared <content>', componentIdentity: new ComponentIdentity('content.shared'));
        $page = new PageDefinition('fragments', 'Fragments', 'application', [PageRegion::CONTENT => [$text]]);
        $renderer = new UiRenderer(new BaseTheme());

        self::assertStringContainsString('<!doctype html>', $renderer->page($page));
        self::assertSame(
            '<section data-page-region="content"><p class="mp-text mp-text--default" data-component-id="content.shared">Shared &lt;content&gt;</p></section>',
            $renderer->region($page, PageRegion::CONTENT),
        );
        self::assertSame(
            '<p class="mp-text mp-text--default" data-component-id="content.shared">Shared &lt;content&gt;</p>',
            $renderer->component($text),
        );
    }

    public function testRendersTransportNeutralOutOfBandAndErrorReplacements(): void
    {
        $renderer = new UiRenderer(new BaseTheme());
        $status = new Alert('Updated', AlertSeverity::Success, componentIdentity: new ComponentIdentity('system.status'));

        self::assertStringContainsString('data-out-of-band="true"', $renderer->outOfBand($status));
        self::assertStringContainsString('data-component-target="system.status"', $renderer->outOfBand($status));
        self::assertStringContainsString('data-error-replacement="dashboard.content"', $renderer->errorReplacement($status, 'dashboard.content'));
    }

    public function testOutOfBandRenderingRequiresStableIdentity(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new UiRenderer(new BaseTheme()))->outOfBand(new Text('No identity'));
    }
}
