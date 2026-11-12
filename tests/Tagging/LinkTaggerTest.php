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

use PHPUnit\Framework\TestCase;
use WSC\SuluWalkerOSBundle\Tagging\AttributeBuilder;
use WSC\SuluWalkerOSBundle\Tagging\LinkTagger;

final class LinkTaggerTest extends TestCase
{
    private const ALL = ['file_download' => true, 'link_outbound' => true, 'contact_click' => true];

    private function tagger(): LinkTagger
    {
        return new LinkTagger(new AttributeBuilder(), '/media/{id}/download/{slug}');
    }

    private function page(string $body): string
    {
        return '<!DOCTYPE html><html><head><title>t</title></head><body>' . $body . '</body></html>';
    }

    public function testTagsSuluDownload(): void
    {
        $html = $this->tagger()->tag($this->page('<a href="/media/12/download/Preisliste%202026.pdf?v=1">PDF</a>'), 'example.com', [], self::ALL);

        self::assertStringContainsString('data-elb="file"', $html);
        self::assertStringContainsString('data-elb-file="name:Preisliste 2026.pdf;type:pdf;id:12"', $html);
        self::assertStringContainsString('data-elbaction="click:download"', $html);
    }

    public function testTagsExternalLinkWithHostOnly(): void
    {
        $html = $this->tagger()->tag($this->page('<a href="https://www.example.org/pfad/seite?token=geheim#x">Extern</a>'), 'example.com', [], self::ALL);

        self::assertStringContainsString('data-elb="link"', $html);
        self::assertStringContainsString('data-elb-link="host:example.org"', $html);
        self::assertStringContainsString('data-elbaction="click:outbound"', $html);
        self::assertStringNotContainsString('geheim', \preg_replace('/href="[^"]*"/', '', $html) ?? '');
    }

    public function testOwnHostsAreNotOutbound(): void
    {
        $page = $this->page('<a href="https://example.com/a">a</a><a href="https://WWW.Example.com/b">b</a><a href="https://shop.example.com/">shop</a><a href="/intern">c</a>');

        $html = $this->tagger()->tag($page, 'example.com', ['shop.example.com'], self::ALL);

        self::assertSame($page, $html);
    }

    /**
     * Die Umleitung in den Shop (#6, Route aus consentanalytics) ist ein eigener Link. Die
     * Shop-Adresse im Parameter `ziel` darf den Link nicht zu `link outbound` machen.
     */
    public function testShopTransitionLinksStayUntouched(): void
    {
        $page = $this->page(
            '<a href="/shop-uebergang?ziel=https://shop.example.org/warenkorb">a</a>'
            . '<a href="/shop-uebergang?ziel=https%3A%2F%2Fshop.example.org%2F">b</a>'
            . '<a href="https://example.com/shop-uebergang?ziel=https://shop.example.org/">c</a>',
        );

        $html = $this->tagger()->tag($page, 'example.com', [], self::ALL);

        self::assertSame($page, $html);
    }

    public function testTagsMailAndPhoneWithoutAddress(): void
    {
        $html = $this->tagger()->tag($this->page('<a href="mailto:max@example.com">m</a><a href="tel:+491234">t</a>'), 'example.com', [], self::ALL);

        self::assertStringContainsString('data-elb-contact="kind:mail"', $html);
        self::assertStringContainsString('data-elb-contact="kind:tel"', $html);
        self::assertStringNotContainsString('data-elb-contact="kind:mail;', $html);
        self::assertStringNotContainsString('data-elb-contact="max', $html);
    }

    public function testExistingWalkerAttributesAreNeverOverwritten(): void
    {
        $page = $this->page('<a href="https://example.org/" data-elb="cta" data-elbaction="click:buy">x</a><a href="tel:1" data-elbaction="click:call">y</a>');

        self::assertSame($page, $this->tagger()->tag($page, 'example.com', [], self::ALL));
    }

    public function testIgnoresAnchorsJavascriptAndOtherSchemes(): void
    {
        $page = $this->page('<a href="#top">a</a><a href="javascript:void(0)">b</a><a href="ftp://example.org/x">c</a><a href="">d</a><a name="x">e</a>');

        self::assertSame($page, $this->tagger()->tag($page, 'example.com', [], self::ALL));
    }

    public function testSwitchedOffEventsAreNotTagged(): void
    {
        $page = $this->page('<a href="https://example.org/">a</a><a href="mailto:a@example.com">b</a><a href="/media/1/download/x.pdf">c</a>');

        self::assertSame($page, $this->tagger()->tag($page, 'example.com', [], ['file_download' => false, 'link_outbound' => false, 'contact_click' => false]));

        $html = $this->tagger()->tag($page, 'example.com', [], ['file_download' => false, 'link_outbound' => true, 'contact_click' => false]);
        self::assertStringContainsString('data-elb="link"', $html);
        self::assertStringNotContainsString('data-elb="file"', $html);
        self::assertStringNotContainsString('data-elb="contact"', $html);
    }

    public function testBrokenHtmlStaysUsable(): void
    {
        $html = $this->tagger()->tag('<div><p>Text <a href="https://example.org/">Link</div><span>offen', 'example.com', [], self::ALL);

        self::assertStringContainsString('data-elb="link"', $html);
        self::assertStringContainsString('Text', $html);
        self::assertStringContainsString('offen', $html);
    }

    public function testSpecialCharactersInTheFileNameDoNotBreakTheHtml(): void
    {
        $html = $this->tagger()->tag($this->page('<a href="/media/3/download/K%C3%A4se%22%3B%27x.pdf">x</a>'), 'example.com', [], self::ALL);

        self::assertStringContainsString('data-elb-file="name:Käse&quot;\;\\\'x.pdf;type:pdf;id:3"', \str_replace('&#039;', "'", $html));
    }

    public function testNoLinksMeansUnchangedInput(): void
    {
        $page = '<p>Nur Text &amp; Umlaute: äöü</p>';

        self::assertSame($page, $this->tagger()->tag($page, 'example.com', [], self::ALL));
    }
}
