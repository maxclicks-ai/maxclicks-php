<?php

declare(strict_types=1);

namespace Maxclicks\Tests\Unit;

use Maxclicks\Exceptions\MaxclicksUnprocessableEntityException;
use Maxclicks\Models\Broadcast;
use Maxclicks\Models\BroadcastMetrics;
use Maxclicks\Models\Deleted;
use Maxclicks\Models\Domain;
use Maxclicks\Models\Schema;
use Maxclicks\Models\Segment;
use Maxclicks\Models\SegmentCount;
use Maxclicks\Models\Sender;
use Maxclicks\Models\Suppression;
use Maxclicks\Models\Topic;
use Maxclicks\Models\Workflow;
use Maxclicks\Models\WorkflowRun;
use Maxclicks\Tests\Support\ClientFactory;
use Maxclicks\Tests\Support\MockClient;
use PHPUnit\Framework\TestCase;

final class ApiExpansionTest extends TestCase
{
    public function testSchemaGet(): void
    {
        $mock = new MockClient();
        $mock->queueJson(200, ['data' => [
            'id' => 'sc1', 'type' => 'contact', 'slug' => 'students', 'name' => 'Student',
            'namePlural' => 'Students', 'description' => null, 'integrationVendorName' => null,
            'attributeCount' => 0, 'createdAt' => 't', 'updatedAt' => 't',
        ]]);

        $schema = ClientFactory::make($mock)->schemas->get('students');

        self::assertInstanceOf(Schema::class, $schema);
        self::assertSame('sc1', $schema->id);
        self::assertSame('GET', $mock->lastRequest()->getMethod());
        self::assertSame('https://api.example.test/v1/schemas/students', (string) $mock->lastRequest()->getUri());
    }

    public function testAttributesList(): void
    {
        $mock = new MockClient();
        $mock->queueJson(200, [
            'data' => [[
                'id' => 'a1', 'key' => 'plan', 'label' => 'Plan', 'description' => null, 'sequence' => 'a0',
                'definition' => ['type' => 'string'], 'integrationVendorName' => null, 'createdAt' => 't', 'updatedAt' => 't',
            ]],
            'pagination' => ['limit' => 50, 'offset' => 0, 'totalCount' => 1, 'hasMore' => false],
        ]);

        $attributes = ClientFactory::make($mock)->attributes->list('students')->all();

        self::assertCount(1, $attributes);
        self::assertSame('plan', $attributes[0]->key);
        self::assertSame('GET', $mock->lastRequest()->getMethod());
        self::assertStringStartsWith(
            'https://api.example.test/v1/schemas/students/attributes',
            (string) $mock->lastRequest()->getUri(),
        );
    }

    public function testSuppressionsListWithIdentifier(): void
    {
        $mock = new MockClient();
        $suppression = [
            'id' => 'sup1', 'createdAt' => 't', 'communicationChannel' => 'email', 'reason' => 'hard_bounce',
            'notes' => null, 'scope' => 'global', 'identifierHash' => 'h1',
        ];
        $mock->queueJson(200, ['data' => [$suppression], 'pagination' => ['limit' => 50, 'offset' => 0, 'totalCount' => 1, 'hasMore' => false]]);
        $mock->queueJson(200, ['data' => ['id' => 'sup1', 'deleted' => true]]);

        $client = ClientFactory::make($mock);

        $page = $client->suppressions->list('a@b.com');
        $all = $page->all();
        self::assertCount(1, $all);
        self::assertInstanceOf(Suppression::class, $all[0]);
        self::assertSame('global', $all[0]->scope);
        self::assertSame('h1', $all[0]->identifierHash);
        self::assertNull($all[0]->affectedContactCount);
        self::assertStringContainsString('identifier=a%40b.com', (string) $mock->requests[0]->getUri());

        $deleted = $client->suppressions->delete('sup1');
        self::assertInstanceOf(Deleted::class, $deleted);
        self::assertSame('DELETE', $mock->requests[1]->getMethod());
        self::assertSame('https://api.example.test/v1/contacts/suppressions/sup1', (string) $mock->requests[1]->getUri());
    }

