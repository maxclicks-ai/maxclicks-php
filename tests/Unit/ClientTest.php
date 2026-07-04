<?php

declare(strict_types=1);

namespace Maxclicks\Tests\Unit;

use Maxclicks\Config;
use Maxclicks\Exceptions\MaxclicksConfigurationException;
use Maxclicks\Exceptions\MaxclicksNotFoundException;
use Maxclicks\Exceptions\MaxclicksServerException;
use Maxclicks\Maxclicks;
use Maxclicks\Models\Record;
use Maxclicks\Tests\Support\ClientFactory;
use Maxclicks\Tests\Support\MockClient;
use PHPUnit\Framework\TestCase;

final class ClientTest extends TestCase
{
    public function testMeUnwrapsDataAndSendsAuthAndClientHeaders(): void
    {
        $mock = new MockClient();
        $mock->queueJson(200, ['data' => [
            'apiKey' => ['id' => 'k1', 'name' => null, 'keyDisplay' => 'sk_…123', 'createdAt' => '2025-01-01T00:00:00Z'],
            'user' => ['id' => 'u1', 'email' => 'a@b.com', 'name' => 'Ada'],
            'space' => ['id' => 's1', 'slug' => 'acme', 'name' => 'Acme'],
            'role' => ['name' => 'admin', 'label' => 'Admin', 'description' => 'Full access'],
        ]]);

        $me = ClientFactory::make($mock)->me();

        self::assertSame('u1', $me->user['id']);
        self::assertSame('acme', $me->space['slug'] ?? null);

        $request = $mock->lastRequest();
        self::assertSame('Bearer sk_test_123', $request->getHeaderLine('Authorization'));
        self::assertSame('application/json', $request->getHeaderLine('Accept'));
        self::assertStringStartsWith('maxclicks-php/', $request->getHeaderLine('X-Maxclicks-Client'));
        self::assertSame('https://api.example.test/v1/me', (string) $request->getUri());
    }

    public function testMissingApiKeyThrowsConfigurationErrorBeforeRequest(): void
    {
        $mock = new MockClient();
        $client = ClientFactory::make($mock, ['apiKey' => null]);

        $this->expectException(MaxclicksConfigurationException::class);
        $client->me();
    }

    public function testPublicEndpointSendsNoAuthHeader(): void
    {
        $mock = new MockClient();
        $mock->queueJson(200, ['data' => ['contactId' => 'c1']]);

        $result = ClientFactory::make($mock, ['apiKey' => null])
            ->forms->submit('form1', ['contact' => ['email' => 'a@b.com']]);

        self::assertSame('c1', $result->contactId);
        self::assertFalse($result->isVerificationPending());
        self::assertFalse($mock->lastRequest()->hasHeader('Authorization'));
    }

    public function testRecordPreservesUnknownCustomKeys(): void
    {
        $mock = new MockClient();
        $mock->queueJson(200, ['data' => [
            'id' => 'r1',
            'schemaId' => 'sc1',
            'schemaSlug' => 'students',
            'email' => 'a@b.com',
            'tags' => ['vip'],
            'favoriteColor' => 'blue',
            'lifetimeValue' => 42,
        ]]);

        $record = ClientFactory::make($mock)->records->get('students', 'r1');

        self::assertInstanceOf(Record::class, $record);
        self::assertSame('r1', $record->id());
        self::assertSame('a@b.com', $record->email());
        self::assertSame(['vip'], $record->tags());
        self::assertSame('blue', $record['favoriteColor']);
        self::assertSame(42, $record->get('lifetimeValue'));
        self::assertTrue($record->has('favoriteColor'));
    }

    public function testRetriesOnServerErrorThenSucceeds(): void
    {
        $mock = new MockClient();
        $mock->queueJson(503, ['error' => ['type' => 'api_error', 'code' => null, 'message' => 'down']]);
        $mock->queueJson(200, ['data' => ['id' => 'r1']]);

        $record = ClientFactory::make($mock)->records->get('students', 'r1');

        self::assertSame('r1', $record->id());
        self::assertCount(2, $mock->requests);
    }

    public function testGivesUpAfterMaxRetries(): void
    {
        $mock = new MockClient();
        $mock->queueJson(500, ['error' => ['type' => 'api_error', 'code' => null, 'message' => 'boom']]);
        $mock->queueJson(500, ['error' => ['type' => 'api_error', 'code' => null, 'message' => 'boom']]);
        $mock->queueJson(500, ['error' => ['type' => 'api_error', 'code' => null, 'message' => 'boom']]);

        $this->expectException(MaxclicksServerException::class);
        try {
            ClientFactory::make($mock, ['maxRetries' => 2])->records->get('students', 'r1');
        } finally {
            self::assertCount(3, $mock->requests);
        }
    }

