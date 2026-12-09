<?php

namespace ByTIC\Oembed\Tests\Http;

use ByTIC\Oembed\Http\Crawler;
use Nyholm\Psr7\Uri;
use PHPUnit\Framework\TestCase;

class CrawlerTest extends TestCase
{
    public function testUpgradesYoutubeHttpUrls(): void
    {
        $crawler = new class extends Crawler {
            public function normalize($uri)
            {
                return $this->checkForYoutube($uri);
            }
        };

        self::assertSame(
            'https://www.youtube.com/watch?v=example',
            $crawler->normalize('http://www.youtube.com/watch?v=example')
        );
        self::assertSame(
            'https://www.youtube.com/watch?v=example',
            (string) $crawler->normalize(new Uri('http://www.youtube.com/watch?v=example'))
        );
    }

    public function testDoesNotUpgradeLookalikeHosts(): void
    {
        $crawler = new class extends Crawler {
            public function normalize($uri)
            {
                return $this->checkForYoutube($uri);
            }
        };
        $url = 'http://www.youtube.com.example.org/video';

        self::assertSame($url, $crawler->normalize($url));
    }
}
