<?php

namespace ByTIC\Oembed;

use ByTIC\Oembed\Http\Crawler;
use Embed\Embed as EmbedLibrary;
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
    public static function create(string $url, array $config = [], ?ClientInterface $client = null): OEmbed
    {
        return static::createEmbedLibrary($url, $config, $client);
    }

    /**
     * @param array<string, mixed> $config
     */
    public static function createEmbedLibrary(
        string $url,
        array $config = [],
        ?ClientInterface $client = null
    ): OEmbed {
        $crawler = new Crawler($client);
        $embed = new EmbedLibrary($crawler);
        $result = $embed->get($url);
        $result->setSettings($config);
        return $result->getOEmbed();
    }
}
