<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use App\Entity\Category;
use App\Form\ReportType;
use App\Repository\MeasurementRepository;
use Dompdf\Dompdf;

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
                } else {
                    $statistics = $this->getStatistics($measurements);

                    $format = $form->get('format')->getData();
                    if ($format === 'csv') {
                        return $this->getCsv($category, $measurements, $statistics);
                    }
                    if ($format === 'pdf') {
                        $image = $form->get('image')->getData();
                        return $this->getPdf($category, $statistics, $image, $from, $to);
                    }
                }
            }
        }

        $allMeasurements = $measurementRepository->findBy(['category' => $category], ['date' => 'ASC']);
        $chartData = [];
        foreach ($allMeasurements as $measurement) {
            $chartData[] = [
                'x' => $measurement->getDate()->format('Y-m-d'),
                'y' => $measurement->getValue(),
            ];
        }

        return $this->render('report/index.html.twig', [
            'category' => $category,
            'form' => $form,
            'chartData' => $chartData,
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
    private function getCsv(Category $category, array $measurements, array $statistics): Response
    {
        $csv = "\xEF\xBB\xBF";

        $csv .= $category->getName(). ' (' . $category->getUnit() . ")\n\n";
        $csv .= "Data;Wartość\n";

        foreach ($measurements as $measurement) {
            $csv .= $measurement->getDate()->format('d.m.Y') . ';' . $measurement->getValue() . "\n";
        }
        $csv .= "\nMinimum;" . $statistics['min'] . "\n";
        $csv .= "Maksimum;" . $statistics['max'] . "\n";
        $csv .= "Średnia dzienna różnica;" . $statistics['avgDiff'] . "\n";

        $response = new Response($csv);
        $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="raport.csv"');

        return $response;
    }

    private function getPdf(Category $category, array $statistics, string $image, $from, $to): Response
    {
        $html = $this->renderView('report/pdf.html.twig', [
            'category' => $category,
            'statistics' => $statistics,
            'image' => $image,
            'from' => $from,
            'to' => $to,
        ]);

        $dompdf = new Dompdf(['defaultFont' => 'DejaVu Sans']);
        $dompdf->loadHtml($html);
        $dompdf->render();

        $response = new Response($dompdf->output());
        $response->headers->set('Content-Type', 'application/pdf');
        $response->headers->set('Content-Disposition', 'attachment; filename="raport.pdf"');

        return $response;
    }

}
