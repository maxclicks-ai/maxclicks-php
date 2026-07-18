<?php

declare(strict_types=1);

namespace Maxclicks\Enums;

/** The status of a workflow run. */
enum WorkflowRunStatus: string
{
    case Running = 'running';
    case Completed = 'completed';
    case Failed = 'failed';
}
