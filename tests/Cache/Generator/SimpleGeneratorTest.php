<?php

namespace Http\Client\Common\Plugin\Tests\Cache\Generator;

use Http\Client\Common\Plugin\Cache\Generator\CacheKeyGenerator;
use Http\Client\Common\Plugin\Cache\Generator\SimpleGenerator;
use Nyholm\Psr7\Request;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UriInterface;

class SimpleGeneratorTest extends TestCase
{
    public function testInterface(): void
    {
        $generator = new SimpleGenerator();
        $this->assertInstanceOf(CacheKeyGenerator::class, $generator);
    }

    public function testGenerateCacheFromRequest(): void
    {
        $uri = $this->createMock(UriInterface::class);
        $uri->expects($this->once())->method('__toString')->willReturn('http://example.com/foo');

        $body = $this->createMock(StreamInterface::class);
        $body->expects($this->once())->method('__toString')->willReturn('bar');

        $request = $this->createMock(RequestInterface::class);
        $request->expects($this->once())->method('getMethod')->willReturn('GET');
        $request->expects($this->once())->method('getUri')->willReturn($uri);
        $request->expects($this->once())->method('getBody')->willReturn($body);
        $request->method('getHeaderLine')->willReturn('');

        $generator = new SimpleGenerator();

        $this->assertSame('GET http://example.com/foo bar', $generator->generate($request));
    }

    public function testGenerateCacheFromRequestWithNoBody(): void
    {
        $uri = $this->createMock(UriInterface::class);
        $uri->expects($this->once())->method('__toString')->willReturn('http://example.com/foo');

        $body = $this->createMock(StreamInterface::class);
        $body->expects($this->once())->method('__toString')->willReturn('');

        $request = $this->createMock(RequestInterface::class);
        $request->expects($this->once())->method('getMethod')->willReturn('GET');
        $request->expects($this->once())->method('getUri')->willReturn($uri);
        $request->expects($this->once())->method('getBody')->willReturn($body);
        $request->method('getHeaderLine')->willReturn('');

        $generator = new SimpleGenerator();

        $this->assertSame('GET http://example.com/foo', $generator->generate($request));
    }

    public function testGenerateCacheWithCredentials(): void
    {
        $request = new Request('GET', 'http://example.com/foo', [
            'authorization' => 'Bearer token',
            'Cookie' => 'session=1',
            'Accept' => 'text/html',
        ], 'bar');

        $this->assertSame(
            "Authorization: Bearer token\nCookie: session=1\nGET http://example.com/foo bar",
            (new SimpleGenerator())->generate($request)
        );
    }

    /**
     * @dataProvider provideDifferentCredentials
     */
    public function testDifferentCredentialsHaveDifferentKeys(RequestInterface $first, RequestInterface $second): void
    {
        $generator = new SimpleGenerator();

        $this->assertNotSame($generator->generate($first), $generator->generate($second));
    }

    public function provideDifferentCredentials(): iterable
    {
        $uri = 'http://example.com/foo';

        yield 'authorization' => [
            new Request('GET', $uri, ['Authorization' => 'Bearer alice']),
            new Request('GET', $uri, ['Authorization' => 'Bearer bob']),
        ];
        yield 'cookie' => [
            new Request('GET', $uri, ['Cookie' => 'session=alice']),
            new Request('GET', $uri, ['Cookie' => 'session=bob']),
        ];
        yield 'with and without authorization' => [
            new Request('GET', $uri, ['Authorization' => 'Bearer alice']),
            new Request('GET', $uri),
        ];
        yield 'body that looks like the credentials' => [
            new Request('GET', $uri, ['Authorization' => 'Bearer alice']),
            new Request('GET', $uri, [], 'Authorization: Bearer alice'),
        ];
    }
}
