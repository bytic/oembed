<?php

namespace ByTIC\Oembed\Tests\Cache;

use ByTIC\Oembed\Cache\CacheManager;
use ByTIC\Oembed\Exception\OembedFetchException;
use ByTIC\Oembed\Tests\AbstractTest;
use Embed\Http\NetworkException;
use Nyholm\Psr7\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;
use Symfony\Component\Cache\Psr16Cache;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Class CacheManagerTest
 * @package ByTIC\Oembed\Tests\Cache
 */
class CacheManagerTest extends AbstractTest
{
    #[DataProvider('provideCacheCases')]
    public function testGetSet(string $url, ?array $options): void
    {
        $data = serialize([$url, $options]);
        $manager = new CacheManager(new Psr16Cache(new ArrayAdapter()));
        $callbackCalled = false;

        self::assertSame(
            $data,
            $manager->getOrSet($url, $options, static function () use ($data, &$callbackCalled) {
                $callbackCalled = true;
                return $data;
            })
        );
        self::assertTrue($callbackCalled);
        self::assertSame($data, $manager->get($url, $options));

        $callbackCalled = false;
        self::assertSame(
            $data,
            $manager->getOrSet($url, $options, static function () use (&$callbackCalled) {
                $callbackCalled = true;
                return 'unexpected';
            })
        );
        self::assertFalse($callbackCalled);
    }

    public static function provideCacheCases(): array
    {
        return [
            ['https://vimeo.com/331290131', ['']],
            ['https://vimeo.com/331290131', ['option1']],
            ['https://vimeo.com/331290131', ['option2']],
            ['https://vimeo.com/123565469', ['']],
            ['https://vimeo.com/123565469', null],
            ['https://vimeo.com/221548066', ['']],
        ];
    }

    public function testFailureIsCachedUntilConfiguredRetryInterval(): void
    {
        $clock = new MockClock();
        $store = new Psr16Cache(new ArrayAdapter(clock: $clock));
        $manager = new CacheManager($store);
        $calls = 0;
        $callback = static function () use (&$calls) {
            $calls++;
            if ($calls === 1) {
                throw new NetworkException('Provider unavailable', 0, new Request('GET', 'https://example.com'));
            }
            return ['type' => 'video'];
        };

        try {
            $manager->getOrSet('https://example.com/video', [], $callback, 2);
            self::fail('Expected network error.');
        } catch (NetworkException $exception) {
            self::assertSame('Provider unavailable', $exception->getMessage());
        }

        $clock->sleep(119);
        try {
            $manager->getOrSet('https://example.com/video', [], $callback, 2);
            self::fail('Expected cached error.');
        } catch (OembedFetchException $exception) {
            self::assertStringContainsString('Provider unavailable', $exception->getMessage());
        }
        self::assertSame(1, $calls);

        $clock->sleep(1);
        self::assertSame(['type' => 'video'], $manager->getOrSet('https://example.com/video', [], $callback, 2));
        self::assertSame(2, $calls);
    }

    public function testFilesystemCacheIsSharedAcrossManagers(): void
    {
        $directory = sys_get_temp_dir() . '/oembed-test-' . bin2hex(random_bytes(8));
        $url = 'https://example.com/video';
        try {
            $first = new CacheManager(new Psr16Cache(new FilesystemAdapter('oembed_test', 0, $directory)));
            $second = new CacheManager(new Psr16Cache(new FilesystemAdapter('oembed_test', 0, $directory)));
            self::assertSame(['type' => 'video'], $first->getOrSet($url, [], static fn () => ['type' => 'video']));
            self::assertSame(
                ['type' => 'video'],
                $second->getOrSet($url, [], static fn () => throw new \LogicException('Unexpected fetch'))
            );
            try {
                $first->getOrSet($url, ['different' => true], static fn () => throw new OembedFetchException('Unavailable'));
                self::fail('Expected failure.');
            } catch (OembedFetchException $exception) {
                self::assertSame('Unavailable', $exception->getMessage());
            }
            try {
                $second->getOrSet($url, ['different' => true], static fn () => throw new \LogicException('Unexpected fetch'));
                self::fail('Expected cached failure.');
            } catch (OembedFetchException $exception) {
                self::assertStringContainsString('Retry deferred', $exception->getMessage());
            }
        } finally {
            (new Filesystem())->remove($directory);
        }
    }

    public function testUnexpectedErrorsAreNotCached(): void
    {
        $manager = new CacheManager(new Psr16Cache(new ArrayAdapter()));
        try {
            $manager->getOrSet('https://example.com/video', [], static fn () => throw new \LogicException('Bug'));
            self::fail('Expected error.');
        } catch (\LogicException $exception) {
            self::assertSame('Bug', $exception->getMessage());
        }
        self::assertSame('recovered', $manager->getOrSet('https://example.com/video', [], static fn () => 'recovered'));
    }

    public function testInvalidRetryIntervalIsRejected(): void
    {
        $manager = new CacheManager(new Psr16Cache(new ArrayAdapter()));
        $this->expectException(\InvalidArgumentException::class);
        $manager->getOrSet('https://example.com/video', [], static fn () => 'value', 0);
    }
}