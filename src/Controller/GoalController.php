<?php

namespace App\Controller;

use App\Entity\Category;
use App\Entity\Goal;
use App\Form\GoalType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class GoalController extends AbstractController
{
    #[Route('/category/{id}/goal', name: 'app_goal_form', methods: ['GET', 'POST'])]
    public function form(Request $request, Category $category, EntityManagerInterface $entityManager): Response {
        if ($category->getUser() !== $this->getUser()) {
            return $this->redirectToRoute('app_category_index');
        }
        $goal = $category->getGoal();
        $isEdit = $goal !== null;
        $form = $this->createForm(GoalType::class, ['startValue' => $goal?->getStartValue(), 'targetValue' => $goal?->getTargetValue(),]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            if ($data['startValue'] == $data['targetValue']) {
                $form->get('targetValue')->addError(new FormError('Wartość docelowa musi być różna od początkowej'));
            } else {
                if ($goal === null) {
                    $goal = new Goal();
                    $category->setGoal($goal);
                }
                $goal->setStartValue($data['startValue']);
                $goal->setTargetValue($data['targetValue']);

                $entityManager->persist($goal);
                $entityManager->flush();

                return $this->redirectToRoute(
                    'app_category_show',
                    ['id' => $category->getId()],
                    Response::HTTP_SEE_OTHER
                );
            }
        }
        return $this->render('goal/form.html.twig', ['category' => $category, 'form' => $form, 'isEdit' => $isEdit,]);
    }
    #[Route('/category/{id}/goal/delete', name: 'app_goal_delete', methods: ['POST'])]
    public function delete(Request $request, Category $category, EntityManagerInterface $entityManager): Response {
        if ($category->getUser() !== $this->getUser()) {
            return $this->redirectToRoute('app_category_index');
        }
        if (!$this->isCsrfTokenValid('delete_goal'.$category->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Nieprawidłowy token CSRF');
        }
        $goal = $category->getGoal();
        if ($goal !== null) {
            $category->setGoal(null);
            $entityManager->remove($goal);
            $entityManager->flush();
        }
        return $this->redirectToRoute('app_category_show', ['id' => $category->getId()], Response::HTTP_SEE_OTHER);
    }
}
