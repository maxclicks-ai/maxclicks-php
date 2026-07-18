<?php

declare(strict_types=1);

namespace Maxclicks\Resources;

use Maxclicks\Http\HttpClient;
use Maxclicks\Http\Request;
use Maxclicks\Models\Deleted;
use Maxclicks\Models\Workflow;
use Maxclicks\Models\WorkflowRun;
use Maxclicks\Pagination\Page;
use Maxclicks\Pagination\Paginator;

/** Manage workflows and trigger them through their incoming-webhook steps. */
final class WorkflowsResource
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * Lists the space's workflows, newest first.
     *
     * @return Page<Workflow>
     */
    public function list(?int $limit = null, ?int $offset = null): Page
    {
        return Paginator::fetch(
            $this->http,
            static fn (int $pageLimit, int $pageOffset): Request => new Request(
                method: 'GET',
                path: '/workflows',
                query: ['limit' => $pageLimit, 'offset' => $pageOffset],
            ),
            static fn (array $item): Workflow => Workflow::fromArray($item),
            $limit,
            $offset,
        );
    }

    /** Fetches a workflow by id. */
    public function get(string $id): Workflow
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'GET',
            path: '/workflows/' . rawurlencode($id),
        ));

        return Workflow::fromArray($data);
    }

    /** Permanently deletes a workflow. */
    public function delete(string $id): Deleted
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'DELETE',
            path: '/workflows/' . rawurlencode($id),
        ));

        return Deleted::fromArray($data);
    }

    /** Pauses a workflow. In-flight runs finish; no new runs start. */
    public function pause(string $id): Workflow
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'POST',
            path: '/workflows/' . rawurlencode($id) . '/pause',
        ));

        return Workflow::fromArray($data);
    }

    /** Resumes a paused workflow. */
    public function unpause(string $id): Workflow
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'POST',
            path: '/workflows/' . rawurlencode($id) . '/unpause',
        ));

        return Workflow::fromArray($data);
    }

    /**
     * Lists a workflow's runs, newest first.
     *
     * @return Page<WorkflowRun>
     */
    public function listRuns(string $id, ?int $limit = null, ?int $offset = null): Page
    {
        $path = '/workflows/' . rawurlencode($id) . '/runs';

        return Paginator::fetch(
            $this->http,
            static fn (int $pageLimit, int $pageOffset): Request => new Request(
                method: 'GET',
                path: $path,
                query: ['limit' => $pageLimit, 'offset' => $pageOffset],
            ),
            static fn (array $item): WorkflowRun => WorkflowRun::fromArray($item),
            $limit,
            $offset,
        );
    }

    /** Fetches a single run of a workflow, including its step history. */
    public function getRun(string $id, string $runId): WorkflowRun
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'GET',
            path: '/workflows/' . rawurlencode($id) . '/runs/' . rawurlencode($runId),
        ));

        return WorkflowRun::fromArray($data);
    }

    /**
     * Starts a workflow run from an incoming-webhook step. `body` is validated
     * server-side against the step's configured JSON schema. The response body is
     * empty; any warnings are delivered via the configured `onWarning` callback.
     *
     * Errors from this endpoint may arrive as plain text rather than the JSON
     * envelope; the SDK maps them to the same typed exceptions regardless.
     *
     * @param string               $reference The incoming-webhook step's reference id.
     * @param array<string, mixed> $body
     */
    public function trigger(string $reference, array $body = [], ?string $idempotencyKey = null): void
    {
        $this->http->requestVoid(new Request(
            method: 'POST',
            path: '/workflows/' . rawurlencode($reference),
            body: $body === [] ? new \stdClass() : $body,
            headers: $idempotencyKey !== null ? ['Idempotency-Key' => $idempotencyKey] : [],
        ));
    }
}
