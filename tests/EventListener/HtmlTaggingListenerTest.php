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

namespace WSC\SuluWalkerOSBundle\Tests\EventListener;

use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Sulu\Component\Webspace\Analyzer\RequestAnalyzerInterface;
use Sulu\Component\Webspace\Webspace;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use WSC\SuluWalkerOSBundle\DependencyInjection\Configuration;
use WSC\SuluWalkerOSBundle\EventListener\HtmlTaggingListener;
use WSC\SuluWalkerOSBundle\Service\TaggingSettings;
use WSC\SuluWalkerOSBundle\Service\WebspaceTagging;
use WSC\SuluWalkerOSBundle\Tagging\AttributeBuilder;
use WSC\SuluWalkerOSBundle\Tagging\ElementTagger;
use WSC\SuluWalkerOSBundle\Tagging\LinkTagger;

final class HtmlTaggingListenerTest extends TestCase
{
    private const HTML = '<!DOCTYPE html><html><head></head><body><a href="https://example.org/">x</a></body></html>';

    /**
     * @param array<string, mixed> $config
     * @param list<array{event: string, selector: string, entity: string, action: string, data: array<string, string>}> $rules
     */
    private function listener(array $config, bool $withWebspace = true, ?LinkTagger $tagger = null, array $rules = []): HtmlTaggingListener
    {
        /** @var array{defaults: array{enabled: bool, events: array<string, bool|null>}, webspaces: array<string, array{enabled: bool|null, events: array<string, bool|null>}>} $processed */
        $processed = (new Processor())->processConfiguration(new Configuration(), [$config]);

        $webspace = null;
        if ($withWebspace) {
            $webspace = new Webspace();
            $webspace->setKey('example');
        }
        $analyzer = $this->createStub(RequestAnalyzerInterface::class);
        $analyzer->method('getWebspace')->willReturn($webspace);

        return new HtmlTaggingListener(
            new WebspaceTagging(new TaggingSettings($processed), $analyzer),
            $tagger ?? new LinkTagger(new AttributeBuilder(), '/media/{id}/download/{slug}'),
            new ElementTagger(new AttributeBuilder()),
            $this->createStub(LoggerInterface::class),
            [],
            $rules,
        );
    }

    private function dispatch(HtmlTaggingListener $listener, Response $response, int $type = HttpKernelInterface::MAIN_REQUEST): Response
    {
        $kernel = $this->createStub(HttpKernelInterface::class);
        $listener->tagHtml(new ResponseEvent($kernel, Request::create('https://example.com/'), $type, $response));

        return $response;
    }

    private function html(string $content = self::HTML, int $status = 200): Response
    {
        return new Response($content, $status, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    public function testTagsHtmlResponseWhenEnabled(): void
    {
        $response = $this->dispatch($this->listener(['defaults' => ['enabled' => true]]), $this->html());

        self::assertStringContainsString('data-elb="link"', (string) $response->getContent());
    }

    public function testTaggingOffLeavesTheResponseIdentical(): void
    {
        $response = $this->dispatch($this->listener([]), $this->html());

        self::assertSame(self::HTML, $response->getContent());
    }

    public function testAllResponsibleEventsOffLeavesTheResponseIdentical(): void
    {
        $off = \array_fill_keys(['file_download', 'link_outbound', 'contact_click', 'search', 'accordion_toggle', 'page_scroll', 'engagement'], false);
        $config = ['defaults' => ['enabled' => true, 'events' => $off]];

        self::assertSame(self::HTML, $this->dispatch($this->listener($config), $this->html())->getContent());
    }

    public function testIgnoresWhatIsNotAWebsiteHtmlPage(): void
    {
        $listener = $this->listener(['defaults' => ['enabled' => true]]);

        self::assertSame(self::HTML, $this->dispatch($listener, $this->html(self::HTML, 404))->getContent());
        self::assertSame(self::HTML, $this->dispatch($listener, $this->html(), HttpKernelInterface::SUB_REQUEST)->getContent());
        self::assertSame(self::HTML, $this->dispatch($listener, new Response(self::HTML, 200, ['Content-Type' => 'text/plain']))->getContent());
        $json = new JsonResponse(['a' => '<a href="https://example.org/">']);
        $jsonBefore = $json->getContent();
        self::assertSame($jsonBefore, $this->dispatch($listener, $json)->getContent());
        $redirect = new RedirectResponse('https://example.org/');
        $redirectBefore = $redirect->getContent();
        self::assertSame($redirectBefore, $this->dispatch($listener, $redirect)->getContent());
        $streamed = new StreamedResponse(static function (): void {
        }, 200, ['Content-Type' => 'text/html']);
        self::assertInstanceOf(StreamedResponse::class, $this->dispatch($listener, $streamed));
    }

    public function testWithoutWebspaceNothingIsTagged(): void
    {
        $response = $this->dispatch($this->listener(['defaults' => ['enabled' => true]], false), $this->html());

        self::assertSame(self::HTML, $response->getContent());
    }

    public function testRendererFailureNeverBreaksThePage(): void
    {
        $tagger = $this->createStub(LinkTagger::class);
        $tagger->method('apply')->willThrowException(new \RuntimeException('boom'));

        $response = $this->dispatch($this->listener(['defaults' => ['enabled' => true]], true, $tagger), $this->html());

        self::assertSame(self::HTML, $response->getContent());
    }

    public function testElementsAreTaggedInTheSameRun(): void
    {
        $html = '<!DOCTYPE html><html><head></head><body><details><summary>Frage</summary>x</details></body></html>';
        $response = $this->dispatch($this->listener(['defaults' => ['enabled' => true]]), $this->html($html));

        self::assertStringContainsString('data-elb="accordion"', (string) $response->getContent());
    }

    public function testConfiguredRuleIsApplied(): void
    {
        $rules = [['event' => 'cta_click', 'selector' => '.cta', 'entity' => 'cta', 'action' => 'click', 'data' => []]];
        $html = '<!DOCTYPE html><html><head></head><body><p class="cta">x</p></body></html>';
        $response = $this->dispatch($this->listener(['defaults' => ['enabled' => true]], true, null, $rules), $this->html($html));

        self::assertStringContainsString('data-elb="cta"', (string) $response->getContent());
    }

    public function testPageMarkersOnlyInFullDocuments(): void
    {
        $listener = $this->listener(['defaults' => ['enabled' => true]]);

        $page = (string) $this->dispatch($listener, $this->html())->getContent();
        self::assertSame(1, \substr_count($page, 'data-wsc-elb-marker="engagement_15"'));

        // Fragments without their own <body> (debug toolbar, ESI) would add a second set to the page
        $fragment = (string) $this->dispatch($listener, $this->html('<div id="toolbar"><a href="https://example.org/">x</a></div>'))->getContent();
        self::assertStringContainsString('data-elb="link"', $fragment);
        self::assertStringNotContainsString('data-wsc-elb-marker', $fragment);
    }
}