    public function testDoesNotRetryClientErrors(): void
    {
        $mock = new MockClient();
        $mock->queueJson(404, ['error' => ['type' => 'invalid_request_error', 'code' => 'not_found', 'message' => 'nope']]);

        try {
            ClientFactory::make($mock)->records->get('students', 'missing');
            self::fail('Expected a not found error.');
        } catch (MaxclicksNotFoundException $error) {
            self::assertSame('not_found', $error->code);
            self::assertCount(1, $mock->requests);
        }
    }

    public function testWarningsFromHeaderInvokeCallback(): void
    {
        $captured = [];
        $mock = new MockClient();
        $mock->queueResponse(
            200,
            '{}',
            ['Content-Type' => 'application/json', 'maxclicks-Warning-Message' => rawurlencode("first warning\nsecond warning")],
        );

        ClientFactory::make($mock, [
            'onWarning' => function (array $warnings, string $method, string $path) use (&$captured): void {
                $captured = $warnings;
            },
        ])->templates->send('tpl1', ['contact' => ['email' => 'a@b.com']]);

        self::assertSame(['first warning', 'second warning'], $captured);
    }

    public function testBatchFire422IsNormalResultNotError(): void
    {
        $mock = new MockClient();
        $mock->queueJson(422, ['data' => [
            'results' => [
                ['index' => 0, 'status' => 'accepted'],
                ['index' => 1, 'status' => 'failed', 'error' => ['type' => 'invalid_request_error', 'code' => 'x', 'message' => 'bad']],
            ],
            'summary' => ['accepted' => 1, 'failed' => 1],
            'failedIndex' => 1,
        ]]);

        $result = ClientFactory::make($mock)->events->fireBatch('purchase', [['eventId' => 'a'], ['eventId' => 'b']]);

        self::assertTrue($result->hasFailures());
        self::assertSame(1, $result->accepted);
        self::assertSame(1, $result->failed);
        self::assertSame(1, $result->failedIndex);
        self::assertCount(2, $result->results);
        self::assertTrue($result->results[0]->isAccepted());
        self::assertFalse($result->results[1]->isAccepted());
    }

    public function testAutoPaginationWalksAllPages(): void
    {
        $mock = new MockClient();
        $mock->queueJson(200, [
            'data' => [['id' => 'r1'], ['id' => 'r2']],
            'pagination' => ['limit' => 2, 'offset' => 0, 'totalCount' => 3, 'hasMore' => true],
        ]);
        $mock->queueJson(200, [
            'data' => [['id' => 'r3']],
            'pagination' => ['limit' => 2, 'offset' => 2, 'totalCount' => 3, 'hasMore' => false],
        ]);

        $page = ClientFactory::make($mock)->records->list('students', 2);
        $ids = array_map(static fn (Record $record): string => $record->id(), $page->all());

        self::assertSame(['r1', 'r2', 'r3'], $ids);
        self::assertCount(2, $mock->requests);
        self::assertStringContainsString('limit=2', (string) $mock->requests[0]->getUri());
        self::assertStringContainsString('offset=2', (string) $mock->requests[1]->getUri());
    }

    public function testRepeatedQueryParamForSchemaTypeFilter(): void
    {
        $mock = new MockClient();
        $mock->queueJson(200, [
            'data' => [],
            'pagination' => ['limit' => 50, 'offset' => 0, 'totalCount' => 0, 'hasMore' => false],
        ]);

        ClientFactory::make($mock)->schemas->list(['contact', 'event']);

        $uri = (string) $mock->lastRequest()->getUri();
        self::assertStringContainsString('type=contact', $uri);
        self::assertStringContainsString('type=event', $uri);
    }

    public function testConfigFromOptionsReadsEnvApiKey(): void
    {
        putenv('MAXCLICKS_API_KEY=sk_env_key');
        try {
            $config = Config::fromOptions([]);
            self::assertSame('sk_env_key', $config->apiKey);
            self::assertSame(Config::DEFAULT_BASE_URL, $config->baseUrl);
        } finally {
            putenv('MAXCLICKS_API_KEY');
        }
    }

    public function testConstructsFromBareStringKey(): void
    {
        $client = new Maxclicks('sk_direct');
        self::assertSame('sk_direct', $client->config->apiKey);
    }
}
