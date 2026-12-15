<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Comment;
use App\Entity\Thematic;
use App\Entity\User;
use App\Entity\VoteOption;
use App\Form\CommentType;
use App\Form\ThematicType;
use App\Repository\CommentRepository;
use App\Repository\CommentUpvoteRepository;
use App\Repository\PollVoteRepository;
use App\Repository\ThematicRepository;
use App\Repository\ValidationVoteRepository;
use App\Security\Voter\ThematicVoter;
use App\Service\FileUploader;
use App\Service\ThematicValidationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class ThematicController extends AbstractController
{
	#[Route('/', name: 'app_home', methods: ['GET'])]
	public function index(
		Request $request,
		ThematicRepository $thematicRepository,
		ThematicValidationService $validationService,
	): Response {
		$validationService->evaluateAllExpired();

		$status = (string) $request->query->get('status', 'all');
		if (!in_array($status, ['all', 'validation', 'open', 'closed'], true)) {
			$status = 'all';
		}

		$thematics = $thematicRepository->findByStatusFilter($status === 'all' ? null : $status);

		return $this->render('thematic/index.html.twig', [
			'thematics' => $thematics,
			'activeFilter' => $status,
		]);
	}

	#[Route('/thematiques/nouvelle', name: 'app_thematic_new', methods: ['GET', 'POST'])]
	#[IsGranted('ROLE_USER')]
	public function new(
		Request $request,
		EntityManagerInterface $entityManager,
		FileUploader $fileUploader,
	): Response {
		$thematic = new Thematic();
		// Trois options préremplies fidèles à la maquette Stitch
		$thematic->addVoteOption(new VoteOption('Pour'));
		$thematic->addVoteOption(new VoteOption('Contre'));
		$thematic->addVoteOption(new VoteOption('Abstention'));

		$form = $this->createForm(ThematicType::class, $thematic);
		$form->handleRequest($request);

		if ($form->isSubmitted() && $form->isValid()) {
			/** @var User $user */
			$user = $this->getUser();
			$thematic->setAuthor($user);
			$thematic->setStatus(Thematic::STATUS_VALIDATION);

			/** @var UploadedFile|null $imageFile */
			$imageFile = $form->get('imageFile')->getData();
			if ($imageFile instanceof UploadedFile) {
				$thematic->setImageFilename($fileUploader->upload($imageFile));
			}

			$entityManager->persist($thematic);
			$entityManager->flush();

			$this->addFlash('success', 'Votre thématique a bien été enregistrée et soumise à la validation communautaire (7 jours).');

			return $this->redirectToRoute('app_thematic_show', ['id' => $thematic->getId()]);
		}

		return $this->render('thematic/new.html.twig', [
			'form' => $form,
		]);
	}

	#[Route('/thematiques/{id}', name: 'app_thematic_show', requirements: ['id' => '\d+'], methods: ['GET'])]
	public function show(
		Thematic $thematic,
		ThematicValidationService $validationService,
		EntityManagerInterface $entityManager,
		ValidationVoteRepository $validationVoteRepository,
		PollVoteRepository $pollVoteRepository,
		CommentRepository $commentRepository,
		CommentUpvoteRepository $commentUpvoteRepository,
	): Response {
		if ($validationService->evaluate($thematic)) {
			$entityManager->flush();
		}

		$user = $this->getUser();
		$userValidationVote = null;
		$userSelectedOptionIds = [];
		$userUpvotedCommentIds = [];

		if ($user instanceof User) {
			$userValidationVote = $validationVoteRepository->findOneByUserAndThematic($user, $thematic);
			$userSelectedOptionIds = $pollVoteRepository->findSelectedOptionIds($user, $thematic);
			$userUpvotedCommentIds = $commentUpvoteRepository->findUpvotedCommentIds($user, $thematic);
		}

		$totalVotes = $thematic->getTotalPollVotesCount();
		$optionStats = [];
		foreach ($thematic->getVoteOptions() as $option) {
			$votesCount = $option->getVotes()->count();
			$percentage = $totalVotes > 0 ? (int) round(($votesCount / $totalVotes) * 100) : 0;
			$optionStats[] = [
				'option' => $option,
				'votesCount' => $votesCount,
				'percentage' => $percentage,
			];
		}

		$commentForm = $this->createForm(CommentType::class, new Comment());

		return $this->render('thematic/show.html.twig', [
			'thematic' => $thematic,
			'optionStats' => $optionStats,
			'uniqueVotersCount' => $thematic->getUniqueVotersCount(),
			'userValidationVote' => $userValidationVote,
			'userSelectedOptionIds' => $userSelectedOptionIds,
			'comments' => $commentRepository->findByThematicOrdered($thematic),
			'userUpvotedCommentIds' => $userUpvotedCommentIds,
			'commentForm' => $commentForm,
		]);
	}

	#[Route('/thematiques/{id}/modifier', name: 'app_thematic_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
	#[IsGranted(ThematicVoter::EDIT, subject: 'thematic')]
	public function edit(
		Thematic $thematic,
		Request $request,
		EntityManagerInterface $entityManager,
		FileUploader $fileUploader,
	): Response {
		$form = $this->createForm(ThematicType::class, $thematic);
		$form->handleRequest($request);

		if ($form->isSubmitted() && $form->isValid()) {
			/** @var UploadedFile|null $imageFile */
			$imageFile = $form->get('imageFile')->getData();
			if ($imageFile instanceof UploadedFile) {
				$oldFilename = $thematic->getImageFilename();
				$thematic->setImageFilename($fileUploader->upload($imageFile));
				$fileUploader->remove($oldFilename);
			}

			$thematic->setUpdatedAt(new \DateTimeImmutable());
			$entityManager->flush();

			$this->addFlash('success', 'La thématique a bien été mise à jour.');

			return $this->redirectToRoute('app_thematic_show', ['id' => $thematic->getId()]);
		}

		return $this->render('thematic/edit.html.twig', [
			'thematic' => $thematic,
			'form' => $form,
		]);
	}

	#[Route('/thematiques/{id}/supprimer', name: 'app_thematic_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
	#[IsGranted(ThematicVoter::DELETE, subject: 'thematic')]
	public function delete(
		Thematic $thematic,
		Request $request,
		EntityManagerInterface $entityManager,
		FileUploader $fileUploader,
	): Response {
		$token = (string) $request->request->get('_token');
		if (!$this->isCsrfTokenValid('delete_thematic_' . $thematic->getId(), $token)) {
			$this->addFlash('error', 'Jeton de sécurité CSRF invalide.');

			return $this->redirectToRoute('app_thematic_show', ['id' => $thematic->getId()]);
		}

		$fileUploader->remove($thematic->getImageFilename());
		$entityManager->remove($thematic);
		$entityManager->flush();

		$this->addFlash('success', 'La thématique a bien été supprimée.');

		return $this->redirectToRoute('app_home');
	}
}
