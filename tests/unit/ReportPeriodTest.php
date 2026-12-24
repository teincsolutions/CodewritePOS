<?php

use App\Libraries\ReportPeriod;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class ReportPeriodTest extends CIUnitTestCase
{
    public function testTodayPresetUsesYesterdayAsPreviousPeriod(): void
    {
        $today = new DateTimeImmutable('today');
        $range = ReportPeriod::resolve('today');

        $this->assertSame('today', $range['period']);
        $this->assertSame($today->format('Y-m-d'), $range['from']);
        $this->assertSame($today->format('Y-m-d'), $range['to']);
        $this->assertSame($today->modify('-1 day')->format('Y-m-d'), $range['prev_from']);
        $this->assertSame($today->modify('-1 day')->format('Y-m-d'), $range['prev_to']);
    }

    public function testThisMonthPresetComparesWithLastMonth(): void
    {
        $today = new DateTimeImmutable('today');
        $range = ReportPeriod::resolve('this_month');

        $this->assertSame($today->modify('first day of this month')->format('Y-m-d'), $range['from']);
        $this->assertSame($today->format('Y-m-d'), $range['to']);
        $this->assertSame($today->modify('first day of last month')->format('Y-m-d'), $range['prev_from']);
        $this->assertSame($today->modify('last day of last month')->format('Y-m-d'), $range['prev_to']);
    }

    public function testCustomRangeParsesDisplayFormatAndCalculatesPreviousPeriod(): void
    {
        $range = ReportPeriod::resolve('custom', '01-12-2026', '10-12-2026');

        $this->assertSame('custom', $range['period']);
        $this->assertSame('2026-12-01', $range['from']);
        $this->assertSame('2026-12-10', $range['to']);
        $this->assertSame('2026-11-21', $range['prev_from']);
        $this->assertSame('2026-11-30', $range['prev_to']);
    }

    public function testCustomRangeSwapsReversedDates(): void
    {
        $range = ReportPeriod::resolve('custom', '10-12-2026', '01-12-2026');

        $this->assertSame('2026-12-01', $range['from']);
        $this->assertSame('2026-12-10', $range['to']);
    }

    public function testUnknownPresetFallsBackToDefault(): void
    {
        $range = ReportPeriod::resolve('not-a-preset', null, null, 'today');

        $this->assertSame('today', $range['period']);
    }

    public function testChangeReturnsPercentageDifference(): void
    {
        $this->assertSame(50.0, ReportPeriod::change(150.0, 100.0));
        $this->assertSame(-25.0, ReportPeriod::change(75.0, 100.0));
        $this->assertSame(0.0, ReportPeriod::change(0.0, 0.0));
        $this->assertNull(ReportPeriod::change(100.0, 0.0));
    }

    public function testParseFallsBackOnInvalidDate(): void
    {
        $fallback = new DateTimeImmutable('2026-01-15');

        $this->assertSame('2026-01-15', ReportPeriod::parse('not-a-date', $fallback)->format('Y-m-d'));
        $this->assertSame('2026-12-01', ReportPeriod::parse('01-12-2026', $fallback)->format('Y-m-d'));
    }
}