    public function testSuppressionBatchCreateAndDelete(): void
    {
        $mock = new MockClient();
        $mock->queueJson(200, ['data' => [
            'results' => [
                ['index' => 0, 'status' => 'created', 'id' => 'sup1', 'createdAt' => 't', 'communicationChannel' => 'email', 'reason' => 'manual', 'scope' => 'space', 'identifierHash' => 'h1'],
                ['index' => 1, 'status' => 'exists', 'id' => 'sup2', 'createdAt' => 't', 'communicationChannel' => 'email', 'reason' => 'legal', 'scope' => 'space', 'identifierHash' => 'h2'],
                ['index' => 2, 'status' => 'failed', 'error' => ['type' => 'invalid_request_error', 'code' => 'bad', 'message' => 'nope']],
            ],
            'summary' => ['created' => 1, 'exists' => 1, 'failed' => 1],
        ]]);
        $mock->queueJson(200, ['data' => [
            'results' => [['index' => 0, 'status' => 'removed'], ['index' => 1, 'status' => 'failed', 'error' => ['message' => 'gone']]],
            'summary' => ['removed' => 1, 'failed' => 1],
        ]]);

        $client = ClientFactory::make($mock);

        $created = $client->suppressions->batchCreate([['identifier' => 'a@b.com', 'reason' => 'manual']], 'idem-batch');
        self::assertSame(1, $created->created);
        self::assertSame(1, $created->exists);
        self::assertSame(1, $created->failed);
        self::assertTrue($created->hasFailures());
        self::assertInstanceOf(Suppression::class, $created->results[0]->suppression);
        self::assertSame('manual', $created->results[0]->suppression->reason);
        self::assertNull($created->results[2]->suppression);
        self::assertSame('bad', $created->results[2]->error['code'] ?? null);
        self::assertSame('idem-batch', $mock->requests[0]->getHeaderLine('Idempotency-Key'));
        self::assertSame('https://api.example.test/v1/contacts/suppressions/batch', (string) $mock->requests[0]->getUri());
        self::assertArrayHasKey('suppressions', self::requestBody($mock->requests[0]));

        $removed = $client->suppressions->batchDelete(['sup1', 'sup2']);
        self::assertSame(1, $removed->removed);
        self::assertSame(1, $removed->failed);
        self::assertSame(['sup1', 'sup2'], self::requestBody($mock->requests[1])['ids']);
        self::assertSame('https://api.example.test/v1/contacts/suppressions/batch-remove', (string) $mock->requests[1]->getUri());
    }

    public function testEventsListCursorAutoPagination(): void
    {
        $mock = new MockClient();
        $mock->queueJson(200, [
            'data' => [['id' => 'e1', 'schemaId' => 'sc', 'schemaSlug' => 'purchase', 'eventId' => null, 'createdAt' => 't']],
            'pagination' => ['limit' => 50, 'nextCursor' => 'CUR2', 'hasMore' => true],
        ]);
        $mock->queueJson(200, [
            'data' => [['id' => 'e2', 'schemaId' => 'sc', 'schemaSlug' => 'purchase', 'eventId' => null, 'createdAt' => 't']],
            'pagination' => ['limit' => 50, 'nextCursor' => null, 'hasMore' => false],
        ]);

        $page = ClientFactory::make($mock)->events->list('purchase');
        $all = $page->all();

        self::assertCount(2, $all);
        self::assertSame('e1', $all[0]->id());
        self::assertSame('e2', $all[1]->id());
        self::assertCount(2, $mock->requests);
        self::assertStringContainsString('schema=purchase', (string) $mock->requests[0]->getUri());
        self::assertStringNotContainsString('cursor=', (string) $mock->requests[0]->getUri());
        self::assertStringContainsString('cursor=CUR2', (string) $mock->requests[1]->getUri());
    }

