<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Thematic;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Thematic>
 */
class ThematicRepository extends ServiceEntityRepository
{
	public function __construct(ManagerRegistry $registry)
	{
		parent::__construct($registry, Thematic::class);
	}

	/**
	 * @return list<Thematic>
	 */
	public function findByStatusFilter(?string $status = null): array
	{
		$qb = $this->createQueryBuilder('t')
			->leftJoin('t.author', 'a')->addSelect('a')
			->leftJoin('t.voteOptions', 'o')->addSelect('o')
			->leftJoin('o.votes', 'pv')->addSelect('pv')
			->leftJoin('t.validationVotes', 'vv')->addSelect('vv')
			->orderBy('t.createdAt', 'DESC');

		if (in_array($status, [Thematic::STATUS_VALIDATION, Thematic::STATUS_OPEN, Thematic::STATUS_CLOSED], true)) {
			$qb->andWhere('t.status = :status')
				->setParameter('status', $status);
		}

		/** @var list<Thematic> $result */
		$result = $qb->getQuery()->getResult();

		return $result;
	}

	/**
	 * @return list<Thematic>
	 */
	public function findExpiredValidations(\DateTimeImmutable $now): array
	{
		/** @var list<Thematic> $result */
		$result = $this->createQueryBuilder('t')
			->leftJoin('t.validationVotes', 'vv')->addSelect('vv')
			->andWhere('t.status = :status')
			->andWhere('t.validationEndsAt <= :now')
			->setParameter('status', Thematic::STATUS_VALIDATION)
			->setParameter('now', $now)
			->getQuery()
			->getResult();

		return $result;
	}

	/**
	 * @return list<Thematic>
	 */
	public function findExpiredOpenVotings(\DateTimeImmutable $now): array
	{
		/** @var list<Thematic> $result */
		$result = $this->createQueryBuilder('t')
			->andWhere('t.status = :status')
			->andWhere('t.votingEndsAt IS NOT NULL')
			->andWhere('t.votingEndsAt <= :now')
			->setParameter('status', Thematic::STATUS_OPEN)
			->setParameter('now', $now)
			->getQuery()
			->getResult();

		return $result;
	}
}
