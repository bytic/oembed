<?php

namespace ByTIC\Oembed;

use ByTIC\Oembed\Cache\CacheManager;
use ByTIC\Oembed\Exception\OembedFetchException;
use InvalidArgumentException;
use Nip\Utility\Traits\SingletonTrait;
use Psr\SimpleCache\CacheInterface;

/**
 * Class Oembed
 * @package ByTIC\Oembed
 */
class Oembed
{
    use SingletonTrait;

    protected $cacheManager;
    protected $embedLibrary;
    private int $retryMinutes = 5;
    private int $timeoutSeconds = 5;
    private int $connectTimeoutSeconds = 3;

    /**
     * @param $cacheManager
     */
    public function __construct($cacheManager = null)
    {
        $this->cacheManager = $cacheManager ?? new CacheManager();
    }


    /**
     * @param $url
     * @param array|null $options
     * @return \Embed\OEmbed
     */
    public static function get($url, array $options = [])
    {
        return self::instance()->doGet($url, $options);
    }

    protected function doGet($url, array $options = [])
    {
        $data = $this->cacheManager->getOrSet($url, $options, function () use ($options, $url) {
            return $this->fetch($url, $options);
        }, $this->retryMinutes);

        return new CachedOembed($data['data'], $url, $data['endpoint'], $options);
    }

    /**
     * @param $url
     * @param array|null $options
     * @return array{data: array<string, mixed>, endpoint: ?string}
     */
    protected function fetch($url, array $options = [])
    {
        $embed = $this->embedLibrary()::create($url, $options, null, [
            'timeout' => $this->timeoutSeconds,
            'connect_timeout' => $this->connectTimeoutSeconds,
        ]);
        $data = $embed->all();
        if (!isset($data['type']) || !is_string($data['type']) || $data['type'] === '') {
            throw new OembedFetchException('The provider did not return valid oEmbed data.');
        }

        $endpoint = $embed->getEndpoint();
        return ['data' => $data, 'endpoint' => $endpoint === null ? null : (string) $endpoint];
    }

    /**
     * @param array{retry_minutes?: int, timeout_seconds?: int, connect_timeout_seconds?: int, cache?: CacheInterface} $config
     */
    public static function configure(array $config): void
    {
        $instance = self::instance();
        $settings = [
            'retry_minutes' => 'retryMinutes',
            'timeout_seconds' => 'timeoutSeconds',
            'connect_timeout_seconds' => 'connectTimeoutSeconds',
        ];
        foreach ($settings as $key => $property) {
            if (array_key_exists($key, $config)) {
                if (!is_int($config[$key]) || $config[$key] < 1 || $config[$key] > intdiv(PHP_INT_MAX, 60)) {
                    throw new InvalidArgumentException($key . ' must be a positive integer.');
                }
            }
        }
        if (array_key_exists('cache', $config)) {
            if (!$config['cache'] instanceof CacheInterface) {
                throw new InvalidArgumentException('cache must implement PSR-16 CacheInterface.');
            }
        }
        foreach ($settings as $key => $property) {
            if (array_key_exists($key, $config)) {
                $instance->$property = $config[$key];
            }
        }
        if (array_key_exists('cache', $config)) {
            $instance->cacheManager = new CacheManager($config['cache']);
        }
    }

    /**
     * @return EmbedManager
     */
    protected function embedLibrary()
    {
        if ($this->embedLibrary === null) {
            $this->embedLibrary = new EmbedManager();
        }
        return $this->embedLibrary;
    }

    /**
     * @param EmbedManager $embedLibrary
     */
    public static function setEmbedLibrary($embedLibrary)
    {
        self::instance()->embedLibrary = $embedLibrary;
    }
}
