<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Comment;
use App\Entity\CommentUpvote;
use App\Entity\Thematic;
use App\Entity\User;
use App\Form\CommentType;
use App\Repository\CommentUpvoteRepository;
use App\Security\Voter\CommentVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class CommentController extends AbstractController
{
	#[Route('/thematiques/{id}/commentaires', name: 'app_comment_create', requirements: ['id' => '\d+'], methods: ['POST'])]
	public function create(
		Thematic $thematic,
		Request $request,
		EntityManagerInterface $entityManager,
	): Response {
		$comment = new Comment();
		$form = $this->createForm(CommentType::class, $comment);
		$form->handleRequest($request);

		if ($form->isSubmitted() && $form->isValid()) {
			/** @var User $user */
			$user = $this->getUser();
			$comment->setAuthor($user);
			$comment->setThematic($thematic);

			$entityManager->persist($comment);
			$entityManager->flush();

			$this->addFlash('success', 'Votre commentaire a bien été publié.');
		} else {
			$this->addFlash('error', 'Veuillez saisir un commentaire valide (2 à 2000 caractères).');
		}

		return $this->redirectToRoute('app_thematic_show', ['id' => $thematic->getId()]);
	}

	#[Route('/commentaires/{id}/modifier', name: 'app_comment_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
	#[IsGranted(CommentVoter::EDIT, subject: 'comment')]
	public function edit(
		Comment $comment,
		Request $request,
		EntityManagerInterface $entityManager,
	): Response {
		$form = $this->createForm(CommentType::class, $comment);
		$form->handleRequest($request);

		if ($form->isSubmitted() && $form->isValid()) {
			$comment->setUpdatedAt(new \DateTimeImmutable());
			$entityManager->flush();

			$this->addFlash('success', 'Votre commentaire a bien été modifié.');

			return $this->redirectToRoute('app_thematic_show', ['id' => $comment->getThematic()?->getId()]);
		}

		return $this->render('comment/edit.html.twig', [
			'comment' => $comment,
			'form' => $form,
		]);
	}

	#[Route('/commentaires/{id}/supprimer', name: 'app_comment_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
	#[IsGranted(CommentVoter::DELETE, subject: 'comment')]
	public function delete(
		Comment $comment,
		Request $request,
		EntityManagerInterface $entityManager,
	): Response {
		$thematicId = $comment->getThematic()?->getId();
		$token = (string) $request->request->get('_token');
		if (!$this->isCsrfTokenValid('delete_comment_' . $comment->getId(), $token)) {
			$this->addFlash('error', 'Jeton de sécurité CSRF invalide.');

			return $this->redirectToRoute('app_thematic_show', ['id' => $thematicId]);
		}

		$entityManager->remove($comment);
		$entityManager->flush();

		$this->addFlash('success', 'Le commentaire a bien été supprimé.');

		return $this->redirectToRoute('app_thematic_show', ['id' => $thematicId]);
	}

	#[Route('/commentaires/{id}/upvote', name: 'app_comment_upvote', requirements: ['id' => '\d+'], methods: ['POST'])]
	public function upvote(
		Comment $comment,
		Request $request,
		CommentUpvoteRepository $upvoteRepository,
		EntityManagerInterface $entityManager,
	): Response {
		$thematicId = $comment->getThematic()?->getId();
		$token = (string) $request->request->get('_token');
		if (!$this->isCsrfTokenValid('upvote_comment_' . $comment->getId(), $token)) {
			$this->addFlash('error', 'Jeton de sécurité CSRF invalide.');

			return $this->redirectToRoute('app_thematic_show', ['id' => $thematicId]);
		}

		/** @var User $user */
		$user = $this->getUser();
		$existing = $upvoteRepository->findOneByUserAndComment($user, $comment);

		if ($existing instanceof CommentUpvote) {
			$entityManager->remove($existing);
		} else {
			$entityManager->persist(new CommentUpvote($user, $comment));
		}

		$entityManager->flush();

		return $this->redirectToRoute('app_thematic_show', ['id' => $thematicId]);
	}
}
