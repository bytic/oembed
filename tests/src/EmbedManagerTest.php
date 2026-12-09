<?php

namespace ByTIC\Oembed\Tests;

use ByTIC\Oembed\EmbedManager;
use ByTIC\Oembed\Exception\OembedFetchException;
use Embed\OEmbed as EmbedAdapter;
use Nyholm\Psr7\Response;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Class EmbedManagerTest
 * @package ByTIC\Oembed\Tests
 */
class EmbedManagerTest extends AbstractTest
{
    public function testCreateUsesTheInjectedHttpClient(): void
    {
        $client = new class implements ClientInterface {
            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                if ($request->getUri()->getPath() === '/video') {
                    return new Response(
                        200,
                        ['Content-Type' => 'text/html'],
                        '<html><head><link rel="alternate" type="application/json+oembed" href="https://93.184.216.34/oembed"></head></html>'
                    );
                }

                if ($request->getUri()->getPath() === '/oembed') {
                    return new Response(
                        200,
                        ['Content-Type' => 'application/json'],
                        json_encode([
                            'version' => '1.0',
                            'type' => 'video',
                            'html' => '<iframe src="https://93.184.216.34/embed"></iframe>',
                        ], JSON_THROW_ON_ERROR)
                    );
                }

                return new Response(404);
            }
        };

        $info = EmbedManager::create('https://93.184.216.34/video', [], $client);
        self::assertInstanceOf(EmbedAdapter::class, $info);
        self::assertSame('video', $info->get('type'));
    }

    public function testEndpointHttpFailureIsReported(): void
    {
        $client = new class implements ClientInterface {
            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                if ($request->getUri()->getPath() === '/video') {
                    return new Response(
                        200,
                        ['Content-Type' => 'text/html'],
                        '<html><head><link rel="alternate" type="application/json+oembed" href="https://93.184.216.34/oembed"></head></html>'
                    );
                }

                return new Response(503, ['Content-Type' => 'application/json'], '{"type":"video"}');
            }
        };

        $this->expectException(OembedFetchException::class);
        $this->expectExceptionMessage('status 503');
        EmbedManager::create('https://93.184.216.34/video', [], $client)->all();
    }
}