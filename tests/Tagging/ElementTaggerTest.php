<?php

declare(strict_types=1);

/*
 * This file is part of WSC Sulu WalkerOS Bundle.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

namespace WSC\SuluWalkerOSBundle\Tests\Tagging;

use Dom\HTMLDocument;
use PHPUnit\Framework\TestCase;
use WSC\SuluWalkerOSBundle\DependencyInjection\DefaultRules;
use WSC\SuluWalkerOSBundle\Tagging\AttributeBuilder;
use WSC\SuluWalkerOSBundle\Tagging\ElementTagger;

/**
 * @phpstan-import-type Rule from ElementTagger
 */
final class ElementTaggerTest extends TestCase
{
    private const ALL = ['search' => true, 'accordion_toggle' => true, 'form_submit' => true, 'teaser_click' => true, 'teaser_impression' => true, 'cta_click' => true, 'share_click' => true];

    /**
     * @param array<string, bool> $enabled
     * @param list<Rule> $rules
     */
    private function tagged(string $body, array $enabled = self::ALL, array $rules = []): string
    {
        $document = HTMLDocument::createFromString('<!DOCTYPE html><html><head></head><body>' . $body . '</body></html>', \LIBXML_NOERROR);
        (new ElementTagger(new AttributeBuilder()))->apply($document, $enabled, $rules);

        return $document->saveHtml();
    }

    public function testAccordionSummaryGetsEntityAndToggleAction(): void
    {
        $html = $this->tagged("<details><summary>  Wie lange\n dauert das? </summary>x</details>");

        self::assertStringContainsString('data-elb="accordion"', $html);
        self::assertStringContainsString('data-elb-accordion="name:Wie lange dauert das?"', $html);
        self::assertStringContainsString('data-elbaction="click:toggle"', $html);
    }

    public function testSearchFormWithTermIsTaggedOnTheForm(): void
    {
        $html = $this->tagged('<form method="get"><input type="search" name="q" value="A; B"></form>');

        self::assertMatchesRegularExpression('/<form[^>]*data-elb="search"/', $html);
        self::assertStringContainsString('data-elb-search="term:A\; B"', $html);
        self::assertStringContainsString('data-elbaction="load:view"', $html);
    }

    public function testEmptySearchFieldIsNotTagged(): void
    {
        self::assertStringNotContainsString('data-elb', $this->tagged('<form><input type="search" name="q" value=""></form>'));
        self::assertStringNotContainsString('data-elb', $this->tagged('<form><input type="search" name="q"></form>'));
    }

    public function testSwitchedOffEventsAreNotTagged(): void
    {
        $html = $this->tagged('<details><summary>x</summary></details>', ['accordion_toggle' => false, 'search' => true]);

        self::assertStringNotContainsString('data-elb', $html);
    }

    public function testExistingWalkerAttributesAreKept(): void
    {
        $html = $this->tagged('<details><summary data-elb="mine">x</summary></details>');

        self::assertStringNotContainsString('data-elb="accordion"', $html);
        self::assertStringContainsString('data-elb="mine"', $html);
    }

    public function testRulesOnTheSameElementMergeTheirActions(): void
    {
        $html = $this->tagged(
            '<article class="iw-article-card"><h3 class="iw-article-card__title">Titel</h3></article>',
            self::ALL,
            DefaultRules::TAILWIND_THEME,
        );

        self::assertStringContainsString('data-elb-teaser="name:Titel"', $html);
        self::assertStringContainsString('data-elbaction="click;visible"', $html);
    }

    public function testOnlyTheEnabledRuleActionIsWritten(): void
    {
        $html = $this->tagged(
            '<article class="iw-article-card"><h3 class="iw-article-card__title">Titel</h3></article>',
            ['teaser_impression' => true],
            DefaultRules::TAILWIND_THEME,
        );

        self::assertStringContainsString('data-elbaction="visible"', $html);
    }

