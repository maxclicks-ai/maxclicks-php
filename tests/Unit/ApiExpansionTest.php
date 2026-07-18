<?php

declare(strict_types=1);

namespace Maxclicks\Tests\Unit;

use Maxclicks\Exceptions\MaxclicksUnprocessableEntityException;
use Maxclicks\Models\ApiKeyWithSecret;
use Maxclicks\Models\Broadcast;
use Maxclicks\Models\BroadcastMetrics;
use Maxclicks\Models\Deleted;
use Maxclicks\Models\Domain;
use Maxclicks\Models\Import;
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
    public function testSchemaCreateUpdateDelete(): void
    {
        $mock = new MockClient();
        $schemaBody = [
            'id' => 'sc1', 'type' => 'contact', 'slug' => 'students', 'name' => 'Student',
            'namePlural' => 'Students', 'description' => null, 'integrationVendorName' => null,
            'attributeCount' => 0, 'createdAt' => 't', 'updatedAt' => 't',
        ];
        $mock->queueJson(201, ['data' => $schemaBody]);
        $mock->queueJson(200, ['data' => array_merge($schemaBody, ['name' => 'Learner'])]);
        $mock->queueJson(200, ['data' => ['id' => 'sc1', 'deleted' => true]]);

        $client = ClientFactory::make($mock);

        $created = $client->schemas->create(['type' => 'contact', 'name' => 'Student', 'namePlural' => 'Students', 'slug' => 'students']);
        self::assertInstanceOf(Schema::class, $created);
        self::assertSame('sc1', $created->id);
        self::assertSame('POST', $mock->requests[0]->getMethod());
        self::assertSame('https://api.example.test/v1/schemas', (string) $mock->requests[0]->getUri());
        self::assertSame('contact', self::requestBody($mock->requests[0])['type']);

        $updated = $client->schemas->update('sc1', ['name' => 'Learner']);
        self::assertSame('Learner', $updated->name);
        self::assertSame('PATCH', $mock->requests[1]->getMethod());
        self::assertSame('https://api.example.test/v1/schemas/sc1', (string) $mock->requests[1]->getUri());

        $deleted = $client->schemas->delete('sc1');
        self::assertInstanceOf(Deleted::class, $deleted);
        self::assertSame('DELETE', $mock->requests[2]->getMethod());
    }

    public function testAttributeCreate(): void
    {
        $mock = new MockClient();
        $mock->queueJson(201, ['data' => [
            'id' => 'a1', 'key' => 'plan', 'label' => 'Plan', 'description' => null, 'sequence' => 'a0',
            'definition' => ['type' => 'string'], 'integrationVendorName' => null, 'createdAt' => 't', 'updatedAt' => 't',
        ]]);

        $attribute = ClientFactory::make($mock)->attributes->create('students', [
            'key' => 'plan', 'label' => 'Plan', 'definition' => ['type' => 'string'],
        ]);

        self::assertSame('plan', $attribute->key);
        self::assertSame('POST', $mock->lastRequest()->getMethod());
        self::assertSame('https://api.example.test/v1/schemas/students/attributes', (string) $mock->lastRequest()->getUri());
    }

    public function testImportsCreateSendsIdempotencyKeyAndParsesSamples(): void
    {
        $mock = new MockClient();
        $mock->queueJson(202, ['data' => [
            'id' => 'imp1', 'createdAt' => 't', 'schemaId' => 'sc1', 'schemaSlug' => 'students',
            'fileName' => 'c.csv', 'byteSize' => 10, 'status' => 'pending', 'failureReason' => null,
            'rowCount' => 0, 'successCount' => 0, 'failureCount' => 0, 'skippedFieldCount' => 0,
            'failureSamples' => [['rowNumber' => 2, 'identifier' => 'x@y.com', 'reason' => 'bad email']],
            'failureLogUrl' => null, 'startedAt' => null, 'finishedAt' => null,
        ]]);

        $import = ClientFactory::make($mock)->imports->create('students', ['fileUrl' => 'https://f/c.csv', 'byteSize' => 10], 'idem-import');

        self::assertInstanceOf(Import::class, $import);
        self::assertSame('pending', $import->status);
        self::assertCount(1, $import->failureSamples);
        self::assertSame('bad email', $import->failureSamples[0]->reason);
        self::assertSame('idem-import', $mock->lastRequest()->getHeaderLine('Idempotency-Key'));
        self::assertSame('Bearer sk_test_123', $mock->lastRequest()->getHeaderLine('Authorization'));
        self::assertSame('https://api.example.test/v1/schemas/students/imports', (string) $mock->lastRequest()->getUri());
    }

    public function testImportDownloadFailureLogReturnsRawCsv(): void
    {
        $mock = new MockClient();
        $csv = "rowNumber,identifier,reason\n2,x@y.com,bad email\n";
        $mock->queueResponse(200, $csv, ['Content-Type' => 'text/csv']);

        $log = ClientFactory::make($mock)->imports->downloadFailureLog('imp1');

        self::assertSame($csv, $log);
        self::assertSame('https://api.example.test/v1/imports/imp1/failure-log', (string) $mock->lastRequest()->getUri());
    }

    public function testSuppressionsListWithIdentifierAndGet(): void
    {
        $mock = new MockClient();
        $suppression = [
            'id' => 'sup1', 'createdAt' => 't', 'communicationChannel' => 'email', 'reason' => 'hard_bounce',
            'notes' => null, 'scope' => 'global', 'identifierHash' => 'h1',
        ];
        $mock->queueJson(200, ['data' => [$suppression], 'pagination' => ['limit' => 50, 'offset' => 0, 'totalCount' => 1, 'hasMore' => false]]);
        $mock->queueJson(200, ['data' => $suppression]);

        $client = ClientFactory::make($mock);

        $page = $client->suppressions->list('a@b.com');
        $all = $page->all();
        self::assertCount(1, $all);
        self::assertInstanceOf(Suppression::class, $all[0]);
        self::assertSame('global', $all[0]->scope);
        self::assertNull($all[0]->affectedContactCount);
        self::assertStringContainsString('identifier=a%40b.com', (string) $mock->requests[0]->getUri());

        $fetched = $client->suppressions->get('sup1');
        self::assertSame('h1', $fetched->identifierHash);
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

    public function testDomainsCreateWithRecordsGetDeleteVerify(): void
    {
        $mock = new MockClient();
        $domainBody = [
            'id' => 'd1', 'createdAt' => 't', 'updatedAt' => 't', 'name' => 'example.com',
            'customReturnPath' => 'send', 'verificationStarted' => true, 'verifiedForSending' => false,
            'records' => [['type' => 'TXT', 'name' => '@', 'value' => 'v=spf1', 'priority' => null, 'status' => 'pending']],
        ];
        $mock->queueJson(201, ['data' => $domainBody]);
        $mock->queueJson(200, ['data' => array_merge($domainBody, ['verifiedForSending' => true])]);

        $client = ClientFactory::make($mock);

        $domain = $client->domains->create(['name' => 'example.com'], 'idem-domain');
        self::assertInstanceOf(Domain::class, $domain);
        self::assertNotNull($domain->records);
        self::assertSame('TXT', $domain->records[0]->type);
        self::assertSame('idem-domain', $mock->requests[0]->getHeaderLine('Idempotency-Key'));

        $verified = $client->domains->verify('d1');
        self::assertTrue($verified->verifiedForSending);
        self::assertSame('POST', $mock->requests[1]->getMethod());
        self::assertSame('https://api.example.test/v1/domains/d1/verify', (string) $mock->requests[1]->getUri());
    }

    public function testSendersCrud(): void
    {
        $mock = new MockClient();
        $senderBody = [
            'id' => 'snd1', 'createdAt' => 't', 'updatedAt' => 't', 'name' => 'Support',
            'description' => null, 'code' => 'support', 'domainId' => 'd1', 'email' => 'support@example.com',
        ];
        $mock->queueJson(201, ['data' => $senderBody]);
        $mock->queueJson(200, ['data' => array_merge($senderBody, ['name' => 'Help'])]);

        $client = ClientFactory::make($mock);

        $sender = $client->senders->create(['name' => 'Support', 'code' => 'support', 'domainId' => 'd1']);
        self::assertInstanceOf(Sender::class, $sender);
        self::assertSame('support@example.com', $sender->email);

        $updated = $client->senders->update('snd1', ['name' => 'Help']);
        self::assertSame('Help', $updated->name);
        self::assertSame('PATCH', $mock->requests[1]->getMethod());
    }

    public function testTopicsForceDeleteAddsQuery(): void
    {
        $mock = new MockClient();
        $mock->queueJson(201, ['data' => ['id' => 'tp1', 'createdAt' => 't', 'updatedAt' => 't', 'name' => 'News', 'description' => null, 'color' => 'blue', 'channel' => 'email', 'private' => false]]);
        $mock->queueJson(200, ['data' => ['id' => 'tp1', 'deleted' => true]]);

        $client = ClientFactory::make($mock);

        $topic = $client->topics->create(['name' => 'News']);
        self::assertInstanceOf(Topic::class, $topic);
        self::assertSame('blue', $topic->color);

        $client->topics->delete('tp1', true);
        self::assertStringContainsString('force=true', (string) $mock->requests[1]->getUri());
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

    public function testBroadcastsCreateSendGenerateMetrics(): void
    {
        $mock = new MockClient();
        $broadcastBody = [
            'id' => 'b1', 'createdAt' => 't', 'updatedAt' => 't', 'name' => 'Launch', 'description' => null,
            'contactSchemaId' => 'sc1', 'contactSchemaSlug' => 'students', 'schedulingStatus' => 'draft',
            'scheduledFor' => null, 'sendingStartedAt' => null, 'sendingFinishedAt' => null, 'failureReason' => null,
            'audience' => ['type' => 'all'], 'hasContent' => false,
        ];
        $mock->queueJson(201, ['data' => $broadcastBody]);
        $mock->queueJson(202, ['data' => array_merge($broadcastBody, ['schedulingStatus' => 'send now'])]);
        $mock->queueJson(200, ['data' => ['audience' => ['type' => 'custom filter', 'requirements' => 'active', 'conditionDescriptionMarkdown' => 'active'], 'matchingCount' => 7]]);
        $mock->queueJson(200, ['data' => ['email' => ['sent' => 5, 'delivered' => 5, 'bounced' => 0, 'deliveryDelays' => 0, 'rejected' => 0, 'failed' => 0, 'complained' => 0, 'unsubscribed' => 0, 'opens' => 3, 'uniqueOpens' => 2, 'clicks' => 1, 'uniqueClicks' => 1]]]);

        $client = ClientFactory::make($mock);

        $broadcast = $client->broadcasts->create(['contactSchema' => 'students', 'name' => 'Launch'], 'idem-b');
        self::assertInstanceOf(Broadcast::class, $broadcast);
        self::assertSame('all', $broadcast->audience['type']);
        self::assertSame('idem-b', $mock->requests[0]->getHeaderLine('Idempotency-Key'));

        $sent = $client->broadcasts->send('b1');
        self::assertSame('send now', $sent->schedulingStatus);
        self::assertSame('https://api.example.test/v1/broadcasts/b1/send', (string) $mock->requests[1]->getUri());
        self::assertSame('', (string) $mock->requests[1]->getBody());

        $audience = $client->broadcasts->generateAudience('b1', ['requirements' => 'active users']);
        self::assertSame(7, $audience->matchingCount);
        self::assertSame('custom filter', $audience->audience['type']);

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

    public function testApiKeysCreateExposesSecretAndSendsNoIdempotencyKey(): void
    {
        $mock = new MockClient();
        $mock->queueJson(201, ['data' => [
            'id' => 'ak1', 'createdAt' => 't', 'name' => 'CI', 'keyDisplay' => 'max_…ab12',
            'spaceId' => 's1', 'createdViaApiKeyId' => null, 'key' => 'max_live_secret_value',
        ]]);
        $mock->queueJson(200, ['data' => ['id' => 'ak1', 'deleted' => true]]);

        $client = ClientFactory::make($mock);

        $apiKey = $client->apiKeys->create(['name' => 'CI']);
        self::assertInstanceOf(ApiKeyWithSecret::class, $apiKey);
        self::assertSame('max_live_secret_value', $apiKey->key);
        self::assertSame('max_…ab12', $apiKey->keyDisplay);
        self::assertFalse($mock->requests[0]->hasHeader('Idempotency-Key'));

        $deleted = $client->apiKeys->delete('ak1');
        self::assertInstanceOf(Deleted::class, $deleted);
        self::assertSame('DELETE', $mock->requests[1]->getMethod());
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

    public function testTemplateCreateWithIdempotencyAndDuplicate(): void
    {
        $mock = new MockClient();
        $templateBody = [
            'id' => 'tpl1', 'createdAt' => 't', 'updatedAt' => 't', 'name' => 'Welcome', 'description' => null,
            'transactional' => true, 'contentFormat' => 'html', 'contentEditor' => 'raw',
            'content' => ['subject' => 'Hi', 'body' => '<p>Hi</p>'], 'from' => null,
            'recipientDataPath' => ['contact'], 'expectedDataRepresentation' => [['key' => 'contact', 'type' => 'record', 'schema' => 'students']],
            'communicationTopicId' => null,
        ];
        $mock->queueJson(201, ['data' => $templateBody]);
        $mock->queueJson(201, ['data' => array_merge($templateBody, ['id' => 'tpl2'])]);

        $client = ClientFactory::make($mock);

        $template = $client->templates->create([
            'transactional' => true,
            'content' => ['bodyFormat' => 'html', 'subject' => 'Hi', 'body' => '<p>Hi</p>'],
            'recipientDataPath' => ['contact'],
            'expectedDataRepresentation' => [['key' => 'contact', 'type' => 'record', 'schema' => 'students']],
        ], 'idem-tpl');
        self::assertSame('tpl1', $template->id);
        self::assertSame(['contact'], $template->recipientDataPath);
        self::assertSame('idem-tpl', $mock->requests[0]->getHeaderLine('Idempotency-Key'));

        $copy = $client->templates->duplicate('tpl1', 'idem-dup');
        self::assertSame('tpl2', $copy->id);
        self::assertSame('POST', $mock->requests[1]->getMethod());
        self::assertSame('https://api.example.test/v1/templates/tpl1/duplicate', (string) $mock->requests[1]->getUri());
        self::assertSame('idem-dup', $mock->requests[1]->getHeaderLine('Idempotency-Key'));
    }

    public function testIdempotencyKeyOmittedWhenNotProvided(): void
    {
        $mock = new MockClient();
        $mock->queueJson(201, ['data' => ['id' => 'd1', 'createdAt' => 't', 'updatedAt' => 't', 'name' => 'example.com', 'customReturnPath' => 'send', 'verificationStarted' => false, 'verifiedForSending' => false]]);

        ClientFactory::make($mock)->domains->create(['name' => 'example.com']);

        self::assertFalse($mock->lastRequest()->hasHeader('Idempotency-Key'));
    }

    public function testIdempotencyKeyOnPreExistingWriteOps(): void
    {
        $mock = new MockClient();
        $mock->queueJson(200, ['data' => ['id' => 'r1', 'schemaId' => 'sc', 'schemaSlug' => 'students']]);
        $mock->queueJson(200, ['data' => ['id' => 'r2', 'schemaId' => 'sc', 'schemaSlug' => 'students']]);
        $mock->queueResponse(200, '');
        $mock->queueResponse(200, '');

        $client = ClientFactory::make($mock);

        $client->records->create('students', ['email' => 'a@b.com'], 'idem-rc');
        self::assertSame('idem-rc', $mock->requests[0]->getHeaderLine('Idempotency-Key'));

        $client->records->upsert('students', ['email' => 'a@b.com'], 'idem-ru');
        self::assertSame('idem-ru', $mock->requests[1]->getHeaderLine('Idempotency-Key'));

        $client->templates->send('tpl1', ['contact' => ['email' => 'a@b.com']], 'idem-ts');
        self::assertSame('idem-ts', $mock->requests[2]->getHeaderLine('Idempotency-Key'));

        $client->workflows->trigger('wf-ref', ['x' => 1], 'idem-wt');
        self::assertSame('idem-wt', $mock->requests[3]->getHeaderLine('Idempotency-Key'));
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
