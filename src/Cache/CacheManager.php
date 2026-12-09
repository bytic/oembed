<?php
declare(strict_types=1);

namespace ByTIC\Oembed\Cache;

use ByTIC\Oembed\Exception\OembedFetchException;
use InvalidArgumentException;
use Nip\Cache\Cacheable\HasCacheStore;
use Nip\Cache\Stores\Repository;
use Psr\Container\NotFoundExceptionInterface;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\SimpleCache\CacheInterface;
use RuntimeException;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;

/**
 * Class CacheManager
 * @package ByTIC\Oembed\Cache
 */
class CacheManager
{
    use HasCacheStore;

    public function __construct(?CacheInterface $store = null)
    {
        $this->cacheStore = $store;
    }

    protected function generateCacheStore(): CacheInterface
    {
        try {
            return $this->generateCacheStoreFromContainer();
        } catch (NotFoundExceptionInterface) {
            return new Repository(new FilesystemAdapter('bytic_oembed'));
        }
    }

    public function getOrSet(string $url, ?array $options, callable $callback, int $retryMinutes = 5): mixed
    {
        if ($retryMinutes < 1 || $retryMinutes > intdiv(PHP_INT_MAX, 60)) {
            throw new InvalidArgumentException('retryMinutes must be a positive integer in range.');
        }
        $name = $this->name($url, $options);
        $missing = new \stdClass();
        $data = $this->cacheStore()->get($name, $missing);
        if ($data !== $missing) {
            return $data;
        }
        $failureName = $name . '.failure';
        $failure = $this->cacheStore()->get($failureName, $missing);
        if ($failure !== $missing) {
            throw new OembedFetchException('Retry deferred after oEmbed failure: ' . $failure);
        }

        try {
            $data = $callback();
        } catch (ClientExceptionInterface|OembedFetchException $exception) {
            if (!$this->cacheStore()->set($failureName, $exception->getMessage(), $retryMinutes * 60)) {
                throw new RuntimeException('Unable to cache the oEmbed failure.', 0, $exception);
            }
            throw $exception;
        }
        if (!$this->cacheStore()->set($name, $data, 30 * 24 * 60 * 60)) {
            throw new RuntimeException('Unable to cache the oEmbed response.');
        }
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
        return 'oembed.v2.' . sha1(serialize([$url, $options]));
    }

    /**
     * @param string $path
     */
    public static function setPath(string $path)
    {
//        self::$path = $path;
    }
}
