<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\PollVote;
use App\Entity\Thematic;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PollVote>
 */
class PollVoteRepository extends ServiceEntityRepository
{
	public function __construct(ManagerRegistry $registry)
	{
		parent::__construct($registry, PollVote::class);
	}

	/**
	 * @return list<PollVote>
	 */
	public function findByUserAndThematic(User $user, Thematic $thematic): array
	{
		/** @var list<PollVote> $result */
		$result = $this->createQueryBuilder('pv')
			->innerJoin('pv.voteOption', 'vo')
			->andWhere('pv.user = :user')
			->andWhere('vo.thematic = :thematic')
			->setParameter('user', $user)
			->setParameter('thematic', $thematic)
			->getQuery()
			->getResult();

		return $result;
	}

	/**
	 * @return list<int>
	 */
	public function findSelectedOptionIds(User $user, Thematic $thematic): array
	{
		$votes = $this->findByUserAndThematic($user, $thematic);
		$ids = [];
		foreach ($votes as $vote) {
			$optionId = $vote->getVoteOption()?->getId();
			if ($optionId !== null) {
				$ids[] = $optionId;
			}
		}

		return $ids;
	}
}
