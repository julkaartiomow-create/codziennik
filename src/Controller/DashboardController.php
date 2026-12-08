<?php

namespace App\Controller;

use App\Entity\Habit;
use App\Entity\HabitCompletion;
use App\Entity\HabitSchedule;
use App\Entity\User;
use App\Service\HabitStatistics;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DashboardController extends AbstractController
{
    #[Route('/today', name: 'dashboard')]
    public function index(EntityManagerInterface $em, HabitStatistics $statistics): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $today = new \DateTimeImmutable('today');
        $habits = $em->getRepository(Habit::class)->findBy(['owner' => $user, 'status' => Habit::ACTIVE], ['sortOrder' => 'ASC', 'name' => 'ASC']);
        $items = [];
        $completeCount = 0;
        $currentStreak = 0;
        $streakHabitName = null;
        foreach ($habits as $habit) {
            $schedules = $em->getRepository(HabitSchedule::class)->findBy(['habit' => $habit], ['validFrom' => 'DESC']);
            $completions = $em->getRepository(HabitCompletion::class)->findBy(['habit' => $habit]);
            $habitStats = $statistics->summarize($habit, $schedules, $completions, $today->modify('-29 days'), $today);
            $habitStreak = $habitStats['currentStreak'] ?? 0;
            if ($habitStreak > $currentStreak) {
                $currentStreak = $habitStreak;
                $streakHabitName = $habit->getName();
            }
            $schedule = $this->scheduleFor($schedules, $today);
            if (!$schedule || $today < $habit->getStartDate() || ($habit->getEndDate() && $today > $habit->getEndDate())) {
                continue;
            }
            $todayDone = false;
            foreach ($completions as $completion) {
                if ($completion->getCompletionDate() == $today) {
                    $todayDone = true;
                }
            }
            $isPlanned = $schedule->getFrequencyType() !== HabitSchedule::WEEKLY_COUNT
                ? $schedule->isPlannedOn($today)
                : $this->weeklyDone($completions, $today) < ($schedule->getWeeklyTarget() ?? 1);
            if (!$isPlanned && !$todayDone) {
                continue;
            }
            $completeCount += $todayDone ? 1 : 0;
            $items[] = [
                'habit' => $habit, 'schedule' => $schedule, 'done' => $todayDone,
                'stats' => $habitStats,
            ];
        }
        $total = count($items);
        $progress = $total ? (int) round(($completeCount / $total) * 100) : 0;
        return $this->render('dashboard/index.html.twig', [
            'items' => $items,
            'today' => $today,
            'completed' => $completeCount,
            'total' => $total,
            'remaining' => $total - $completeCount,
            'progress' => $progress,
            'currentStreak' => $currentStreak,
            'streakHabitName' => $streakHabitName,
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

    private function weeklyDone(array $completions, \DateTimeImmutable $day): int
    {
        $start = $day->modify('monday this week');
        return count(array_filter($completions, static fn (HabitCompletion $completion): bool =>
            $completion->getCompletionDate() >= $start && $completion->getCompletionDate() <= $day
        ));
    }
}
