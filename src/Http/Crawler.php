<?php

namespace ByTIC\Oembed\Http;

use ByTIC\Oembed\Exception\OembedFetchException;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\UriInterface;

/**
 * Class Crawler
 * @package ByTIC\Oembed\Http
 */
class Crawler extends \Embed\Http\Crawler
{
    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $response = parent::sendRequest($request);
        if ($response->getStatusCode() >= 400) {
            throw new OembedFetchException('oEmbed HTTP request failed with status ' . $response->getStatusCode() . '.');
        }
        return $response;
    }

    /**
     * @inheritDoc
     */
    public function createRequest(string $method, $uri): RequestInterface
    {
        $uri = $this->checkForYoutube($uri);
        return parent::createRequest($method, $uri);
    }

    /**
     * @param $uri
     * @return mixed|UriInterface|string|string[]
     */
    protected function checkForYoutube($uri)
    {
        if (is_string($uri)) {
            $parts = parse_url($uri);
            if (
                is_array($parts)
                && strtolower($parts['scheme'] ?? '') === 'http'
                && strtolower($parts['host'] ?? '') === 'www.youtube.com'
            ) {
                return substr_replace($uri, 'https', 0, 4);
            }
        }
        if ($uri instanceof UriInterface) {
            if (
                strtolower($uri->getScheme()) === 'http'
                && strcasecmp($uri->getHost(), 'www.youtube.com') === 0
            ) {
                return $uri->withScheme('https');
            }
        }
        return $uri;
    }
}
