<?php

namespace Http\Client\Common\Plugin\Cache\Generator;

use Psr\Http\Message\RequestInterface;

/**
 * Generate a cache key by using HTTP headers.
 *
 * Include all headers that contain credentials, such as Authorization and
 * Cookie. And make sure to place plugins that add authentication headers
 * before the cache plugin in the plugin chain.
 *
 * @author Tobias Nyholm <tobias.nyholm@gmail.com>
 */
class HeaderCacheKeyGenerator implements CacheKeyGenerator
{
    /**
     * The header names we should take into account when creating the cache key.
     *
     * @var string[]
     */
    private $headerNames;

    /**
     * @param string[] $headerNames
     */
    public function __construct(array $headerNames)
    {
        $this->headerNames = $headerNames;
    }

    public function generate(RequestInterface $request)
    {
        $concatenatedHeaders = [];
        foreach ($this->headerNames as $headerName) {
            $concatenatedHeaders[] = sprintf(' %s:"%s"', $headerName, $request->getHeaderLine($headerName));
        }

        return $request->getMethod().' '.$request->getUri().implode('', $concatenatedHeaders).' '.$request->getBody();
    }
}
