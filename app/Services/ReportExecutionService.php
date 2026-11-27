<?php

namespace App\Services;

use App\Models\ReportType;
use RuntimeException;

class ReportExecutionService
{
    /** @param array<string, mixed> $parameters */
    public function execute(ReportType $reportType, array $parameters): never
    {
        if (! $reportType->active) {
            throw new RuntimeException('This report type is inactive.');
        }

        throw new RuntimeException('No authorized Bitel report adapter has been configured.');
    }
}
