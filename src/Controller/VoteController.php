<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\PollVote;
use App\Entity\Thematic;
use App\Entity\User;
use App\Entity\ValidationVote;
use App\Entity\VoteOption;
use App\Repository\PollVoteRepository;
use App\Repository\ValidationVoteRepository;
use App\Service\ThematicValidationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class VoteController extends AbstractController
{
	#[Route('/thematiques/{id}/validation-vote', name: 'app_thematic_validation_vote', requirements: ['id' => '\d+'], methods: ['POST'])]
	public function validationVote(
		Thematic $thematic,
		Request $request,
		ThematicValidationService $validationService,
		ValidationVoteRepository $validationVoteRepository,
		EntityManagerInterface $entityManager,
	): Response {
		$token = (string) $request->request->get('_token');
		if (!$this->isCsrfTokenValid('validation_vote_' . $thematic->getId(), $token)) {
			$this->addFlash('error', 'Jeton de sécurité CSRF invalide.');

			return $this->redirectToRoute('app_thematic_show', ['id' => $thematic->getId()]);
		}

		if ($validationService->evaluate($thematic)) {
			$entityManager->flush();
		}

		if (!$thematic->isInValidation()) {
			$this->addFlash('warning', 'Cette thématique n\'est plus en phase de validation communautaire.');

			return $this->redirectToRoute('app_thematic_show', ['id' => $thematic->getId()]);
		}

		$direction = (string) $request->request->get('direction');
		if (!in_array($direction, ['up', 'down'], true)) {
			$this->addFlash('error', 'Vote de validation invalide.');

			return $this->redirectToRoute('app_thematic_show', ['id' => $thematic->getId()]);
		}

		$isUp = $direction === 'up';
		/** @var User $user */
		$user = $this->getUser();
		$existing = $validationVoteRepository->findOneByUserAndThematic($user, $thematic);

		if ($existing instanceof ValidationVote) {
			$existing->setIsUp($isUp);
		} else {
			$entityManager->persist(new ValidationVote($user, $thematic, $isUp));
		}

		$entityManager->flush();
		$this->addFlash('success', $isUp ? 'Votre vote UP a bien été enregistré.' : 'Votre vote DOWN a bien été enregistré.');

		return $this->redirectToRoute('app_thematic_show', ['id' => $thematic->getId()]);
	}

	#[Route('/thematiques/{id}/vote', name: 'app_thematic_poll_vote', requirements: ['id' => '\d+'], methods: ['POST'])]
	public function pollVote(
		Thematic $thematic,
		Request $request,
		ThematicValidationService $validationService,
		PollVoteRepository $pollVoteRepository,
		EntityManagerInterface $entityManager,
	): Response {
		$token = (string) $request->request->get('_token');
		if (!$this->isCsrfTokenValid('poll_vote_' . $thematic->getId(), $token)) {
			$this->addFlash('error', 'Jeton de sécurité CSRF invalide.');

			return $this->redirectToRoute('app_thematic_show', ['id' => $thematic->getId()]);
		}

		if ($validationService->evaluate($thematic)) {
			$entityManager->flush();
		}

		if (!$thematic->isOpen()) {
			$this->addFlash('warning', 'Le scrutin n\'est pas ouvert au vote pour cette thématique.');

			return $this->redirectToRoute('app_thematic_show', ['id' => $thematic->getId()]);
		}

		/** @var list<string|int> $rawOptionIds */
		$rawOptionIds = $request->request->all('options');
		$selectedIds = array_values(array_unique(array_map('intval', $rawOptionIds)));

		/** @var array<int, VoteOption> $validOptions */
		$validOptions = [];
		foreach ($thematic->getVoteOptions() as $option) {
			$optionId = $option->getId();
			if ($optionId !== null && in_array($optionId, $selectedIds, true)) {
				$validOptions[$optionId] = $option;
			}
		}

		if ($validOptions === []) {
			$this->addFlash('error', 'Veuillez sélectionner au moins une option de vote.');

			return $this->redirectToRoute('app_thematic_show', ['id' => $thematic->getId()]);
		}

		/** @var User $user */
		$user = $this->getUser();
		$existingVotes = $pollVoteRepository->findByUserAndThematic($user, $thematic);
		$hadPreviousVote = $existingVotes !== [];

		$existingByOptionId = [];
		foreach ($existingVotes as $vote) {
			$optionId = $vote->getVoteOption()?->getId();
			if ($optionId !== null) {
				$existingByOptionId[$optionId] = $vote;
			}
		}

		// Supprime les choix désélectionnés
		foreach ($existingByOptionId as $optionId => $vote) {
			if (!isset($validOptions[$optionId])) {
				$entityManager->remove($vote);
			}
		}

		// Ajoute les nouveaux choix sélectionnés
		foreach ($validOptions as $optionId => $option) {
			if (!isset($existingByOptionId[$optionId])) {
				$entityManager->persist(new PollVote($user, $option));
			}
		}

		$entityManager->flush();
		$this->addFlash('success', $hadPreviousVote ? 'Votre vote a bien été modifié.' : 'Votre vote a bien été enregistré.');

		return $this->redirectToRoute('app_thematic_show', ['id' => $thematic->getId()]);
	}
}