    public function testAttributeSourceAndEmptyValuesAreDropped(): void
    {
        $rules = [['event' => 'cta_click', 'selector' => 'a.cta', 'entity' => 'cta', 'action' => 'click', 'data' => ['title' => '@attr:title', 'name' => '@text', 'fixed' => 'yes']]];
        $html = $this->tagged('<a class="cta" title="T" href="/x"></a>', ['cta_click' => true], $rules);

        self::assertStringContainsString('data-elb-cta="title:T;fixed:yes"', $html);
    }

    public function testLongTextIsCut(): void
    {
        $html = $this->tagged('<details><summary>' . \str_repeat('a', 300) . '</summary></details>');

        self::assertStringContainsString('name:' . \str_repeat('a', 100) . '"', $html);
    }

    public function testEventsListContainsBuiltInAndRuleEvents(): void
    {
        $events = (new ElementTagger(new AttributeBuilder()))->events(DefaultRules::TAILWIND_THEME);

        self::assertContains('search', $events);
        self::assertContains('accordion_toggle', $events);
        self::assertContains('share_click', $events);
        self::assertSame($events, \array_values(\array_unique($events)));
    }

    public function testEachStageGetsItsOwnHiddenMarker(): void
    {
        $html = $this->tagged('<p>x</p>', ['page_scroll' => true, 'engagement' => true]);

        self::assertStringContainsString('<body><p>x</p>', $html);
        self::assertStringContainsString('<div hidden="" data-wsc-elb-marker="page_scroll_25" data-wsc-scroll="25" data-elbaction="scroll(100):scroll_25"></div>', $html);
        self::assertStringContainsString('<div hidden="" data-wsc-elb-marker="page_scroll_100" data-wsc-scroll="100" data-elbaction="scroll(100):scroll_100"></div>', $html);
        self::assertStringContainsString('<div hidden="" data-wsc-elb-marker="engagement_15" data-elbaction="wait(15000):engaged_15"></div>', $html);
        self::assertStringContainsString('<div hidden="" data-wsc-elb-marker="engagement_60" data-elbaction="wait(60000):engaged_60"></div>', $html);
    }

    /**
     * walker.js fires every action of a trigger type on one element at each of its stages (#32).
     */
    public function testNoElementCarriesTwoStagesOfTheSameTrigger(): void
    {
        $document = HTMLDocument::createFromString('<!DOCTYPE html><html><head></head><body><p>x</p></body></html>', \LIBXML_NOERROR);
        (new ElementTagger(new AttributeBuilder()))->apply($document, ['page_scroll' => true, 'engagement' => true], []);

        foreach ($document->querySelectorAll('[data-elbaction]') as $element) {
            $types = \array_map(
                static fn (string $action): string => (string) \strtok($action, '(:'),
                \explode(';', (string) $element->getAttribute('data-elbaction')),
            );
            self::assertSame(\array_values(\array_unique($types)), $types);
        }
    }

    public function testSecondRuleWithTheSameStageTriggerIsIgnored(): void
    {
        $rules = [
            ['event' => 'cta_click', 'selector' => '.box', 'entity' => 'box', 'action' => 'wait(5000):seen_5', 'data' => []],
            ['event' => 'cta_click', 'selector' => '.box', 'entity' => 'box', 'action' => 'wait(9000):seen_9', 'data' => []],
            ['event' => 'cta_click', 'selector' => '.box', 'entity' => 'box', 'action' => 'click', 'data' => []],
        ];
        $html = $this->tagged('<div class="box">x</div>', ['cta_click' => true], $rules);

        self::assertStringContainsString('data-elbaction="wait(5000):seen_5;click"', $html);
        self::assertStringNotContainsString('seen_9', $html);
    }

    public function testUserDataSwitchMarksTheBodyWithoutData(): void
    {
        $html = $this->tagged('<p>x</p>', ['user_data' => true]);

        self::assertStringContainsString('<body data-wsc-userdata="">', $html);
        self::assertStringNotContainsString('data-elb', $html);
    }

