<?php

declare(strict_types=1);

namespace Maxclicks\Tests\Support;

use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;
use Throwable;

/**
 * A scripted PSR-18 client for tests: it returns queued responses (or throws
 * queued exceptions) in order and records every request it received.
 */
final class MockClient implements ClientInterface
{
    /** @var list<ResponseInterface|Throwable> */
    private array $queue = [];

    /** @var list<RequestInterface> */
    public array $requests = [];

    private readonly Psr17Factory $factory;

    public function __construct()
    {
        $this->factory = new Psr17Factory();
    }

    /**
     * @param array<string, string> $headers
     */
    public function queueResponse(int $status, string $body = '', array $headers = ['Content-Type' => 'application/json']): self
    {
        $response = $this->factory->createResponse($status);
        foreach ($headers as $name => $value) {
            $response = $response->withHeader($name, $value);
        }
        $response = $response->withBody($this->factory->createStream($body));
        $this->queue[] = $response;

        return $this;
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, string> $headers
     */
    public function queueJson(int $status, array $data, array $headers = []): self
    {
        return $this->queueResponse(
            $status,
            (string) json_encode($data),
            array_merge(['Content-Type' => 'application/json'], $headers),
        );
    }

    public function queueThrow(Throwable $error): self
    {
        $this->queue[] = $error;

        return $this;
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->requests[] = $request;

        if ($this->queue === []) {
            throw new RuntimeException('MockClient queue is empty; unexpected request to ' . $request->getUri());
        }

        $next = array_shift($this->queue);
        if ($next instanceof Throwable) {
            throw $next;
        }

        return $next;
    }

    public function lastRequest(): RequestInterface
    {
        if ($this->requests === []) {
            throw new RuntimeException('No requests were made.');
        }

        return $this->requests[array_key_last($this->requests)];
    }
}