    public function testDomainsListAndGetWithRecords(): void
    {
        $mock = new MockClient();
        $domainBody = [
            'id' => 'd1', 'createdAt' => 't', 'updatedAt' => 't', 'name' => 'example.com',
            'customReturnPath' => 'send', 'verificationStarted' => true, 'verifiedForSending' => true,
            'records' => [['type' => 'TXT', 'name' => '@', 'value' => 'v=spf1', 'priority' => null, 'status' => 'pending']],
        ];
        $mock->queueJson(200, ['data' => [$domainBody], 'pagination' => ['limit' => 50, 'offset' => 0, 'totalCount' => 1, 'hasMore' => false]]);
        $mock->queueJson(200, ['data' => $domainBody]);

        $client = ClientFactory::make($mock);

        $domains = $client->domains->list()->all();
        self::assertCount(1, $domains);
        self::assertInstanceOf(Domain::class, $domains[0]);
        self::assertTrue($domains[0]->verifiedForSending);

        $domain = $client->domains->get('d1');
        self::assertNotNull($domain->records);
        self::assertSame('TXT', $domain->records[0]->type);
        self::assertSame('GET', $mock->requests[1]->getMethod());
        self::assertSame('https://api.example.test/v1/domains/d1', (string) $mock->requests[1]->getUri());
    }

    public function testSendersList(): void
    {
        $mock = new MockClient();
        $mock->queueJson(200, [
            'data' => [[
                'id' => 'snd1', 'createdAt' => 't', 'updatedAt' => 't', 'name' => 'Support',
                'description' => null, 'code' => 'support', 'domainId' => 'd1', 'email' => 'support@example.com',
            ]],
            'pagination' => ['limit' => 50, 'offset' => 0, 'totalCount' => 1, 'hasMore' => false],
        ]);

        $senders = ClientFactory::make($mock)->senders->list()->all();

        self::assertCount(1, $senders);
        self::assertInstanceOf(Sender::class, $senders[0]);
        self::assertSame('support@example.com', $senders[0]->email);
        self::assertStringStartsWith('https://api.example.test/v1/senders', (string) $mock->lastRequest()->getUri());
    }

    public function testTopicsGet(): void
    {
        $mock = new MockClient();
        $mock->queueJson(200, ['data' => ['id' => 'tp1', 'createdAt' => 't', 'updatedAt' => 't', 'name' => 'News', 'description' => null, 'color' => 'blue', 'channel' => 'email', 'private' => false]]);

        $topic = ClientFactory::make($mock)->topics->get('tp1');

        self::assertInstanceOf(Topic::class, $topic);
        self::assertSame('blue', $topic->color);
        self::assertSame('https://api.example.test/v1/topics/tp1', (string) $mock->lastRequest()->getUri());
    }

    public function testSegmentsCreateCountAndListContacts(): void
    {
        $mock = new MockClient();
        $mock->queueJson(201, ['data' => [
            'id' => 'seg1', 'createdAt' => 't', 'updatedAt' => 't', 'name' => 'VIPs', 'description' => null,
            'contactSchemaId' => 'sc1', 'contactSchemaSlug' => 'students', 'requirements' => 'vips',
            'conditionDescriptionMarkdown' => '**vips**', 'integrationVendorName' => null, 'matchingCount' => 12,
        ]]);
        $mock->queueJson(200, ['data' => ['count' => 12, 'total' => 100]]);
        $mock->queueJson(200, ['data' => [['id' => 'r1', 'schemaId' => 'sc1', 'schemaSlug' => 'students', 'email' => 'a@b.com']], 'pagination' => ['limit' => 50, 'offset' => 0, 'totalCount' => 1, 'hasMore' => false]]);

        $client = ClientFactory::make($mock);

        $segment = $client->segments->create(['name' => 'VIPs', 'contactSchema' => 'students', 'requirements' => 'vips']);
        self::assertInstanceOf(Segment::class, $segment);
        self::assertSame(12, $segment->matchingCount);

        $count = $client->segments->count('seg1');
        self::assertInstanceOf(SegmentCount::class, $count);
        self::assertSame(12, $count->count);
        self::assertSame(100, $count->total);

        $contacts = $client->segments->listContacts('seg1')->all();
        self::assertCount(1, $contacts);
        self::assertSame('a@b.com', $contacts[0]->email());
        self::assertSame('https://api.example.test/v1/segments/seg1/contacts?limit=50&offset=0', (string) $mock->requests[2]->getUri());
    }

