<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Thematic;
use App\Entity\User;
use App\Repository\ThematicRepository;
use App\Repository\UserRepository;
use App\Service\FileUploader;
use App\Service\ThematicValidationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
class AdminController extends AbstractController
{
	#[Route('', name: 'app_admin_dashboard', methods: ['GET'])]
	public function dashboard(
		UserRepository $userRepository,
		ThematicRepository $thematicRepository,
		ThematicValidationService $validationService,
	): Response {
		$validationService->evaluateAllExpired();

		return $this->render('admin/dashboard.html.twig', [
			'users' => $userRepository->findAllOrderedByEmail(),
			'thematics' => $thematicRepository->findByStatusFilter(null),
		]);
	}

	#[Route('/utilisateurs/{id}/toggle-role', name: 'app_admin_user_toggle_role', requirements: ['id' => '\d+'], methods: ['POST'])]
	public function toggleUserRole(
		User $targetUser,
		Request $request,
		EntityManagerInterface $entityManager,
	): Response {
		$token = (string) $request->request->get('_token');
		if (!$this->isCsrfTokenValid('toggle_role_' . $targetUser->getId(), $token)) {
			$this->addFlash('error', 'Jeton de sécurité CSRF invalide.');

			return $this->redirectToRoute('app_admin_dashboard');
		}

		/** @var User $currentUser */
		$currentUser = $this->getUser();
		if ($currentUser->getId() === $targetUser->getId()) {
			$this->addFlash('warning', 'Vous ne pouvez pas modifier votre propre rôle.');

			return $this->redirectToRoute('app_admin_dashboard');
		}

		if ($targetUser->isAdmin()) {
			$targetUser->setRoles(['ROLE_USER']);
			$this->addFlash('success', sprintf('%s a été rétrogradé en utilisateur standard.', $targetUser->getEmail()));
		} else {
			$targetUser->setRoles(['ROLE_ADMIN']);
			$this->addFlash('success', sprintf('%s a été promu administrateur.', $targetUser->getEmail()));
		}

		$entityManager->flush();

		return $this->redirectToRoute('app_admin_dashboard');
	}

	#[Route('/thematiques/{id}/valider', name: 'app_admin_thematic_validate', requirements: ['id' => '\d+'], methods: ['POST'])]
	public function validateThematic(
		Thematic $thematic,
		Request $request,
		ThematicValidationService $validationService,
		EntityManagerInterface $entityManager,
	): Response {
		$token = (string) $request->request->get('_token');
		if (!$this->isCsrfTokenValid('admin_validate_thematic_' . $thematic->getId(), $token)) {
			$this->addFlash('error', 'Jeton de sécurité CSRF invalide.');

			return $this->redirectToRoute('app_admin_dashboard');
		}

		$validationService->forceOpen($thematic);
		$entityManager->flush();

		$this->addFlash('success', sprintf('La thématique « %s » est désormais ouverte au vote.', $thematic->getTitle()));

		return $this->redirectToRoute('app_admin_dashboard');
	}

	#[Route('/thematiques/{id}/supprimer', name: 'app_admin_thematic_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
	public function deleteThematic(
		Thematic $thematic,
		Request $request,
		FileUploader $fileUploader,
		EntityManagerInterface $entityManager,
	): Response {
		$token = (string) $request->request->get('_token');
		if (!$this->isCsrfTokenValid('admin_delete_thematic_' . $thematic->getId(), $token)) {
			$this->addFlash('error', 'Jeton de sécurité CSRF invalide.');

			return $this->redirectToRoute('app_admin_dashboard');
		}

		$title = $thematic->getTitle();
		$fileUploader->remove($thematic->getImageFilename());
		$entityManager->remove($thematic);
		$entityManager->flush();

		$this->addFlash('success', sprintf('La thématique « %s » a été supprimée.', $title));

		return $this->redirectToRoute('app_admin_dashboard');
	}
}
