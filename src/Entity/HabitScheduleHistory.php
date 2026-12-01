<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'habit_schedule_history')]
class HabitScheduleHistory
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Habit $habit;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?HabitSchedule $oldSchedule = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private HabitSchedule $newSchedule;

    #[ORM\Column]
    private \DateTimeImmutable $changedAt;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $changedBy;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $reason = null;

    public function __construct(Habit $habit, ?HabitSchedule $old, HabitSchedule $new, User $user)
    {
        $this->habit = $habit;
        $this->oldSchedule = $old;
        $this->newSchedule = $new;
        $this->changedBy = $user;
        $this->changedAt = new \DateTimeImmutable();
    }
}
