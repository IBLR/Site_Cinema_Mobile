<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationFormType;
use App\Repository\BookingRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register')]
    public function register(
        Request $request,
        UserPasswordHasherInterface $userPasswordHasher,
        Security $security,
        EntityManagerInterface $entityManager,
        BookingRepository $bookingRepository
    ): Response {
        // Redirect already authenticated users
        if ($this->getUser()) {
            return $this->redirectToRoute('app_login'); // TODO : Replace with 'app_home' once created
        }

        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var string $plainPassword */
            $plainPassword = $form->get('plainPassword')->getData();

            // Hash the plain password
            $user->setPassword($userPasswordHasher->hashPassword($user, $plainPassword));

            $entityManager->persist($user);

            // Link existing guest bookings matching the user's normalized email
            $guestBookings = $bookingRepository->findBy([
                'user' => null,
                'customerEmail' => $user->getEmail(),
            ]);

            foreach ($guestBookings as $booking) {
                $booking->setUser($user);
            }

            $entityManager->flush();

            if (count($guestBookings) > 0) {
                $this->addFlash(
                    'success',
                    sprintf('Bienvenue ! Vos %d réservation(s) précédente(s) ont été rattachées à votre compte.', count($guestBookings))
                );
            } else {
                $this->addFlash('success', 'Votre compte a bien été créé. Bienvenue !');
            }

            return $security->login($user, 'form_login', 'main');
        }

        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form,
        ]);
    }
}
