<?php

declare(strict_types=1);

namespace PhpCoupling\Presentation;

use PhpCoupling\Presentation\Cli\ConsoleReporter;
use PhpCoupling\Presentation\Markdown\MarkdownReporter;

class ReporterFactory
{
    public function create(string $format, bool $shorten): ReporterInterface
    {
        if ($format === 'markdown') {
            return new MarkdownReporter($shorten);
        }

        return new ConsoleReporter($shorten);
    }
}
