<?php

namespace App\Controller;

use App\Entity\Category;
use App\Entity\Measurement;
use App\Form\MeasurementType;
use App\Form\CategoryType;
use App\Form\MeasurementFilterType;
use App\Repository\CategoryRepository;
use App\Repository\MeasurementRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/category')]
final class CategoryController extends AbstractController
{
    #[Route(name: 'app_category_index', methods: ['GET'])]
    public function index(CategoryRepository $categoryRepository): Response
    {
        $categories = $categoryRepository->findBy([
            'user' => $this->getUser()
        ]);
        $chartsData = [];
        $chartsToUpdate = [];
        $today = new \DateTimeImmutable('today');
        $todayKey = $today->format('Y-m-d');
        foreach ($categories as $category) {
            $measurements = $category->getMeasurements()->toArray();
            usort($measurements, function ($a, $b) {
                return $a->getDate() <=> $b->getDate();
            });
            $chartData = [];
            $hasTodayEntry = false;
            foreach ($measurements as $measurement) {
                $chartData[] = ['x' => $measurement->getDate()->format('Y-m-d'), 'y' => $measurement->getValue(),];
                if ($measurement->getDate()->format('Y-m-d') === $todayKey) {
                    $hasTodayEntry = true;
                }
            }
            $chartsData[$category->getId()] = $chartData;
            $latestMeasurement = $measurements === [] ? null : $measurements[count($measurements) - 1];
            $isDeadlineReached = false;
            if ($latestMeasurement !== null) {
                $deadline = $latestMeasurement->getDate()->modify(
                    '+' . $category->getFrequencyDays() . ' days',
                );
                $isDeadlineReached = $deadline <= $today;
            }
            if ($isDeadlineReached && !$hasTodayEntry) {
                $chartsToUpdate[] = [
                    'id' => $category->getId(),
                    'name' => $category->getName(),
                ];
            }
        }
        return $this->render('category/index.html.twig', [
            'categories' => $categories,
            'chartsData' => $chartsData,
            'chartsToUpdate' => $chartsToUpdate,
        ]);
    }

    #[Route('/new', name: 'app_category_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $category = new Category();
        $category->setUser($this->getUser());
        $form = $this->createForm(CategoryType::class, $category);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($category);
            $entityManager->flush();

            return $this->redirectToRoute('app_category_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('category/new.html.twig', [
            'category' => $category,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_category_show', methods: ['GET', 'POST'])]
    public function show(Request $request, Category $category, EntityManagerInterface $entityManager, MeasurementRepository $measurementRepository): Response
    {
        if ($category->getUser() !== $this->getUser()) {
            return $this->redirectToRoute('app_category_index');
        }

        $measurement = new Measurement();
        $measurement->setCategory($category);

        $form = $this->createForm(MeasurementType::class, $measurement);
        $form->handleRequest($request);
        $filterForm = $this->createForm(MeasurementFilterType::class);
        $filterForm->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($measurement);
            $entityManager->flush();

            return $this->redirectToRoute('app_category_show', ['id' => $category->getId()], Response::HTTP_SEE_OTHER);
        }

        $measurements = $category->getMeasurements()->toArray();
        usort($measurements, function($a, $b) {
            return $b->getDate() <=> $a->getDate();
        });

        if ($filterForm->isSubmitted() && $filterForm->isValid()) {
            $from = $filterForm->get('from')->getData();
            $to = $filterForm->get('to')->getData();
            if ($from > $to) {
                $this->addFlash('error', 'Data początkowa nie może być późniejsza niż data koncowa');
            } else {
                $measurements = $measurementRepository->findByDates($category, $from, $to);
            }

        }

        $chartData = [];
        foreach (array_reverse($measurements) as $measurement) {
            $chartData[] = [
                'x' => $measurement->getDate()->format('Y-m-d'),
                'y' => $measurement->getValue(),
            ];
        }
        [$currentStreak, $longestStreak] = $this->calculateStreaks(
            $measurements,
            $category->getFrequencyDays(),
        );

        $goal = $category->getGoal();
        $goalProgress = null;
        if ($goal !== null) {
            $latestMeasurement = $measurementRepository->findOneBy(['category' => $category], ['date' => 'DESC', 'id' => 'DESC']);
            if ($latestMeasurement !== null) {
                $start = $goal->getStartValue();
                $target = $goal->getTargetValue();
                $current = $latestMeasurement->getValue();
                if ($start != $target) {
                    $goalProgress = (($current - $start) / ($target - $start)) * 100;
                    $goalProgress = max(0, min(100, $goalProgress));
                }
            }
        }

        return $this->render('category/show.html.twig', [
            'category' => $category,
            'measurements' => $measurements,
            'form' => $form,
            'chartData' => $chartData,
            'currentStreak' => $currentStreak,
            'longestStreak' => $longestStreak,
            'filterForm' => $filterForm,
            'goalProgress' => $goalProgress,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_category_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Category $category, EntityManagerInterface $entityManager): Response
    {
        if ($category->getUser() !== $this->getUser()) {
            return $this->redirectToRoute('app_category_index');
        }

        $form = $this->createForm(CategoryType::class, $category);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_category_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('category/edit.html.twig', [
            'category' => $category,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/delete', name: 'app_category_delete', methods: ['POST'])]
    public function delete(Request $request, Category $category, EntityManagerInterface $entityManager): Response
    {
        if ($category->getUser() !== $this->getUser()) {
            return $this->redirectToRoute('app_category_index');
        }

        if ($this->isCsrfTokenValid('delete'.$category->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($category);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_category_index', [], Response::HTTP_SEE_OTHER);
    }

    /**
     * @param Measurement[] $measurements
     * @return array{0: int, 1: int}
     */
    private function calculateStreaks(array $measurements, int $frequencyDays): array
    {
        if ($measurements === []) {
            return [0, 0];
        }

        $dates = [];
        foreach ($measurements as $measurement) {
            $dates[$measurement->getDate()->format('Y-m-d')] = $measurement->getDate();
        }
        ksort($dates);
        $uniqueDates = array_values($dates);

        $longestStreak = 1;
        $runningStreak = 1;

        for ($i = 1, $count = count($uniqueDates); $i < $count; ++$i) {
            $difference = $uniqueDates[$i - 1]->diff($uniqueDates[$i])->days;
            if ($difference <= $frequencyDays) {
                ++$runningStreak;
            } else {
                $runningStreak = 1;
            }

            $longestStreak = max($longestStreak, $runningStreak);
        }

        $today = new \DateTimeImmutable('today');
        $latestDate = $uniqueDates[count($uniqueDates) - 1];
        $daysSinceLatest = $latestDate->diff($today)->days;

        $currentStreak = 0;
        if ($daysSinceLatest <= $frequencyDays) {
            $currentStreak = $runningStreak;
        }

        return [$currentStreak, $longestStreak];
    }
}
