<?php

namespace ByTIC\Oembed\Tests\Utilities;

use ByTIC\Oembed\Tests\AbstractTest;
use ByTIC\Oembed\EmbedManager;
use ByTIC\Oembed\Oembed;
use ByTIC\Oembed\Utilities\VideoPlayers;
use Embed\OEmbed as EmbedAdapter;
use Mockery as m;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;

/**
 * Class VideoPlayersTest
 * @package ByTIC\Oembed\Tests\Utilities
 */
class VideoPlayersTest extends AbstractTest
{
    protected function setUp(): void
    {
        parent::setUp();
        Oembed::configure(['cache' => new Psr16Cache(new ArrayAdapter())]);

        $video = m::mock(EmbedAdapter::class);
        $video->shouldReceive('all')->andReturn([
            'type' => 'video',
            'html' => '<iframe src="https://www.youtube.com/embed/Yq7Eh6JTKIg"></iframe>',
        ]);
        $video->shouldReceive('getEndpoint')->andReturnNull();
        $nonVideo = m::mock(EmbedAdapter::class);
        $nonVideo->shouldReceive('all')->andReturn(['type' => 'link']);
        $nonVideo->shouldReceive('getEndpoint')->andReturnNull();

        $embedLibrary = m::mock(EmbedManager::class)->makePartial();
        $embedLibrary->shouldReceive('create')->andReturnUsing(
            static fn (string $url) => str_contains($url, '789789789789') ? $nonVideo : $video
        );
        Oembed::setEmbedLibrary($embedLibrary);
    }

    protected function tearDown(): void
    {
        Oembed::setEmbedLibrary(null);
        parent::tearDown();
    }

    public function testEmbed(): void
    {
        $embed = VideoPlayers::embed('https://www.youtube.com/watch?v=Yq7Eh6JTKIg');

        static::assertIsString($embed);
        static::assertStringStartsWith('<iframe', $embed);
        static::assertStringEndsWith('</iframe>', $embed);
        static::assertStringContainsString('Yq7Eh6JTKIg', $embed);
    }

    public function testEmbedWithConfig(): void
    {
        $embed = VideoPlayers::embed(
            'https://www.youtube.com/watch?v=Yq7Eh6JTKIg',
            ['width' => '100%','test' => 'value']
        );

        static::assertStringContainsString('width="100%"', $embed);
        static::assertStringContainsString('test="value"', $embed);
    }

    public function testEmbedWithBackupURL(): void
    {
        $embed = VideoPlayers::embed(
            'https://www.youtube.com/watch?v=789789789789',
            ['fallback' => 'https://www.youtube.com/watch?v=Yq7Eh6JTKIg']
        );

        static::assertStringContainsString('Yq7Eh6JTKIg', $embed);
    }
}
