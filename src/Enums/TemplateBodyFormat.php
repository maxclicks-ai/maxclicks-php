<?php

declare(strict_types=1);

namespace Maxclicks\Enums;

/** The body format of email template content. */
enum TemplateBodyFormat: string
{
    case Mjml = 'mjml';
    case Html = 'html';
}
