<?php
declare(strict_types=1);

namespace ByTIC\Oembed\Cache;

use Nip\Cache\Cacheable\HasCacheStore;
use Psr\Container\NotFoundExceptionInterface;

/**
 * Class CacheManager
 * @package ByTIC\Oembed\Cache
 */
class CacheManager
{
    use HasCacheStore;

    protected function generateCacheStore(): \Nip\Cache\Stores\Repository
    {
        try {
            return $this->generateCacheStoreFromContainer();
        } catch (NotFoundExceptionInterface) {
            return $this->generateCacheStoreInMemory();
        }
    }

    public function getOrSet(string $url, ?array $options, callable $callback): mixed
    {
        $name = $this->name($url, $options);
        if ($this->cacheStore()->has($name)) {
            return $this->cacheStore()->get($name);
        }
        $data = $callback();
        $this->cacheStore()->set($name, $data, 30 * 24 * 60 * 60);
        return $data;
    }

    /**
     * @param string $url
     * @param array|null $options
     * @return mixed
     */
    public function get(string $url, ?array $options = null): mixed
    {
        $name = $this->name($url, $options);
        return $this->cacheStore()->get($name);
    }

    /**
     * @param $url
     * @param array|null $options
     * @return string|string[]|null
     */
    protected function name(string $url, ?array $options = null): string
    {
        $filename = 'oembed.';
        $filename .= preg_replace('/[^a-zA-Z0-9]/', '', $url);
        $filename .= '--' . sha1(serialize([$url, $options]));
        $filename .= '.serialized';
        return $filename;
    }

    /**
     * @param string $path
     */
    public static function setPath(string $path)
    {
//        self::$path = $path;
    }
}
