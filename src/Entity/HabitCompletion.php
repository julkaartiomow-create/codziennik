<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'habit_completion')]
#[ORM\UniqueConstraint(name: 'UNIQ_HABIT_COMPLETION_DAY', columns: ['habit_id', 'completion_date'])]
class HabitCompletion
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Habit $habit;

    #[ORM\Column(type: 'date_immutable')]
    private \DateTimeImmutable $completionDate;

    #[ORM\Column]
    private \DateTimeImmutable $completedAt;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $note = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    public function __construct(Habit $habit, \DateTimeImmutable $date)
    {
        $this->habit = $habit;
        $this->completionDate = $date;
        $this->completedAt = $this->createdAt = $this->updatedAt = new \DateTimeImmutable();
    }
    public function getId(): ?int { return $this->id; }
    public function getHabit(): Habit { return $this->habit; }
    public function getCompletionDate(): \DateTimeImmutable { return $this->completionDate; }
    public function getNote(): ?string { return $this->note; }
    public function setNote(?string $note): self { $this->note = $note; return $this; }
}
