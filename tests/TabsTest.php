<?php

/**
 * This file is part of milpa/agent-workspace — the agent's workspace inside a Milpa app.
 *
 * (c) Rodrigo Vicente - TeamX Agency — https://teamx.agency <hola@teamx.agency>
 *
 * @license Apache-2.0
 *
 * @link    https://github.com/getmilpa/agent-workspace
 */

declare(strict_types=1);

namespace Milpa\AgentWorkspace\Tests;

use Milpa\AgentWorkspace\Live\Tabs;
use Milpa\AgentWorkspace\Live\TabsComponent;
use Milpa\Eventing\EventDispatcher;
use Milpa\Live\ValueObjects\ComponentContext;
use Milpa\Live\ValueObjects\InteractionRequest;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

/**
 * The tablist is the shell's third pure-Milpa-Components surface (greenhouse decisions/0189): a declared
 * component whose `select` action declares the shared `desktop.tab` signal that the panes and dock read.
 */
final class TabsTest extends TestCase
{
    public function testItRendersAsAMilpaLiveComponentWithASignalDrivenActiveTab(): void
    {
        $html = (new Tabs('secret'))->render();

        self::assertStringContainsString('data-milpa-component="desktop-tabs"', $html);
        self::assertStringContainsString('data-milpa-state="tabs"', $html);
        self::assertStringContainsString('security="signed"', $html);
        // All four tabs, each bound to the shared `desktop.tab` signal for click and aria-selected.
        self::assertStringContainsString('data-tab="chat"', $html);
        self::assertStringContainsString('data-tab="work"', $html);
        self::assertStringContainsString('data-tab="activity"', $html);
        self::assertStringContainsString('data-tab="context"', $html);
        // The strip is a DECLARED VIEW (greenhouse decisions/0211): its behaviour is the `desktopTabs`
        // factory, so the markup asks the component (`choose` / `chosen`) instead of reaching into the
        // store, and the signal it drives is named once, on the root.
        self::assertStringContainsString('x-data="desktopTabs" data-milpa-config="' . htmlspecialchars('{"signal":"desktop.tab","active":"chat"}') . '"', $html);
        self::assertStringContainsString('data-tab="work" @click="choose" :aria-selected="chosen"', $html);
        self::assertStringNotContainsString('$store.milpa', $html, 'the store is the factory\'s to touch, not the markup\'s');
        // Its look is a declared file, not an inline style attribute.
        self::assertStringContainsString('class="mui-tabs milpa-tabs"', $html);
        self::assertStringNotContainsString('style=', $html);
        // Conversation is the server-rendered default.
        self::assertStringContainsString('data-tab="chat" @click', $html);
        self::assertStringContainsString('aria-selected="true">Conversation', $html);
    }

    public function testItEmitsRenderEventsSoPluginsCanExtendIt(): void
    {
        $events = new EventDispatcher(new NullLogger());
        $events->subscribe(Tabs::BEFORE_RENDER, static function (string $n, array $p): void {
            $p['tabs']->props['activeTab'] = 'work';
        });
        $events->subscribe(Tabs::AFTER_RENDER, static function (string $n, array $p): void {
            $p['tabs']->html .= '<!-- tabs extended -->';
        });

        $html = (new Tabs('secret', $events))->render();

        self::assertStringContainsString('tabs extended', $html, 'after_render changed the html');
        // before_render changed the active tab, so the server-rendered aria-selected lands on Work.
        self::assertStringContainsString('data-tab="work" @click="choose" :aria-selected="chosen" aria-selected="true"', $html);
        self::assertStringContainsString(htmlspecialchars('"active":"work"'), $html, 'the factory is told which tab the server painted');
    }

    /** A plugin may add a tab, and its key is text like its label: it never closes the attribute it is written in. */
    public function testTheKeyOfATabAPluginAddsIsTextAndNotMarkup(): void
    {
        $events = new EventDispatcher(new NullLogger());
        $events->subscribe(Tabs::BEFORE_RENDER, static function (string $n, array $p): void {
            $p['tabs']->props['tabs'] = [['key' => 'a"><img src=x onerror=alert(1)>', 'label' => '<b>mine</b>'], ['key' => 'notes', 'label' => 'Notes']];
            $p['tabs']->props['activeTab'] = 'notes';
        });

        $html = (new Tabs('secret', $events))->render();

        self::assertStringContainsString('data-tab="a&quot;&gt;&lt;img src=x onerror=alert(1)&gt;" @click="choose"', $html);
        self::assertStringNotContainsString('<img', $html);
        self::assertStringNotContainsString('<b>', $html);
        self::assertStringContainsString('data-tab="notes" @click="choose" :aria-selected="chosen" aria-selected="true">Notes', $html, 'control: an ordinary key is what it was');
    }

    public function testTheComponentSelectActionDeclaresTheTabSignal(): void
    {
        $contract = TabsComponent::contract();
        self::assertSame('desktop-tabs', $contract->name);
        self::assertArrayHasKey('select', $contract->actions);

        $component = new TabsComponent();
        $state = $component->mount(['activeTab' => 'chat'], new ComponentContext('tabs'));
        $result = $component->handle(new InteractionRequest('tabs', 'desktop-tabs', 'select', $state, ['tab' => 'activity']));

        self::assertSame('activity', $result->state->data['activeTab']);
        self::assertSame([['type' => 'state', 'key' => 'desktop.tab', 'value' => 'activity']], $result->effects);
    }
}
