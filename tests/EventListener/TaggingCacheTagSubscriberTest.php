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

use FOS\HttpCacheBundle\Http\SymfonyResponseTagger;
use PHPUnit\Framework\TestCase;
use Sulu\Component\Webspace\Analyzer\RequestAnalyzerInterface;
use Sulu\Component\Webspace\Webspace;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use WSC\SuluWalkerOSBundle\Cache\TaggingCache;
use WSC\SuluWalkerOSBundle\EventListener\TaggingCacheTagSubscriber;

final class TaggingCacheTagSubscriberTest extends TestCase
{
    public function testTagIsSetBeforeFosTagListenerWritesTheHeader(): void
    {
        $tagger = new SymfonyResponseTagger();
        $dispatcher = new EventDispatcher();

        // Stand-in for FOS\HttpCacheBundle\EventListener\TagListener, which writes the header at priority 0.
        // Registered first, as in the container: equal priorities would otherwise run in registration order.
        $dispatcher->addListener(KernelEvents::RESPONSE, static function (ResponseEvent $event) use ($tagger): void {
            $event->getResponse()->headers->set($tagger->getTagsHeaderName(), $tagger->getTagsHeaderValue());
        }, 0);
        $dispatcher->addSubscriber(new TaggingCacheTagSubscriber($tagger, $this->analyzer(new Webspace())));

        $event = $this->dispatch($dispatcher, HttpKernelInterface::MAIN_REQUEST);

        self::assertStringContainsString(TaggingCache::TAG, (string) $event->getResponse()->headers->get($tagger->getTagsHeaderName()));
    }

    public function testNoTagOutsideAWebspace(): void
    {
        $tagger = new SymfonyResponseTagger();
        $dispatcher = new EventDispatcher();
        $dispatcher->addSubscriber(new TaggingCacheTagSubscriber($tagger, $this->analyzer(null)));

        $this->dispatch($dispatcher, HttpKernelInterface::MAIN_REQUEST);

        self::assertFalse($tagger->hasTags());
    }

    public function testNoTagForSubRequests(): void
    {
        $tagger = new SymfonyResponseTagger();
        $dispatcher = new EventDispatcher();
        $dispatcher->addSubscriber(new TaggingCacheTagSubscriber($tagger, $this->analyzer(new Webspace())));

        $this->dispatch($dispatcher, HttpKernelInterface::SUB_REQUEST);

        self::assertFalse($tagger->hasTags());
    }

    public function testWithoutHttpCacheNothingHappens(): void
    {
        $dispatcher = new EventDispatcher();
        $dispatcher->addSubscriber(new TaggingCacheTagSubscriber(null, $this->analyzer(new Webspace())));

        $event = $this->dispatch($dispatcher, HttpKernelInterface::MAIN_REQUEST);

        self::assertSame([], array_diff_key($event->getResponse()->headers->all(), (new Response())->headers->all()));
    }

    private function analyzer(?Webspace $webspace): RequestAnalyzerInterface
    {
        $analyzer = $this->createStub(RequestAnalyzerInterface::class);
        $analyzer->method('getWebspace')->willReturn($webspace);

        return $analyzer;
    }

    private function dispatch(EventDispatcher $dispatcher, int $requestType): ResponseEvent
    {
        $event = new ResponseEvent($this->createStub(HttpKernelInterface::class), new Request(), $requestType, new Response());
        $dispatcher->dispatch($event, KernelEvents::RESPONSE);

        return $event;
    }
}