    public function testBroadcastsUpdateSendAndMetrics(): void
    {
        $mock = new MockClient();
        $broadcastBody = [
            'id' => 'b1', 'createdAt' => 't', 'updatedAt' => 't', 'name' => 'Launch', 'description' => null,
            'contactSchemaId' => 'sc1', 'contactSchemaSlug' => 'students', 'schedulingStatus' => 'draft',
            'scheduledFor' => null, 'sendingStartedAt' => null, 'sendingFinishedAt' => null, 'failureReason' => null,
            'audience' => ['type' => 'all'], 'hasContent' => false,
        ];
        $mock->queueJson(200, ['data' => array_merge($broadcastBody, ['name' => 'Relaunch'])]);
        $mock->queueJson(202, ['data' => array_merge($broadcastBody, ['schedulingStatus' => 'send now'])]);
        $mock->queueJson(200, ['data' => ['email' => ['sent' => 5, 'delivered' => 5, 'bounced' => 0, 'deliveryDelays' => 0, 'rejected' => 0, 'failed' => 0, 'complained' => 0, 'unsubscribed' => 0, 'opens' => 3, 'uniqueOpens' => 2, 'clicks' => 1, 'uniqueClicks' => 1]]]);

        $client = ClientFactory::make($mock);

        $broadcast = $client->broadcasts->update('b1', ['name' => 'Relaunch']);
        self::assertInstanceOf(Broadcast::class, $broadcast);
        self::assertSame('Relaunch', $broadcast->name);
        self::assertSame('all', $broadcast->audience['type']);
        self::assertSame('PATCH', $mock->requests[0]->getMethod());

        $sent = $client->broadcasts->send('b1');
        self::assertSame('send now', $sent->schedulingStatus);
        self::assertSame('https://api.example.test/v1/broadcasts/b1/send', (string) $mock->requests[1]->getUri());
        self::assertSame('', (string) $mock->requests[1]->getBody());

        $metrics = $client->broadcasts->getMetrics('b1');
        self::assertInstanceOf(BroadcastMetrics::class, $metrics);
        self::assertNotNull($metrics->email);
        self::assertSame(5, $metrics->email->sent);
    }

    public function testBroadcastSend422ThrowsWithIssues(): void
    {
        $mock = new MockClient();
        $mock->queueJson(422, ['error' => [
            'type' => 'invalid_request_error', 'code' => 'broadcast_invalid', 'message' => 'Broadcast is not ready.',
            'issues' => ['No content set.', 'No audience selected.'],
        ]]);

        try {
            ClientFactory::make($mock)->broadcasts->send('b1');
            self::fail('Expected an unprocessable entity error.');
        } catch (MaxclicksUnprocessableEntityException $error) {
            self::assertSame('broadcast_invalid', $error->code);
            self::assertSame(['No content set.', 'No audience selected.'], $error->issues);
        }

        self::assertCount(1, $mock->requests);
    }

    public function testWorkflowLifecycle(): void
    {
        $mock = new MockClient();
        $workflowBody = ['id' => 'wf1', 'createdAt' => 't', 'updatedAt' => 't', 'name' => 'Welcome', 'description' => null, 'paused' => false, 'isDirty' => false, 'published' => true];
        $mock->queueJson(200, ['data' => array_merge($workflowBody, ['paused' => true])]);
        $mock->queueJson(200, ['data' => $workflowBody]);
        $mock->queueJson(200, ['data' => ['id' => 'run1', 'createdAt' => 't', 'updatedAt' => 't', 'versionId' => 'v1', 'status' => 'completed', 'failureReason' => null, 'stepHistory' => [['stepId' => 's1', 'stepLabel' => 'Start', 'slotKey' => null, 'enteredAt' => 't', 'leftAt' => 't', 'failureReason' => null]]]]);

        $client = ClientFactory::make($mock);

        $paused = $client->workflows->pause('wf1');
        self::assertInstanceOf(Workflow::class, $paused);
        self::assertTrue($paused->paused);
        self::assertSame('https://api.example.test/v1/workflows/wf1/pause', (string) $mock->requests[0]->getUri());

        $unpaused = $client->workflows->unpause('wf1');
        self::assertFalse($unpaused->paused);

        $run = $client->workflows->getRun('wf1', 'run1');
        self::assertInstanceOf(WorkflowRun::class, $run);
        self::assertSame('completed', $run->status);
        self::assertCount(1, $run->stepHistory);
        self::assertSame('Start', $run->stepHistory[0]->stepLabel);
        self::assertSame('https://api.example.test/v1/workflows/wf1/runs/run1', (string) $mock->requests[2]->getUri());
    }

