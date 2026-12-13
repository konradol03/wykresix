<?php

namespace App\Controller;

use App\Entity\Measurement;
use App\Form\MeasurementType;
use App\Repository\MeasurementRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/measurement')]
final class MeasurementController extends AbstractController
{
    #[Route('/{id}/edit', name: 'app_measurement_edit', methods: ['POST'])]
    public function edit(Request $request, Measurement $measurement, EntityManagerInterface $entityManager): Response
    {
        if ($measurement->getCategory()->getUser() !== $this->getUser()) {
            return $this->redirectToRoute('app_category_index');
        }
        if (!$this->isCsrfTokenValid('edit_measurement'.$measurement->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Nieprawidłowy token CSRF');
        }
        $data = $request->request->all('measurement');
        if (isset($data['date'], $data['value'])) {
            $date = new \DateTimeImmutable($data['date']);
            if ($date > new \DateTimeImmutable('today')) {
                $this->addFlash('error', 'Data nie może być z przyszłości');
                return $this->redirectToRoute('app_category_show', ['id' => $measurement->getCategory()->getId()]);
            }

            if (!is_numeric($data['value'])) {
                $this->addFlash('error', 'Wartość musi być liczbą');
                return $this->redirectToRoute('app_category_show', ['id' => $measurement->getCategory()->getId()]);
            }
            $value = (float) $data['value'];
            if ($value < 0) {
                $this->addFlash('error', 'Wartość nie może być ujemna');
                return $this->redirectToRoute('app_category_show', ['id' => $measurement->getCategory()->getId()]);
            }
            $measurement->setDate($date);
            $measurement->setValue(round($value, 1));
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_category_show', ['id' => $measurement->getCategory()->getId()], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}', name: 'app_measurement_delete', methods: ['POST'])]
    public function delete(Request $request, Measurement $measurement, EntityManagerInterface $entityManager): Response
    {
        if ($measurement->getCategory()->getUser() !== $this->getUser()) {
            return $this->redirectToRoute('app_category_index');
        }

        if ($this->isCsrfTokenValid('delete'.$measurement->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($measurement);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_category_show', ['id' => $measurement->getCategory()->getId()], Response::HTTP_SEE_OTHER);
    }

}
