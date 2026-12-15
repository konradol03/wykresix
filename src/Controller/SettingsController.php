<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\UserSettings;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/settings')]
final class SettingsController extends AbstractController
{
    #[Route('', name: 'app_settings', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
    ): Response {
        if (!$this->getUser()) {
            if ($request->isMethod('POST')) {
                $action = $request->request->getString('action');
                if ($action === 'appearance') {
                    if (!$this->isCsrfTokenValid('settings_appearance', $request->request->getString('_token'))) {
                        $this->addFlash('error', 'Nieprawidłowy formularz. Spróbuj ponownie.');
                        return $this->redirectToRoute('app_settings');
                    }
                    $this->addFlash('success', 'Preferencje wyglądu zostały zapisane w przeglądarce.');
                }
                return $this->redirectToRoute('app_settings');
            }

            return $this->render('settings/index.html.twig', [
                'settings' => null,
            ]);
        }

        /** @var User $user */
        $user = $this->getUser();
        $settings = $user->getSettings();
        if ($settings === null) {
            $settings = (new UserSettings())
                ->setUser($user)
                ->setTheme('light')
                ->setFontSize('medium');
            $user->setSettings($settings);
            $entityManager->persist($settings);
            $entityManager->flush();
        }

        if ($request->isMethod('POST')) {
            $action = $request->request->getString('action');

            if (!$this->isCsrfTokenValid('settings_' . $action, $request->request->getString('_token'))) {
                $this->addFlash('error', 'Nieprawidłowy formularz. Spróbuj ponownie.');
                return $this->redirectToRoute('app_settings');
            }

            if ($action === 'appearance') {
                $theme = $request->request->getString('theme');
                $fontSize = $request->request->getString('font_size');
                if (!in_array($theme, ['light', 'dark', 'high-contrast'], true)) {
                    $theme = 'light';
                }
                if (!in_array($fontSize, ['small', 'medium', 'large'], true)) {
                    $fontSize = 'medium';
                }
                $settings->setTheme($theme)->setFontSize($fontSize);
                $entityManager->flush();
                $this->addFlash('success', 'Wygląd został zapisany.');
            }

            if ($action === 'login') {
                $login = trim($request->request->getString('login'));
                if ($login === '' || mb_strlen($login) > 180) {
                    $this->addFlash('error', 'Login musi mieć od 1 do 180 znaków.');
                } else {
                    $existingUser = $entityManager->getRepository(User::class)->findOneBy(['login' => $login]);
                    if ($existingUser !== null && $existingUser !== $user) {
                        $this->addFlash('error', 'Ten login jest już zajęty.');
                    } else {
                        $user->setLogin($login);
                        $entityManager->flush();
                        $this->addFlash('success', 'Login został zmieniony.');
                    }
                }
            }

            if ($action === 'password') {
                $currentPassword = $request->request->getString('current_password');
                $newPassword = $request->request->getString('new_password');
                $repeatPassword = $request->request->getString('repeat_password');

                if (!$passwordHasher->isPasswordValid($user, $currentPassword)) {
                    $this->addFlash('error', 'Obecne hasło jest nieprawidłowe.');
                } elseif (strlen($newPassword) < 6) {
                    $this->addFlash('error', 'Nowe hasło musi mieć co najmniej 6 znaków.');
                } elseif ($newPassword !== $repeatPassword) {
                    $this->addFlash('error', 'Nowe hasła nie są identyczne.');
                } else {
                    $user->setPassword($passwordHasher->hashPassword($user, $newPassword));
                    $entityManager->flush();
                    $this->addFlash('success', 'Hasło zostało zmienione.');
                }
            }

            return $this->redirectToRoute('app_settings');
        }

        return $this->render('settings/index.html.twig', [
            'settings' => $settings,
        ]);
    }
}
