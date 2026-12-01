<?php

namespace App\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class PolishDateExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [new TwigFilter('pl_date', $this->format(...))];
    }

    public function format(\DateTimeInterface $date, string $style = 'full'): string
    {
        $weekdays = ['poniedziałek', 'wtorek', 'środa', 'czwartek', 'piątek', 'sobota', 'niedziela'];
        $months = [
            'stycznia', 'lutego', 'marca', 'kwietnia', 'maja', 'czerwca',
            'lipca', 'sierpnia', 'września', 'października', 'listopada', 'grudnia',
        ];
        $monthNames = [
            'styczeń', 'luty', 'marzec', 'kwiecień', 'maj', 'czerwiec',
            'lipiec', 'sierpień', 'wrzesień', 'październik', 'listopad', 'grudzień',
        ];
        $day = $date->format('j');
        $monthIndex = (int) $date->format('n') - 1;
        $month = $months[$monthIndex];

        return match ($style) {
            'full' => $weekdays[(int) $date->format('N') - 1].', '.$day.' '.$month.' '.$date->format('Y'),
            'month_year' => mb_convert_case($monthNames[$monthIndex], MB_CASE_TITLE, 'UTF-8').' '.$date->format('Y'),
            'day_month' => $day.' '.$month,
            default => throw new \InvalidArgumentException(sprintf('Nieobsługiwany format daty: %s', $style)),
        };
    }
}
