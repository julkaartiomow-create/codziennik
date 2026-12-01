<?php

namespace App\Tests\Service;

use App\Entity\Habit;
use App\Entity\HabitCompletion;
use App\Entity\HabitSchedule;
use App\Service\HabitStatistics;
use PHPUnit\Framework\TestCase;

class HabitStatisticsTest extends TestCase
{
    public function testSelectedDayEfficiencyIgnoresUnscheduledCompletions(): void
    {
        $habit = (new Habit())->setStartDate(new \DateTimeImmutable('2026-02-02'));
        $schedule = (new HabitSchedule())->setHabit($habit)
            ->setFrequencyType(HabitSchedule::SELECTED_DAYS)
            ->setValidFrom(new \DateTimeImmutable('2026-02-02'))
            ->setDays(['monday', 'wednesday']);
        $completions = [
            new HabitCompletion($habit, new \DateTimeImmutable('2026-02-02')),
            new HabitCompletion($habit, new \DateTimeImmutable('2026-02-03')),
        ];

        $result = (new HabitStatistics())->summarize(
            $habit, [$schedule], $completions,
            new \DateTimeImmutable('2026-02-02'), new \DateTimeImmutable('2026-02-08')
        );

        self::assertSame(2, $result['planned']);
        self::assertSame(1, $result['done']);
        self::assertSame(50.0, $result['efficiency']);
    }

    public function testWeeklyGoalCapsExtraCompletionsAtTarget(): void
    {
        $habit = (new Habit())->setStartDate(new \DateTimeImmutable('2026-02-02'));
        $schedule = (new HabitSchedule())->setHabit($habit)
            ->setFrequencyType(HabitSchedule::WEEKLY_COUNT)->setWeeklyTarget(3)
            ->setValidFrom(new \DateTimeImmutable('2026-02-02'));
        $completions = [];
        foreach (['2026-02-02', '2026-02-03', '2026-02-04', '2026-02-05'] as $date) {
            $completions[] = new HabitCompletion($habit, new \DateTimeImmutable($date));
        }

        $result = (new HabitStatistics())->summarize(
            $habit, [$schedule], $completions,
            new \DateTimeImmutable('2026-02-02'), new \DateTimeImmutable('2026-02-08')
        );

        self::assertSame(3, $result['planned']);
        self::assertSame(3, $result['done']);
        self::assertSame(100.0, $result['efficiency']);
    }

    public function testPeriodWithoutRequiredDaysHasNoEfficiencyValue(): void
    {
        $habit = (new Habit())->setStartDate(new \DateTimeImmutable('2026-02-02'));
        $schedule = (new HabitSchedule())->setHabit($habit)
            ->setFrequencyType(HabitSchedule::SELECTED_DAYS)
            ->setValidFrom(new \DateTimeImmutable('2026-02-02'))
            ->setDays(['monday']);

        $result = (new HabitStatistics())->summarize(
            $habit, [$schedule], [], new \DateTimeImmutable('2026-02-03'), new \DateTimeImmutable('2026-02-08')
        );

        self::assertSame(0, $result['planned']);
        self::assertNull($result['efficiency']);
    }
}
