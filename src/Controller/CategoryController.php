<?php

namespace App\Controller;

use App\Entity\Category;
use App\Entity\Measurement;
use App\Form\MeasurementType;
use App\Form\CategoryType;
use App\Repository\CategoryRepository;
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
        foreach ($categories as $category) {
            $measurements = $category->getMeasurements()->toArray();
            usort($measurements, function ($a, $b) {
                return $a->getDate() <=> $b->getDate();
            });
            $chartData = [];
            foreach ($measurements as $measurement) {
                $chartData[] = ['x' => $measurement->getDate()->format('Y-m-d'), 'y' => $measurement->getValue(),];
            }
            $chartsData[$category->getId()] = $chartData;
        }
        return $this->render('category/index.html.twig', [
            'categories' => $categories,
            'chartsData' => $chartsData,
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
    public function show(Request $request, Category $category, EntityManagerInterface $entityManager): Response
    {
        if ($category->getUser() !== $this->getUser()) {
            return $this->redirectToRoute('app_category_index');
        }

        $measurement = new Measurement();
        $measurement->setCategory($category);
        $form = $this->createForm(MeasurementType::class, $measurement);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($measurement);
            $entityManager->flush();

            return $this->redirectToRoute('app_category_show', ['id' => $category->getId()], Response::HTTP_SEE_OTHER);
        }

        $measurements = $category->getMeasurements()->toArray();
        usort($measurements, function($a, $b) {
            return $b->getDate() <=> $a->getDate();
        });
        $chartData = [];
        foreach (array_reverse($measurements) as $measurement) {
            $chartData[] = [
                'x' => $measurement->getDate()->format('Y-m-d'),
                'y' => $measurement->getValue(),
            ];
        }

        return $this->render('category/show.html.twig', [
            'category' => $category,
            'measurements' => $measurements,
            'form' => $form,
            'chartData' => $chartData,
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

    #[Route('/{id}', name: 'app_category_delete', methods: ['POST'])]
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
}
