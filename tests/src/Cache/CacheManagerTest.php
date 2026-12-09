<?php

namespace ByTIC\Oembed\Tests\Cache;

use ByTIC\Oembed\Cache\CacheManager;
use ByTIC\Oembed\Tests\AbstractTest;
use PHPUnit\Framework\Attributes\DataProvider;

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
        $manager = new CacheManager();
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

}