<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class RegistrationController extends AbstractController
{
	#[Route('/inscription', name: 'app_register', methods: ['GET', 'POST'])]
	public function register(
		Request $request,
		UserPasswordHasherInterface $passwordHasher,
		EntityManagerInterface $entityManager,
	): Response {
		if ($this->getUser() !== null) {
			return $this->redirectToRoute('app_home');
		}

		$user = new User();
		$form = $this->createForm(RegistrationFormType::class, $user);
		$form->handleRequest($request);

		if ($form->isSubmitted() && $form->isValid()) {
			/** @var string $plainPassword */
			$plainPassword = $form->get('plainPassword')->getData();
			$user->setPassword($passwordHasher->hashPassword($user, $plainPassword));
			$user->setRoles(['ROLE_USER']);
			$user->setRgpdAcceptedAt(new \DateTimeImmutable());

			$entityManager->persist($user);
			$entityManager->flush();

			$this->addFlash('success', 'Votre compte a bien été créé. Vous pouvez maintenant vous connecter.');

			return $this->redirectToRoute('app_login');
		}

		return $this->render('registration/register.html.twig', [
			'registrationForm' => $form,
		]);
	}
}
