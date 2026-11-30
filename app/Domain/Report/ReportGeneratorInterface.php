<?php

namespace App\Domain\Report;

use Carbon\CarbonInterface;

/** What every operational report must provide. The report page only knows this contract. */
interface ReportGeneratorInterface
{
    public function title(): string;

    /** @return array<string,string> column key => heading */
    public function columns(): array;

    /**
     * @return array{title:string, from:CarbonInterface, to:CarbonInterface, summary:array<string,string>, columns:array<string,string>, rows:array<int,array<string,mixed>>}
     */
    public function generate(CarbonInterface $from, CarbonInterface $to): array;
}
