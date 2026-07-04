<?php

declare(strict_types=1);

namespace Maxclicks\Tests\Unit;

use Maxclicks\Exceptions\MaxclicksAuthenticationException;
use Maxclicks\Exceptions\MaxclicksBadRequestException;
use Maxclicks\Exceptions\MaxclicksConflictException;
use Maxclicks\Exceptions\MaxclicksNotFoundException;
use Maxclicks\Exceptions\MaxclicksPermissionException;
use Maxclicks\Exceptions\MaxclicksRateLimitException;
use Maxclicks\Exceptions\MaxclicksServerException;
use Maxclicks\Exceptions\MaxclicksUnprocessableEntityException;
use Maxclicks\Http\ErrorFactory;
use PHPUnit\Framework\TestCase;

final class ErrorFactoryTest extends TestCase
{
    public function testMapsStatusesToTypedExceptions(): void
    {
        self::assertInstanceOf(MaxclicksBadRequestException::class, $this->build(400));
        self::assertInstanceOf(MaxclicksAuthenticationException::class, $this->build(401));
        self::assertInstanceOf(MaxclicksPermissionException::class, $this->build(403));
        self::assertInstanceOf(MaxclicksNotFoundException::class, $this->build(404));
        self::assertInstanceOf(MaxclicksConflictException::class, $this->build(409));
        self::assertInstanceOf(MaxclicksUnprocessableEntityException::class, $this->build(422));
        self::assertInstanceOf(MaxclicksRateLimitException::class, $this->build(429));
        self::assertInstanceOf(MaxclicksServerException::class, $this->build(500));
        self::assertInstanceOf(MaxclicksServerException::class, $this->build(503));
    }

    public function testExtractsShapedErrorBody(): void
    {
        $error = ErrorFactory::fromResponse(
            400,
            ['error' => ['type' => 'invalid_request_error', 'code' => 'schema_not_found', 'message' => 'No such schema.']],
            [],
            0.0,
        );

        self::assertSame('No such schema.', $error->getMessage());
        self::assertSame('schema_not_found', $error->code);
        self::assertSame('invalid_request_error', $error->type);
        self::assertSame(400, $error->status);
    }

    public function testWrapsPlainTextError(): void
    {
        $error = ErrorFactory::fromResponse(400, 'workflow is paused', [], 0.0);

        self::assertSame('workflow is paused', $error->getMessage());
        self::assertNull($error->code);
        self::assertSame('invalid_request_error', $error->type);
    }

    public function testRateLimitCarriesRetryAfter(): void
    {
        $error = ErrorFactory::fromResponse(429, null, ['retry-after' => '7'], 0.0);

        self::assertInstanceOf(MaxclicksRateLimitException::class, $error);
        self::assertSame(7.0, $error->retryAfterSeconds);
    }

    public function testFallsBackToDefaultMessage(): void
    {
        self::assertSame('Not found.', $this->build(404)->getMessage());
    }

    private function build(int $status): \Maxclicks\Exceptions\MaxclicksApiException
    {
        return ErrorFactory::fromResponse($status, null, [], 0.0);
    }
}
