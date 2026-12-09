<?php

namespace ByTIC\Oembed\Tests;

use ByTIC\Oembed\EmbedManager;
use ByTIC\Oembed\Exception\OembedFetchException;
use ByTIC\Oembed\Oembed;
use Embed\Http\NetworkException;
use Embed\OEmbed as EmbedAdapter;
use Mockery as m;
use Nyholm\Psr7\Request;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;

/**
 * Class OembedTest
 * @package ByTIC\Oembed\Tests
 */
class OembedTest extends AbstractTest
{
    public function testFetchReturnsOEmbedAdapter(): void
    {
        Oembed::configure(['cache' => new Psr16Cache(new ArrayAdapter())]);
        $url = 'https://example.test/oembed-cache-test';
        $adapter = m::mock(EmbedAdapter::class);
        $adapter->shouldReceive('all')->once()->andReturn(['type' => 'video']);
        $adapter->shouldReceive('getEndpoint')->once()->andReturnNull();
        $embedLibrary = m::mock(EmbedManager::class)->makePartial();
        $embedLibrary->shouldReceive('create')->once()->with(
            $url,
            ['oembed:query_parameters' => ['maxwidth' => 320]],
            null,
            ['timeout' => 5, 'connect_timeout' => 3]
        )->andReturn($adapter);

        Oembed::setEmbedLibrary($embedLibrary);

        $options = ['oembed:query_parameters' => ['maxwidth' => 320]];
        $abstract = Oembed::get($url, $options);
        self::assertInstanceOf(EmbedAdapter::class, $abstract);
        self::assertSame('video', $abstract->get('type'));
        self::assertSame(['url' => $url, 'format' => 'json', 'maxwidth' => 320], $abstract->getOembedQueryParameters($url));
        self::assertSame('video', Oembed::get($url, $options)->get('type'));
    }

    public function testLazyNetworkFailureIsDeferredForConfiguredMinutes(): void
    {
        $clock = new \Symfony\Component\Clock\MockClock();
        Oembed::configure([
            'cache' => new Psr16Cache(new ArrayAdapter(clock: $clock)),
            'retry_minutes' => 2,
            'timeout_seconds' => 4,
            'connect_timeout_seconds' => 2,
        ]);
        $url = 'https://example.test/failed-video';
        $adapter = m::mock(EmbedAdapter::class);
        $adapter->shouldReceive('all')->once()->andThrow(new NetworkException('Provider unavailable', 0, new Request('GET', $url)));
        $embedLibrary = m::mock(EmbedManager::class)->makePartial();
        $embedLibrary->shouldReceive('create')->once()->with(
            $url,
            [],
            null,
            ['timeout' => 4, 'connect_timeout' => 2]
        )->andReturn($adapter);
        Oembed::setEmbedLibrary($embedLibrary);

        try {
            Oembed::get($url);
            self::fail('Expected network error.');
        } catch (NetworkException $exception) {
            self::assertSame('Provider unavailable', $exception->getMessage());
        }
        $clock->sleep(119);
        $this->expectException(OembedFetchException::class);
        $this->expectExceptionMessage('Retry deferred after oEmbed failure');
        Oembed::get($url);
    }

    public function testEmptyResponseIsNotCachedAsSuccess(): void
    {
        Oembed::configure(['cache' => new Psr16Cache(new ArrayAdapter())]);
        $adapter = m::mock(EmbedAdapter::class);
        $adapter->shouldReceive('all')->once()->andReturn([]);
        $embedLibrary = m::mock(EmbedManager::class)->makePartial();
        $embedLibrary->shouldReceive('create')->once()->andReturn($adapter);
        Oembed::setEmbedLibrary($embedLibrary);

        foreach (range(1, 2) as $_) {
            try {
                Oembed::get('https://example.test/no-oembed');
                self::fail('Expected an oEmbed fetch error.');
            } catch (OembedFetchException $exception) {
                self::assertStringContainsString('did not return valid oEmbed data', $exception->getMessage());
            }
        }
    }

    protected function tearDown(): void
    {
        Oembed::setEmbedLibrary(null);
        Oembed::configure([
            'retry_minutes' => 5,
            'timeout_seconds' => 5,
            'connect_timeout_seconds' => 3,
            'cache' => new Psr16Cache(new ArrayAdapter()),
        ]);
        parent::tearDown();
    }
}
