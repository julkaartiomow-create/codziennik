<?php

namespace App\Controller;

use App\Entity\Category;
use App\Entity\Habit;
use App\Entity\HabitCompletion;
use App\Entity\HabitSchedule;
use App\Entity\HabitScheduleHistory;
use App\Entity\User;
use App\Form\HabitType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HabitController extends AbstractController
{
    #[Route('/habits', name: 'habit_index')]
    public function index(Request $request, EntityManagerInterface $em): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $filter = $request->query->get('status', 'active');
        if (!in_array($filter, ['active', 'paused', 'archived', 'all'], true)) {
            $filter = 'active';
        }
        $habits = $em->getRepository(Habit::class)->findBy(['owner' => $user], ['sortOrder' => 'ASC', 'name' => 'ASC']);
        $habits = array_values(array_filter($habits, static fn (Habit $habit): bool => $filter === 'all' || $habit->getStatus() === $filter));
        return $this->render('habit/index.html.twig', ['habits' => $habits, 'filter' => $filter]);
    }

    #[Route('/habits/new', name: 'habit_new')]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $habit = new Habit();
        $habit->setOwner($user);
        return $this->editForm($request, $em, $habit, null);
    }

    #[Route('/habits/{id}/edit', name: 'habit_edit', requirements: ['id' => '\d+'])]
    public function edit(int $id, Request $request, EntityManagerInterface $em): Response
    {
        return $this->editForm($request, $em, $this->ownedHabit($id, $em), $id);
    }

    private function editForm(Request $request, EntityManagerInterface $em, Habit $habit, ?int $id): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $categories = $em->getRepository(Category::class)->findBy(['owner' => $user], ['name' => 'ASC']);
        $schedules = $id ? $em->getRepository(HabitSchedule::class)->findBy(['habit' => $habit], ['validFrom' => 'DESC']) : [];
        $current = $schedules[0] ?? null;
        $form = $this->createForm(HabitType::class, $habit, [
            'categories' => $categories,
            'frequency' => $current?->getFrequencyType() ?? HabitSchedule::DAILY,
            'days' => $current?->getDays() ?? [],
            'weekly_target' => $current?->getWeeklyTarget(),
        ])->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $frequency = $form->get('frequency')->getData();
            $days = $form->get('days')->getData();
            $weeklyTarget = $form->get('weeklyTarget')->getData();
            if ($frequency === HabitSchedule::SELECTED_DAYS && !$days) {
                $form->get('days')->addError(new FormError('Wybierz przynajmniej jeden dzień.'));
            } elseif ($frequency === HabitSchedule::WEEKLY_COUNT && (!$weeklyTarget || $weeklyTarget < 1 || $weeklyTarget > 7)) {
                $form->get('weeklyTarget')->addError(new FormError('Podaj wartość od 1 do 7.'));
            } else {
                if (!$id) {
                    $em->persist($habit);
                }
                $effectiveDate = $id ? new \DateTimeImmutable('today') : $habit->getStartDate();
                if ($current) {
                    $current->setValidTo($effectiveDate->modify('-1 day'));
                }
                $schedule = (new HabitSchedule())
                    ->setHabit($habit)->setFrequencyType($frequency)
                    ->setWeeklyTarget($frequency === HabitSchedule::WEEKLY_COUNT ? (int) $weeklyTarget : null)
                    ->setValidFrom($effectiveDate)->setDays($days);
                $em->persist($schedule);
                $em->persist(new HabitScheduleHistory($habit, $current, $schedule, $user));
                $habit->touch();
                $em->flush();
                $this->addFlash('success', $id ? 'Zapisano zmiany nawyku.' : 'Dodano nowy nawyk.');
                return $this->redirectToRoute('habit_index');
            }
        }
        return $this->render('habit/form.html.twig', ['form' => $form, 'habit' => $habit]);
    }

    #[Route('/habits/{id}/delete', name: 'habit_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(int $id, Request $request, EntityManagerInterface $em): Response
    {
        $habit = $this->ownedHabit($id, $em);
        if ($this->isCsrfTokenValid('delete-habit-'.$id, (string) $request->request->get('_token'))) {
            $em->remove($habit);
            $em->flush();
            $this->addFlash('success', 'Usunięto nawyk i jego historię.');
        }
        return $this->redirectToRoute('habit_index');
    }

    #[Route('/habits/{id}/status/{status}', name: 'habit_status', requirements: ['id' => '\d+', 'status' => 'active|paused|archived'], methods: ['POST'])]
    public function status(int $id, string $status, Request $request, EntityManagerInterface $em): Response
    {
        $habit = $this->ownedHabit($id, $em);
        if ($this->isCsrfTokenValid('status-'.$id, (string) $request->request->get('_token'))) {
            $habit->setStatus($status)->touch();
            $em->flush();
            $this->addFlash('success', 'Zmieniono status nawyku.');
        }
        return $this->redirectToRoute('habit_index');
    }

    #[Route('/habits/{id}/toggle/{date}', name: 'habit_toggle', requirements: ['id' => '\d+', 'date' => '\d{4}-\d{2}-\d{2}'], methods: ['POST'])]
    public function toggle(int $id, string $date, Request $request, EntityManagerInterface $em): Response
    {
        $habit = $this->ownedHabit($id, $em);
        $day = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$day || $day->format('Y-m-d') !== $date || !$this->isCsrfTokenValid('toggle-'.$id.'-'.$date, (string) $request->request->get('_token'))) {
            throw $this->createNotFoundException();
        }
        $today = new \DateTimeImmutable('today');
        if ($day > $today || $day < $habit->getStartDate() || ($habit->getEndDate() && $day > $habit->getEndDate())) {
            throw $this->createNotFoundException('Data poza okresem nawyku.');
        }
        $schedules = $em->getRepository(HabitSchedule::class)->findBy(['habit' => $habit], ['validFrom' => 'DESC']);
        $schedule = $this->scheduleFor($schedules, $day);
        if (!$schedule || ($schedule->getFrequencyType() !== HabitSchedule::WEEKLY_COUNT && !$schedule->isPlannedOn($day))) {
            throw $this->createNotFoundException('Nawyk nie był zaplanowany na ten dzień.');
        }
        $completion = $em->getRepository(HabitCompletion::class)->findOneBy(['habit' => $habit, 'completionDate' => $day]);
        if ($completion) {
            $em->remove($completion);
            $this->addFlash('success', 'Cofnięto realizację.');
        } else {
            $em->persist(new HabitCompletion($habit, $day));
            $this->addFlash('success', 'Zapisano realizację.');
        }
        $em->flush();
        return $this->redirect($request->headers->get('referer') ?: $this->generateUrl('dashboard'));
    }

    private function ownedHabit(int $id, EntityManagerInterface $em): Habit
    {
        $habit = $em->getRepository(Habit::class)->find($id);
        if (!$habit || $habit->getOwner()->getId() !== $this->getUser()->getId()) {
            throw $this->createNotFoundException();
        }
        return $habit;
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
