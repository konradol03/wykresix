<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use App\Entity\Category;
use App\Form\ReportType;
use App\Repository\MeasurementRepository;

final class ReportController extends AbstractController
{
    #[Route('/category/{id}/report', name: 'app_report', methods: ['GET', 'POST'])]
    public function index(Request $request, Category $category, MeasurementRepository $measurementRepository): Response
    {
        if ($category->getUser() !== $this->getUser()) {
            return $this->redirectToRoute('app_category_index');
        }

        $form = $this->createForm(ReportType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $from = $form->get('from')->getData();
            $to = $form->get('to')->getData();

            if ($from > $to) {
                $this->addFlash('error', 'Data początkowa nie może być późniejsza niż data końcowa');
            } else {
                $measurements = $measurementRepository->findByDates($category, $from, $to);
                if (count($measurements) === 0) {
                    $this->addFlash('error', 'Brak obserwacji w wybranym okresie');
                }
            }
        }

        return $this->render('report/index.html.twig', [
            'category' => $category,
            'form' => $form,
        ]);
    }

    private function getStatistics(array $measurements): array
    {
        $values = [];
        foreach ($measurements as $measurement) {
            $values[] = $measurement->getValue();
        }

        $newest = $measurements[0];
        $oldest = $measurements[count($measurements) - 1];
        $days = $oldest->getDate()->diff($newest->getDate())->days;

        $avgDiff = 0;
        if ($days > 0) {
            $avgDiff = ($newest->getValue() - $oldest->getValue()) / $days;
        }

        return [
            'min' => min($values),
            'max' => max($values),
            'avgDiff' => round($avgDiff, 2),
        ];
    }


}
