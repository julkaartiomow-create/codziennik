<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'habit_schedule')]
class HabitSchedule
{
    public const DAILY = 'daily';
    public const SELECTED_DAYS = 'selected_days';
    public const WEEKLY_COUNT = 'weekly_count';

    #[ORM\Id, ORM\GeneratedValue, ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Habit $habit;

    #[ORM\Column(length: 30)]
    private string $frequencyType = self::DAILY;

    #[ORM\Column(type: 'smallint', nullable: true)]
    #[Assert\Range(min: 1, max: 7)]
    private ?int $weeklyTarget = null;

    #[ORM\Column]
    private bool $monday = false;
    #[ORM\Column]
    private bool $tuesday = false;
    #[ORM\Column]
    private bool $wednesday = false;
    #[ORM\Column]
    private bool $thursday = false;
    #[ORM\Column]
    private bool $friday = false;
    #[ORM\Column]
    private bool $saturday = false;
    #[ORM\Column]
    private bool $sunday = false;

    #[ORM\Column(type: 'date_immutable')]
    private \DateTimeImmutable $validFrom;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $validTo = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct() { $this->validFrom = new \DateTimeImmutable('today'); $this->createdAt = new \DateTimeImmutable(); }
    public function getId(): ?int { return $this->id; }
    public function getHabit(): Habit { return $this->habit; }
    public function setHabit(Habit $habit): self { $this->habit = $habit; return $this; }
    public function getFrequencyType(): string { return $this->frequencyType; }
    public function setFrequencyType(string $type): self { $this->frequencyType = $type; return $this; }
    public function getWeeklyTarget(): ?int { return $this->weeklyTarget; }
    public function setWeeklyTarget(?int $target): self { $this->weeklyTarget = $target; return $this; }
    public function getValidFrom(): \DateTimeImmutable { return $this->validFrom; }
    public function setValidFrom(\DateTimeImmutable $date): self { $this->validFrom = $date; return $this; }
    public function getValidTo(): ?\DateTimeImmutable { return $this->validTo; }
    public function setValidTo(?\DateTimeImmutable $date): self { $this->validTo = $date; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    public function isPlannedOn(\DateTimeImmutable $date): bool
    {
        return match ($this->frequencyType) {
            self::DAILY, self::WEEKLY_COUNT => true,
            self::SELECTED_DAYS => [
                1 => $this->monday, 2 => $this->tuesday, 3 => $this->wednesday,
                4 => $this->thursday, 5 => $this->friday, 6 => $this->saturday, 7 => $this->sunday,
            ][(int) $date->format('N')],
            default => false,
        };
    }

    public function setDays(array $days): self
    {
        foreach (['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'] as $day) {
            $this->$day = in_array($day, $days, true);
        }
        return $this;
    }

    public function getDays(): array
    {
        return array_values(array_filter(
            ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'],
            fn (string $day): bool => $this->$day
        ));
    }
}
