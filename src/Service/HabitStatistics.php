<?php

namespace App\Service;

use App\Entity\Habit;
use App\Entity\HabitCompletion;
use App\Entity\HabitSchedule;

class HabitStatistics
{
    /**
     * @param list<HabitSchedule> $schedules
     * @param list<HabitCompletion> $completions
     */
    public function summarize(Habit $habit, array $schedules, array $completions, \DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        $scheduleByDay = [];
        $planned = 0;
        $done = 0;
        $weeklyTargets = [];
        $day = $from->setTime(0, 0);
        $lastDay = $to->setTime(0, 0);

        while ($day <= $lastDay) {
            $schedule = $this->scheduleFor($schedules, $day);
            $scheduleByDay[$day->format('Y-m-d')] = $schedule;
            if ($schedule && $day >= $habit->getStartDate() && (!$habit->getEndDate() || $day <= $habit->getEndDate())) {
                if ($schedule->getFrequencyType() !== HabitSchedule::WEEKLY_COUNT && $schedule->isPlannedOn($day)) {
                    ++$planned;
                }
                if ($schedule->getFrequencyType() === HabitSchedule::WEEKLY_COUNT) {
                    $key = $day->format('o-W');
                    $weeklyTargets[$key] = $schedule->getWeeklyTarget() ?? 1;
                }
            }
            $day = $day->modify('+1 day');
        }

        $completionDays = [];
        foreach ($completions as $completion) {
            $key = $completion->getCompletionDate()->format('Y-m-d');
            $completionDays[$key] = true;
            if (isset($scheduleByDay[$key]) && $scheduleByDay[$key]?->getFrequencyType() === HabitSchedule::WEEKLY_COUNT) {
                $week = $completion->getCompletionDate()->format('o-W');
                $weeklyTargets['done'][$week] = ($weeklyTargets['done'][$week] ?? 0) + 1;
            } elseif (isset($scheduleByDay[$key]) && $scheduleByDay[$key] && $scheduleByDay[$key]->isPlannedOn($completion->getCompletionDate())) {
                ++$done;
            }
        }

        foreach ($weeklyTargets as $week => $target) {
            if ($week === 'done') {
                continue;
            }
            $weekDone = $weeklyTargets['done'][$week] ?? 0;
            $done += min($weekDone, $target);
            $planned += $target;
        }
        unset($weeklyTargets['done']);

        $efficiency = $planned > 0 ? round(min(100, $done / $planned * 100), 1) : null;
        $streaks = $this->streaks($habit, $schedules, $completions);

        return ['planned' => $planned, 'done' => $done, 'efficiency' => $efficiency] + $streaks;
    }

    /** @param list<HabitSchedule> $schedules */
    private function scheduleFor(array $schedules, \DateTimeImmutable $day): ?HabitSchedule
    {
        foreach ($schedules as $schedule) {
            if ($schedule->getValidFrom() <= $day && (!$schedule->getValidTo() || $schedule->getValidTo() >= $day)) {
                return $schedule;
            }
        }
        return null;
    }

    /** @param list<HabitSchedule> $schedules @param list<HabitCompletion> $completions */
    private function streaks(Habit $habit, array $schedules, array $completions): array
    {
        $done = [];
        foreach ($completions as $completion) {
            $done[$completion->getCompletionDate()->format('Y-m-d')] = true;
        }
        $today = new \DateTimeImmutable('today');
        $current = $best = $run = 0;
        $unitEnd = $today;
        $lookback = $today->modify('-2 years');

        if (($currentSchedule = $this->scheduleFor($schedules, $today))?->getFrequencyType() === HabitSchedule::WEEKLY_COUNT) {
            $unitEnd = $today->modify('monday this week');
        }
        for ($cursor = $unitEnd; $cursor >= $lookback && $cursor >= $habit->getStartDate(); $cursor = $cursor->modify('-1 day')) {
            $schedule = $this->scheduleFor($schedules, $cursor);
            if (!$schedule || ($habit->getEndDate() && $cursor > $habit->getEndDate())) {
                continue;
            }
            if ($schedule->getFrequencyType() === HabitSchedule::WEEKLY_COUNT) {
                if ($cursor->format('N') !== '1') {
                    continue;
                }
                $weekEnd = $cursor->modify('+6 days');
                $required = $schedule->getWeeklyTarget() ?? 1;
                $count = 0;
                foreach ($done as $date => $_) {
                    $completionDate = new \DateTimeImmutable($date);
                    if ($completionDate >= $cursor && $completionDate <= $weekEnd) {
                        ++$count;
                    }
                }
                $passed = $weekEnd < $today;
                $success = $count >= $required;
                if (!$passed && $cursor->format('o-W') === $today->format('o-W')) {
                    $current = $run;
                    continue;
                }
            } else {
                if (!$schedule->isPlannedOn($cursor)) {
                    continue;
                }
                $success = isset($done[$cursor->format('Y-m-d')]);
                if ($cursor == $today && !$success) {
                    $current = $run;
                    continue;
                }
            }
            if ($success) {
                ++$run;
                $best = max($best, $run);
            } else {
                $run = 0;
            }
            if ($cursor <= $today) {
                $current = $run;
            }
        }
        return ['currentStreak' => $current, 'longestStreak' => $best];
    }
}