    public function testIdempotencyKeyOmittedWhenNotProvided(): void
    {
        $mock = new MockClient();
        $mock->queueJson(201, ['data' => ['id' => 'r1', 'schemaId' => 'sc', 'schemaSlug' => 'students']]);

        ClientFactory::make($mock)->records->create('students', ['email' => 'a@b.com']);

        self::assertFalse($mock->lastRequest()->hasHeader('Idempotency-Key'));
    }

    /** The seven operations the OpenAPI spec marks with `IdempotencyKeyParam`, and no others. */
    public function testIdempotencyKeyOnEveryIdempotentOperation(): void
    {
        $mock = new MockClient();
        $mock->queueJson(200, ['data' => ['id' => 'r1', 'schemaId' => 'sc', 'schemaSlug' => 'students']]);
        $mock->queueJson(200, ['data' => ['id' => 'r2', 'schemaId' => 'sc', 'schemaSlug' => 'students']]);
        $mock->queueJson(200, ['data' => ['results' => [], 'summary' => ['created' => 0, 'exists' => 0, 'failed' => 0]]]);
        $mock->queueJson(200, ['data' => ['results' => [], 'summary' => ['removed' => 0, 'failed' => 0]]]);
        $mock->queueJson(202, ['data' => ['id' => 'b1', 'schedulingStatus' => 'send now']]);
        $mock->queueResponse(200, '');
        $mock->queueResponse(200, '');

        $client = ClientFactory::make($mock);

        $client->records->create('students', ['email' => 'a@b.com'], 'idem-rc');
        self::assertSame('idem-rc', $mock->requests[0]->getHeaderLine('Idempotency-Key'));

        $client->records->upsert('students', ['email' => 'a@b.com'], 'idem-ru');
        self::assertSame('idem-ru', $mock->requests[1]->getHeaderLine('Idempotency-Key'));

        $client->suppressions->batchCreate([['identifier' => 'a@b.com', 'reason' => 'manual']], 'idem-sbc');
        self::assertSame('idem-sbc', $mock->requests[2]->getHeaderLine('Idempotency-Key'));

        $client->suppressions->batchDelete(['sup1'], 'idem-sbd');
        self::assertSame('idem-sbd', $mock->requests[3]->getHeaderLine('Idempotency-Key'));

        $client->broadcasts->send('b1', [], 'idem-bs');
        self::assertSame('idem-bs', $mock->requests[4]->getHeaderLine('Idempotency-Key'));

        $client->templates->send('tpl1', ['contact' => ['email' => 'a@b.com']], 'idem-ts');
        self::assertSame('idem-ts', $mock->requests[5]->getHeaderLine('Idempotency-Key'));

        $client->workflows->trigger('wf-ref', ['x' => 1], 'idem-wt');
        self::assertSame('idem-wt', $mock->requests[6]->getHeaderLine('Idempotency-Key'));
    }

    /**
     * @param \Psr\Http\Message\RequestInterface $request
     * @return array<string, mixed>
     */
    private static function requestBody(\Psr\Http\Message\RequestInterface $request): array
    {
        $decoded = json_decode((string) $request->getBody(), true);

        return is_array($decoded) ? $decoded : [];
    }
}
