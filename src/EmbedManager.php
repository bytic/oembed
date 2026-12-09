<?php

namespace ByTIC\Oembed;

use ByTIC\Oembed\Http\Crawler;
use Embed\Embed as EmbedLibrary;
use Embed\Http\CurlClient;
use Embed\OEmbed;
use Psr\Http\Client\ClientInterface;

/**
 * Class EmbedManager
 * @package ByTIC\Oembed
 */
class EmbedManager
{
    /**
     * @param array<string, mixed> $config
     */
    public static function create(
        string $url,
        array $config = [],
        ?ClientInterface $client = null,
        array $httpOptions = []
    ): OEmbed {
        return static::createEmbedLibrary($url, $config, $client, $httpOptions);
    }

    /**
     * @param array<string, mixed> $config
     */
    public static function createEmbedLibrary(
        string $url,
        array $config = [],
        ?ClientInterface $client = null,
        array $httpOptions = []
    ): OEmbed {
        if ($client === null) {
            $client = new CurlClient();
            $client->setSettings($httpOptions);
        }
        $crawler = new Crawler($client);
        $embed = new EmbedLibrary($crawler);
        $embed->setSettings($config);
        $result = $embed->get($url);
        return $result->getOEmbed();
    }
}
