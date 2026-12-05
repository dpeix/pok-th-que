<?php

namespace App\Tests\Support;

use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * MockHttpClient that answers by URL path and records the requested paths.
 * A path without a route answers 404, like the real APIs do for unknown resources.
 */
final class RoutedMockClient
{
    /** @var list<string> */
    public array $requestedPaths = [];

    /** @var array<string, MockResponse> */
    private array $routes = [];

    public function __construct(private readonly string $baseUri)
    {
    }

    public function json(string $path, mixed $body): self
    {
        $this->routes[$path] = new JsonMockResponse($body);

        return $this;
    }

    public function status(string $path, int $statusCode): self
    {
        $this->routes[$path] = new MockResponse('', ['http_code' => $statusCode]);

        return $this;
    }

    public function client(): MockHttpClient
    {
        return new MockHttpClient(function (string $method, string $url): MockResponse {
            $path = substr($url, \strlen($this->baseUri));
            $this->requestedPaths[] = $path;

            // A MockResponse can only be consumed once: hand out a copy.
            return clone ($this->routes[$path] ?? new MockResponse('', ['http_code' => 404]));
        }, $this->baseUri);
    }
}