    public function testUserDataSwitchOffLeavesTheBodyAlone(): void
    {
        $html = $this->tagged('<p>x</p>', ['user_data' => false]);

        self::assertStringNotContainsString('data-wsc-userdata', $html);
    }

    public function testUserDataSwitchKeepsAnExistingAttribute(): void
    {
        $document = HTMLDocument::createFromString('<body data-wsc-userdata="own"><p>x</p></body>', \LIBXML_NOERROR);

        self::assertFalse((new ElementTagger(new AttributeBuilder()))->apply($document, ['user_data' => true], []));
        self::assertStringContainsString('data-wsc-userdata="own"', $document->saveHtml());
    }

    public function testOnlyTheEnabledGroupGetsMarkers(): void
    {
        $html = $this->tagged('<p>x</p>', ['engagement' => true]);

        self::assertStringNotContainsString('data-wsc-scroll', $html);
        self::assertStringContainsString('wait(15000):engaged_15', $html);
    }

    public function testThemeBodyIsUntouchedAndMarkersAreNotDuplicated(): void
    {
        $document = HTMLDocument::createFromString('<!DOCTYPE html><html><head></head><body data-elbaction="load:hello" data-elbglobals="a:b"></body></html>', \LIBXML_NOERROR);
        $tagger = new ElementTagger(new AttributeBuilder());
        self::assertTrue($tagger->apply($document, ['engagement' => true], []));
        self::assertFalse($tagger->apply($document, ['engagement' => true], []));
        $html = $document->saveHtml();

        self::assertStringContainsString('<body data-elbaction="load:hello" data-elbglobals="a:b">', $html);
        self::assertSame(1, \substr_count($html, 'engaged_15'));
    }

    public function testNoMarkersWhenBothEventsAreOff(): void
    {
        $html = $this->tagged('<p>x</p>', ['page_scroll' => false, 'engagement' => false]);

        self::assertStringNotContainsString('data-elbaction', $html);
        self::assertStringNotContainsString('data-wsc-elb-marker', $html);
    }

    public function testYoutubeEmbedIsTaggedAndGetsJsApi(): void
    {
        $html = $this->tagged('<div data-consent-src-value="https://www.youtube.com/embed/abc_123"><iframe src="https://www.youtube.com/embed/abc_123"></iframe></div>', ['video' => true]);

        self::assertStringContainsString('data-elb="video"', $html);
        self::assertStringContainsString('data-elb-video="provider:youtube;id:abc_123"', $html);
        self::assertSame(1, \substr_count($html, 'data-elb="video"'));
        self::assertSame(2, \substr_count($html, 'enablejsapi=1'));
    }

    public function testYoutubePlaylistUsesTheListId(): void
    {
        $html = $this->tagged('<iframe src="https://www.youtube.com/embed/videoseries?list=PL123"></iframe>', ['video' => true]);

        self::assertStringContainsString('data-elb-video="provider:youtube;id:PL123"', $html);
        self::assertStringContainsString('list=PL123&amp;enablejsapi=1', $html);
    }

    public function testVimeoIsTaggedWithoutChangingTheAddress(): void
    {
        $html = $this->tagged('<iframe src="https://player.vimeo.com/video/987654"></iframe>', ['video' => true]);

        self::assertStringContainsString('data-elb-video="provider:vimeo;id:987654"', $html);
        self::assertStringNotContainsString('enablejsapi', $html);
    }

    public function testHostedVideoIsTaggedWithItsFileName(): void
    {
        $html = $this->tagged('<video src="/uploads/media/Mein%20Film.mp4" controls></video>', ['video' => true]);

        self::assertStringContainsString('data-elb-video="provider:file;id:Mein Film"', $html);
    }

    public function testForeignIframesAndSwitchedOffVideoStayUntouched(): void
    {
        self::assertStringNotContainsString('data-elb', $this->tagged('<iframe src="https://example.org/embed/1"></iframe>', ['video' => true]));
        self::assertStringNotContainsString('data-elb', $this->tagged('<iframe src="https://www.youtube.com/embed/abc"></iframe>', ['video' => false]));
    }
}
