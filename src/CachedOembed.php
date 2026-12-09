<?php

namespace ByTIC\Oembed;

use ByTIC\Oembed\Http\Crawler;
use Embed\Extractor;
use Embed\OEmbed;
use Nyholm\Psr7\Request;
use Nyholm\Psr7\Response;
use Nyholm\Psr7\Uri;
use Psr\Http\Message\UriInterface;

class CachedOembed extends OEmbed
{
    private ?UriInterface $cachedEndpoint;

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $options
     */
    public function __construct(private array $data, string $url, ?string $endpoint, array $options = [])
    {
        $uri = new Uri($url);
        $crawler = new Crawler();
        $extractor = new Extractor($uri, new Request('GET', $uri), new Response(), $crawler);
        $extractor->setSettings($options);
        parent::__construct($extractor);
        $this->cachedEndpoint = $endpoint === null ? null : new Uri($endpoint);
    }

    public function all(): array
    {
        return $this->data;
    }

    public function getEndpoint(): ?UriInterface
    {
        return $this->cachedEndpoint;
    }
}
