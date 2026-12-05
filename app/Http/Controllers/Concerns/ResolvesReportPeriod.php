<?php

namespace App\Http\Controllers\Concerns;

use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Shared period filter for reports.
 *
 * From/to dates win (one date alone means that single day); otherwise a
 * year is used (current year by default); year=all means everything.
 * Returns [?Carbon $from, ?Carbon $to, string $label].
 */
trait ResolvesReportPeriod
{
    protected function period(Request $request): array
    {
        $from = $this->parseDate($request->get('from_date'));
        $to = $this->parseDate($request->get('to_date'));

        if ($from || $to) {
            $from = $from ?: $to->copy();
            $to = $to ?: $from->copy();
            if ($from->gt($to)) {
                [$from, $to] = [$to, $from];
            }
            $label = $from->isSameDay($to)
                ? $from->format('d M Y')
                : $from->format('d M Y') . ' – ' . $to->format('d M Y');

            return [$from->startOfDay(), $to->endOfDay(), $label];
        }

        $year = $request->get('year', date('Y'));
        if ($year === 'all') {
            return [null, null, 'All time'];
        }

        $year = (int) $year ?: (int) date('Y');

        return [Carbon::create($year)->startOfYear(), Carbon::create($year)->endOfYear(), 'Year ' . $year];
    }

    private function parseDate($value): ?Carbon
    {
        if (empty($value)) {
            return null;
        }
        try {
            return Carbon::parse($value);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
