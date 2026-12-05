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

    /**
     * What to compare with:
     * - a year → the year before; this year so far → the same days last year
     * - a month (or this month so far) → the same days of the month before
     * - any other range → the same number of days just before it
     */
    protected function previousPeriod(?Carbon $from, ?Carbon $to): array
    {
        if (!$from || !$to || $from->isFuture()) {
            return [null, null];
        }

        // a period still running is compared up to today only
        $until = $to->copy()->min(now()->endOfDay());

        if ($from->isSameDay($from->copy()->startOfYear()) && $to->isSameDay($from->copy()->endOfYear())) {
            return [$from->copy()->subYear()->startOfDay(), $until->copy()->subYearNoOverflow()->endOfDay()];
        }
        if ($from->isSameDay($from->copy()->startOfMonth()) && $to->lte($from->copy()->endOfMonth())) {
            $prevFrom = $from->copy()->subMonthNoOverflow()->startOfDay();
            $prevTo = $until->isSameDay($from->copy()->endOfMonth())
                ? $prevFrom->copy()->endOfMonth()
                : $until->copy()->subMonthNoOverflow()->endOfDay();
            return [$prevFrom, $prevTo];
        }

        $days = $from->copy()->startOfDay()->diffInDays($until->copy()->startOfDay()) + 1;
        $prevTo = $from->copy()->subDay()->endOfDay();

        return [$prevTo->copy()->subDays($days - 1)->startOfDay(), $prevTo];
    }

    /** Short label for a range: "Year 2025", "Nov 2025", "01 Nov 2025 – 15 Nov 2025". */
    protected function periodLabelFor(Carbon $from, Carbon $to): string
    {
        if ($from->isSameDay($from->copy()->startOfYear()) && $to->isSameDay($from->copy()->endOfYear())) {
            return 'Year ' . $from->year;
        }
        if ($from->isSameDay($from->copy()->startOfMonth()) && $to->isSameDay($from->copy()->endOfMonth())) {
            return $from->format('M Y');
        }

        return $from->isSameDay($to) ? $from->format('d M Y') : $from->format('d M Y') . ' – ' . $to->format('d M Y');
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
