<?php

namespace App\Domain\Report;

use Carbon\CarbonInterface;

/**
 * Shared skeleton: turns the chosen dates into a full-day range, then asks the
 * subclass for the summary cards and the table rows.
 */
abstract class DateRangeReport implements ReportGeneratorInterface
{
    /** @return array<string,string> label => value */
    abstract protected function summary(CarbonInterface $from, CarbonInterface $to): array;

    /** @return array<int,array<string,mixed>> */
    abstract protected function rows(CarbonInterface $from, CarbonInterface $to): array;

    final public function generate(CarbonInterface $from, CarbonInterface $to): array
    {
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->endOfDay();

        return [
            'title' => $this->title(),
            'from' => $from,
            'to' => $to,
            'summary' => $this->summary($from, $to),
            'columns' => $this->columns(),
            'rows' => $this->rows($from, $to),
        ];
    }
}
