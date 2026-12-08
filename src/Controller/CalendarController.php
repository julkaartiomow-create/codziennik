<?php

namespace App\Controller;

use App\Entity\Habit;
use App\Entity\HabitCompletion;
use App\Entity\HabitSchedule;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class CalendarController extends AbstractController
{
    #[Route('/calendar', name: 'calendar')]
    public function index(Request $request, EntityManagerInterface $em): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $month = $request->query->get('month', (new \DateTimeImmutable())->format('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $month) || !($first = \DateTimeImmutable::createFromFormat('!Y-m-d', $month.'-01'))) {
            $first = new \DateTimeImmutable('first day of this month');
            $month = $first->format('Y-m');
        }
        $last = $first->modify('last day of this month');
        $start = $first->modify('monday this week');
        $end = $last->modify('sunday this week');
        $habits = $em->getRepository(Habit::class)->findBy(['owner' => $user], ['name' => 'ASC']);
        $calendarDays = [];
        $monthCompleted = 0;
        $monthPlanned = 0;
        $activeDays = 0;
        $bestDay = null;
        $bestDayCount = -1;
        for ($day = $start; $day <= $end; $day = $day->modify('+1 day')) {
            $entries = [];
            $dayCompleted = 0;
            foreach ($habits as $habit) {
                $schedule = $this->scheduleFor($em->getRepository(HabitSchedule::class)->findBy(['habit' => $habit], ['validFrom' => 'DESC']), $day);
                if (!$schedule || $day < $habit->getStartDate() || ($habit->getEndDate() && $day > $habit->getEndDate())) {
                    continue;
                }
                $planned = $schedule->getFrequencyType() === HabitSchedule::WEEKLY_COUNT || $schedule->isPlannedOn($day);
                $completion = $em->getRepository(HabitCompletion::class)->findOneBy(['habit' => $habit, 'completionDate' => $day]);
                if ($planned || $completion) {
                    $entries[] = ['habit' => $habit, 'done' => (bool) $completion, 'planned' => $planned];
                }
                if ($planned && $day->format('Y-m') === $month) {
                    ++$monthPlanned;
                }
                if ($completion) {
                    ++$dayCompleted;
                    if ($day->format('Y-m') === $month) {
                        ++$monthCompleted;
                    }
                }
            }
            if ($day->format('Y-m') === $month && count($entries) > 0) {
                ++$activeDays;
            }
            if ($day->format('Y-m') === $month && $dayCompleted > $bestDayCount) {
                $bestDayCount = $dayCompleted;
                $bestDay = $day;
            }
            $calendarDays[] = ['date' => $day, 'inMonth' => $day->format('Y-m') === $month, 'entries' => $entries];
        }

        $selected = $request->query->get('date');
        $selectedDate = $selected && preg_match('/^\d{4}-\d{2}-\d{2}$/', $selected)
            ? \DateTimeImmutable::createFromFormat('!Y-m-d', $selected)
            : null;
        if (!$selectedDate || $selectedDate->format('Y-m') !== $month) {
            $today = new \DateTimeImmutable('today');
            $selectedDate = $today->format('Y-m') === $month ? $today : $first;
        }
        $selectedEntries = [];
        foreach ($habits as $habit) {
            $schedule = $this->scheduleFor($em->getRepository(HabitSchedule::class)->findBy(['habit' => $habit], ['validFrom' => 'DESC']), $selectedDate);
            if (!$schedule || $selectedDate < $habit->getStartDate() || ($habit->getEndDate() && $selectedDate > $habit->getEndDate())) {
                continue;
            }
            $planned = $schedule->getFrequencyType() === HabitSchedule::WEEKLY_COUNT || $schedule->isPlannedOn($selectedDate);
            $completion = $em->getRepository(HabitCompletion::class)->findOneBy(['habit' => $habit, 'completionDate' => $selectedDate]);
            if ($planned || $completion) {
                $selectedEntries[] = ['habit' => $habit, 'done' => (bool) $completion, 'planned' => $planned];
            }
        }
        $efficiency = $monthPlanned > 0 ? (int) round(min(100, $monthCompleted / $monthPlanned * 100)) : 0;

        return $this->render('calendar/index.html.twig', [
            'days' => $calendarDays, 'month' => $first, 'previous' => $first->modify('-1 month')->format('Y-m'),
            'next' => $first->modify('+1 month')->format('Y-m'),
            'selectedDate' => $selectedDate,
            'selectedEntries' => $selectedEntries,
            'monthCompleted' => $monthCompleted,
            'monthPlanned' => $monthPlanned,
            'efficiency' => $efficiency,
            'activeDays' => $activeDays,
            'bestDay' => $bestDay,
            'bestDayCount' => max(0, $bestDayCount),
        ]);
    }

    private function scheduleFor(array $schedules, \DateTimeImmutable $day): ?HabitSchedule
    {
        foreach ($schedules as $schedule) {
            if ($schedule->getValidFrom() <= $day && (!$schedule->getValidTo() || $schedule->getValidTo() >= $day)) {
                return $schedule;
            }
        }
        return null;
    }
}
