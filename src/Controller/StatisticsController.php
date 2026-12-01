<?php

namespace App\Controller;

use App\Entity\Habit;
use App\Entity\HabitCompletion;
use App\Entity\HabitSchedule;
use App\Entity\User;
use App\Service\HabitStatistics;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class StatisticsController extends AbstractController
{
    #[Route('/statistics', name: 'statistics')]
    public function index(Request $request, EntityManagerInterface $em, HabitStatistics $service): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $from = new \DateTimeImmutable('first day of this month');
        $to = new \DateTimeImmutable('today');
        $rows = [];
        foreach ($em->getRepository(Habit::class)->findBy(['owner' => $user], ['name' => 'ASC']) as $habit) {
            $rows[] = [
                'habit' => $habit,
                'stats' => $service->summarize(
                    $habit,
                    $em->getRepository(HabitSchedule::class)->findBy(['habit' => $habit], ['validFrom' => 'DESC']),
                    $em->getRepository(HabitCompletion::class)->findBy(['habit' => $habit]),
                    $from,
                    $to
                ),
            ];
        }
        return $this->render('statistics/index.html.twig', ['rows' => $rows, 'from' => $from]);
    }
}
