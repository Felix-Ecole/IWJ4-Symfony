<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Thematic;
use App\Repository\ThematicRepository;
use Doctrine\ORM\EntityManagerInterface;

class ThematicValidationService
{
	public function __construct(
		private readonly ThematicRepository $thematicRepository,
		private readonly EntityManagerInterface $entityManager,
	) {
	}

	/**
	 * Évalue une thématique en phase de validation (7 jours) ou de scrutin ouvert (30 jours) si l'échéance est dépassée.
	 */
	public function evaluate(Thematic $thematic, ?\DateTimeImmutable $now = null): bool
	{
		$now ??= new \DateTimeImmutable();

		if ($thematic->isInValidation()) {
			if ($thematic->getValidationEndsAt() > $now) {
				return false;
			}

			$upVotes = $thematic->getUpVotesCount();
			$downVotes = $thematic->getDownVotesCount();

			if ($upVotes > $downVotes) {
				$thematic->setStatus(Thematic::STATUS_OPEN);
				$thematic->setVotingEndsAt($now->modify('+30 days'));
			} else {
				$thematic->setStatus(Thematic::STATUS_CLOSED);
			}

			$thematic->setUpdatedAt($now);

			return true;
		}

		if ($thematic->isOpen()) {
			$votingEndsAt = $thematic->getVotingEndsAt();
			if ($votingEndsAt === null || $votingEndsAt > $now) {
				return false;
			}

			$thematic->setStatus(Thematic::STATUS_CLOSED);
			$thematic->setUpdatedAt($now);

			return true;
		}

		return false;
	}

	/**
	 * Traite toutes les thématiques dont la période de validation ou de scrutin est terminée.
	 */
	public function evaluateAllExpired(?\DateTimeImmutable $now = null): int
	{
		$now ??= new \DateTimeImmutable();
		$expired = [
			...$this->thematicRepository->findExpiredValidations($now),
			...$this->thematicRepository->findExpiredOpenVotings($now),
		];
		$updated = 0;

		foreach ($expired as $thematic) {
			if ($this->evaluate($thematic, $now)) {
				++$updated;
			}
		}

		if ($updated > 0) {
			$this->entityManager->flush();
		}

		return $updated;
	}

	/**
	 * Force l'ouverture au vote par un administrateur.
	 */
	public function forceOpen(Thematic $thematic, ?\DateTimeImmutable $now = null): void
	{
		$now ??= new \DateTimeImmutable();
		$thematic->setStatus(Thematic::STATUS_OPEN);
		$thematic->setVotingEndsAt($now->modify('+30 days'));
		$thematic->setUpdatedAt($now);
	}
}
