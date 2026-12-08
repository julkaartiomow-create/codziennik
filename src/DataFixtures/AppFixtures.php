<?php

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\Habit;
use App\Entity\HabitCompletion;
use App\Entity\HabitSchedule;
use App\Entity\HabitScheduleHistory;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(private readonly UserPasswordHasherInterface $hasher) {}

    public function load(ObjectManager $manager): void
    {
        $user = (new User())->setEmail('demo@codziennik.local')->setFirstName('Anna')->setLastName('Nowak');
        $user->setPassword($this->hasher->hashPassword($user, 'codziennik123'));
        $manager->persist($user);

        $health = (new Category())->setOwner($user)->setName('Zdrowie')->setColor('#e77b64');
        $learning = (new Category())->setOwner($user)->setName('Nauka')->setColor('#6578de');
        $movement = (new Category())->setOwner($user)->setName('Ruch')->setColor('#6abf8c');
        $mentalHealth = (new Category())->setOwner($user)->setName('Zdrowie psychiczne')->setColor('#9a79ca');
        $productivity = (new Category())->setOwner($user)->setName('Produktywność')->setColor('#d89a55');
        $manager->persist($health);
        $manager->persist($learning);
        $manager->persist($movement);
        $manager->persist($mentalHealth);
        $manager->persist($productivity);

        $habits = [
            ['Wypij szklankę wody', $health, HabitSchedule::DAILY, null, []],
            ['Czytaj książkę', $learning, HabitSchedule::SELECTED_DAYS, null, ['monday', 'wednesday', 'friday']],
            ['Spacer 30 minut', $movement, HabitSchedule::DAILY, null, []],
            ['Medytuj 10 minut', $mentalHealth, HabitSchedule::DAILY, null, []],
            ['Zaplanuj kolejny dzień', $productivity, HabitSchedule::DAILY, null, []],
            ['Trening', $movement, HabitSchedule::WEEKLY_COUNT, 3, []],
        ];
        foreach ($habits as [$name, $category, $frequency, $target, $days]) {
            $habit = (new Habit())->setOwner($user)->setCategory($category)->setName($name)
                ->setStartDate(new \DateTimeImmutable('-25 days'))->setColor($category->getColor());
            $manager->persist($habit);
            $schedule = (new HabitSchedule())->setHabit($habit)->setFrequencyType($frequency)
                ->setWeeklyTarget($target)->setValidFrom($habit->getStartDate())->setDays($days);
            $manager->persist($schedule);
            $manager->persist(new HabitScheduleHistory($habit, null, $schedule, $user));
            for ($offset = 1; $offset <= 20; ++$offset) {
                $date = new \DateTimeImmutable('-'.$offset.' days');
                if ($frequency === HabitSchedule::WEEKLY_COUNT || $schedule->isPlannedOn($date)) {
                    if ($offset % 4 !== 0) {
                        $manager->persist(new HabitCompletion($habit, $date));
                    }
                }
            }
        }
        $manager->flush();
    }
}
