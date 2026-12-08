<?php

namespace App\Controller;

use App\Repository\MeasurementRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CalendarController extends AbstractController
{
    #[Route('/calendar/{year}/{month}', name: 'app_calendar', methods: ['GET'], defaults: ['year' => null, 'month' => null])]
    public function index(Request $request, MeasurementRepository $measurementRepository, ?int $year = null, ?int $month = null): Response
    {
        $today = new \DateTimeImmutable('today');
        $year = $year ?? (int) $today->format('Y');
        $month = $month ?? (int) $today->format('n');
        $year = max(1900, min(2100, $year));
        $month = max(1, min(12, $month));

        $monthStart = new \DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));
        $monthEnd = $monthStart->modify('last day of this month');
        $start = $monthStart->modify('-'.((int) $monthStart->format('N') - 1).' days');
        $end = $monthEnd->modify('+'.(7 - (int) $monthEnd->format('N')).' days');

        $activity = $measurementRepository->getDailyActivityForUser(
            $this->getUser(),
            $start,
            $end,
        );

        $weeks = [];
        $current = $start;
        while ($current <= $end) {
            $week = [];
            for ($day = 0; $day < 7; ++$day) {
                $dateKey = $current->format('Y-m-d');
                $week[] = [
                    'date' => $dateKey,
                    'label' => $current->format('d.m.Y'),
                    'count' => $activity[$dateKey] ?? 0,
                    'isFuture' => $current > $today,
                    'isOutsideMonth' => $current < $monthStart || $current > $monthEnd,
                ];
                $current = $current->modify('+1 day');
            }
            $weeks[] = $week;
        }

        $monthNames = [
            1 => 'Styczeń', 2 => 'Luty', 3 => 'Marzec', 4 => 'Kwiecień',
            5 => 'Maj', 6 => 'Czerwiec', 7 => 'Lipiec', 8 => 'Sierpień',
            9 => 'Wrzesień', 10 => 'Październik', 11 => 'Listopad', 12 => 'Grudzień',
        ];
        $previousMonth = $monthStart->modify('-1 month');
        $nextMonth = $monthStart->modify('+1 month');
        $previousYear = $monthStart->modify('-1 year');
        $nextYear = $monthStart->modify('+1 year');

        return $this->render('calendar/index.html.twig', [
            'weeks' => $weeks,
            'today' => $today,
            'year' => $year,
            'month' => $month,
            'monthName' => $monthNames[$month],
            'previousMonth' => $previousMonth,
            'nextMonth' => $nextMonth,
            'previousYear' => $previousYear,
            'nextYear' => $nextYear,
        ]);
    }
}
