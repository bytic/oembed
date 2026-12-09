<?php

namespace ByTIC\Oembed\Tests;

use ByTIC\Oembed\EmbedManager;
use ByTIC\Oembed\Oembed;
use Embed\OEmbed as EmbedAdapter;
use Mockery as m;

/**
 * Class OembedTest
 * @package ByTIC\Oembed\Tests
 */
class OembedTest extends AbstractTest
{
    public function testFetchReturnsOEmbedAdapter(): void
    {
        $url = 'https://example.test/oembed-cache-test';
        $adapter = m::mock(EmbedAdapter::class);
        $adapter->shouldReceive('get')->with('type')->andReturn('video');
        $embedLibrary = m::mock(EmbedManager::class)->makePartial();
        $embedLibrary->shouldReceive('create')->once()->andReturn($adapter);

        Oembed::setEmbedLibrary($embedLibrary);

        $abstract = Oembed::get($url);
        self::assertInstanceOf(EmbedAdapter::class, $abstract);
        self::assertSame('video', $abstract->get('type'));
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        Oembed::setEmbedLibrary(null);
    }
}
