<?php

declare(strict_types=1);

namespace Maxclicks\Tests\Unit;

use Maxclicks\Exceptions\MaxclicksConnectionException;
use Maxclicks\Exceptions\MaxclicksServerException;
use Maxclicks\Exceptions\MaxclicksTimeoutException;
use Maxclicks\Tests\Support\ClientFactory;
use Maxclicks\Tests\Support\MockClient;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * A retry must never duplicate a customer-visible side effect: reads replay freely,
 * writes only when they carry an `Idempotency-Key` the server can deduplicate.
 */
final class RetrySafetyTest extends TestCase
{
    public function testRetriesGetOnTransportError(): void
    {
        $mock = new MockClient();
        $mock->queueThrow(new RuntimeException('Connection reset by peer'));
        $mock->queueJson(200, ['data' => ['id' => 'r1', 'schemaId' => 'sc', 'schemaSlug' => 'students']]);

        $record = ClientFactory::make($mock)->records->get('students', 'r1');

        self::assertSame('r1', $record->id());
        self::assertCount(2, $mock->requests);
    }

    public function testDoesNotRetryKeylessWriteOnTimeout(): void
    {
        $mock = new MockClient();
        $mock->queueThrow(new RuntimeException('cURL error 28: Operation timed out after 60000 milliseconds'));
        $mock->queueJson(201, ['data' => ['id' => 'r1', 'schemaId' => 'sc', 'schemaSlug' => 'students']]);

        try {
            ClientFactory::make($mock)->records->create('students', ['email' => 'a@b.com']);
            self::fail('Expected a timeout error.');
        } catch (MaxclicksTimeoutException $error) {
            self::assertSame('timeout', $error->code);
            self::assertCount(1, $mock->requests);
        }
    }

    public function testDoesNotRetryKeylessTemplateSendOnTransportError(): void
    {
        $mock = new MockClient();
        $mock->queueThrow(new RuntimeException('Connection reset by peer'));
        $mock->queueResponse(200, '');

        try {
            ClientFactory::make($mock)->templates->send('tpl1', ['contact' => ['email' => 'a@b.com']]);
            self::fail('Expected a connection error.');
        } catch (MaxclicksConnectionException $error) {
            self::assertSame('connection_error', $error->code);
            self::assertCount(1, $mock->requests);
        }
    }

    public function testDoesNotRetryKeylessWriteOnServerError(): void
    {
        $mock = new MockClient();
        $mock->queueJson(503, ['error' => ['type' => 'api_error', 'code' => null, 'message' => 'down']]);
        $mock->queueJson(201, ['data' => ['id' => 'r1', 'schemaId' => 'sc', 'schemaSlug' => 'students']]);

        try {
            ClientFactory::make($mock)->records->create('students', ['email' => 'a@b.com']);
            self::fail('Expected a server error.');
        } catch (MaxclicksServerException $error) {
            self::assertSame(503, $error->status);
            self::assertCount(1, $mock->requests);
        }
    }

    public function testRetriesWriteCarryingIdempotencyKeyOnTransportError(): void
    {
        $mock = new MockClient();
        $mock->queueThrow(new RuntimeException('cURL error 28: Operation timed out after 60000 milliseconds'));
        $mock->queueJson(201, ['data' => ['id' => 'r1', 'schemaId' => 'sc', 'schemaSlug' => 'students']]);

        $record = ClientFactory::make($mock)->records->create('students', ['email' => 'a@b.com'], 'signup-1');

        self::assertSame('r1', $record->id());
        self::assertCount(2, $mock->requests);
        self::assertSame('signup-1', $mock->requests[0]->getHeaderLine('Idempotency-Key'));
        self::assertSame('signup-1', $mock->requests[1]->getHeaderLine('Idempotency-Key'));
        self::assertSame('{"email":"a@b.com"}', (string) $mock->requests[1]->getBody());
    }

    public function testRetriesWriteCarryingIdempotencyKeyOnServerError(): void
    {
        $mock = new MockClient();
        $mock->queueJson(500, ['error' => ['type' => 'api_error', 'code' => null, 'message' => 'boom']]);
        $mock->queueResponse(200, '');

        ClientFactory::make($mock)->templates->send('tpl1', ['contact' => ['email' => 'a@b.com']], 'welcome-ada');

        self::assertCount(2, $mock->requests);
        self::assertSame('welcome-ada', $mock->requests[1]->getHeaderLine('Idempotency-Key'));
    }

    public function testRetriesKeylessWriteOnRateLimitBecauseItNeverExecuted(): void
    {
        $mock = new MockClient();
        $mock->queueJson(429, ['error' => ['type' => 'rate_limit_error', 'code' => 'rate_limited', 'message' => 'slow down']]);
        $mock->queueJson(201, ['data' => ['id' => 'r1', 'schemaId' => 'sc', 'schemaSlug' => 'students']]);

        $record = ClientFactory::make($mock)->records->create('students', ['email' => 'a@b.com']);

        self::assertSame('r1', $record->id());
        self::assertCount(2, $mock->requests);
    }

    public function testDoesNotRetryKeylessBroadcastSendOnServerError(): void
    {
        $mock = new MockClient();
        $mock->queueJson(502, ['error' => ['type' => 'api_error', 'code' => null, 'message' => 'bad gateway']]);
        $mock->queueJson(202, ['data' => ['id' => 'b1', 'schedulingStatus' => 'send now']]);

        try {
            ClientFactory::make($mock)->broadcasts->send('b1');
            self::fail('Expected a server error.');
        } catch (MaxclicksServerException $error) {
            self::assertSame(502, $error->status);
            self::assertCount(1, $mock->requests);
        }
    }

    public function testDoesNotRetryKeylessDeleteOnServerError(): void
    {
        $mock = new MockClient();
        $mock->queueJson(500, ['error' => ['type' => 'api_error', 'code' => null, 'message' => 'boom']]);
        $mock->queueJson(200, ['data' => ['id' => 'r1', 'deleted' => true]]);

        try {
            ClientFactory::make($mock)->records->delete('students', 'r1');
            self::fail('Expected a server error.');
        } catch (MaxclicksServerException $error) {
            self::assertSame(500, $error->status);
            self::assertCount(1, $mock->requests);
        }
    }

    public function testGivesUpAfterMaxRetriesOnAKeyedWrite(): void
    {
        $mock = new MockClient();
        $mock->queueJson(500, ['error' => ['type' => 'api_error', 'code' => null, 'message' => 'boom']]);
        $mock->queueJson(500, ['error' => ['type' => 'api_error', 'code' => null, 'message' => 'boom']]);
        $mock->queueJson(500, ['error' => ['type' => 'api_error', 'code' => null, 'message' => 'boom']]);

        $this->expectException(MaxclicksServerException::class);
        try {
            ClientFactory::make($mock, ['maxRetries' => 2])
                ->records->create('students', ['email' => 'a@b.com'], 'signup-1');
        } finally {
            self::assertCount(3, $mock->requests);
        }
    }
}
