# bytic/oembed

PHP oEmbed consumer with cached results. Requires PHP 8.4.1 or later.

```php
use ByTIC\Oembed\Oembed;

Oembed::configure([
    'retry_minutes' => 10,
    'timeout_seconds' => 5,
    'connect_timeout_seconds' => 3,
    // 'cache' => $psr16Cache,
]);

$embed = Oembed::get('https://www.youtube.com/watch?v=example');
echo $embed->get('html');
```

Configure once during application startup. `retry_minutes` defaults to 5; after
a network error, HTTP error, or missing/invalid oEmbed response, the same URL
and options are not fetched again until that interval expires. The first
failure is thrown to the caller; subsequent attempts throw
`ByTIC\Oembed\Exception\OembedFetchException` with the cached failure message.
Catch and log these errors in the application as appropriate.

Successful oEmbed data is cached for 30 days. An application's existing
`cache.store` service is used if available; otherwise a filesystem cache
under the system temporary directory is used. Pass a PSR-16 `cache` to
`configure()` to share a persistent store across application workers or hosts.
An in-memory store only suppresses retries within that process. The cache
directory must be writable and its lifetime depends on the system's temporary
file cleanup policy.

The default HTTP transfer timeout is 5 seconds and connection timeout is
3 seconds, applied per HTTP request; DNS resolution by the upstream library
can take additional time. All three numeric settings must be positive integers.
Concurrent cache misses are not serialized, so simultaneous requests may
still fetch the same URL before a result or failure is cached.
