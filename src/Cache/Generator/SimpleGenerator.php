<?php

namespace Http\Client\Common\Plugin\Cache\Generator;

use Psr\Http\Message\RequestInterface;

/**
 * Generate a cache key from the request method, URI, body and credentials.
 *
 * Credentials are taken from the Authorization and Cookie headers. If your
 * requests contain credentials in other headers, use the
 * HeaderCacheKeyGenerator with your custom list of headers to respect.
 *
 * @author Tobias Nyholm <tobias.nyholm@gmail.com>
 */
class SimpleGenerator implements CacheKeyGenerator
{
    private const CREDENTIAL_HEADERS = ['Authorization', 'Cookie'];

    public function generate(RequestInterface $request)
    {
        $credentials = '';
        foreach (self::CREDENTIAL_HEADERS as $headerName) {
            $value = $request->getHeaderLine($headerName);
            if ('' !== $value) {
                $credentials .= $headerName.': '.$value."\n";
            }
        }

        $body = (string) $request->getBody();
        if (!empty($body)) {
            $body = ' '.$body;
        }

        return $credentials.$request->getMethod().' '.$request->getUri().$body;
    }
}
