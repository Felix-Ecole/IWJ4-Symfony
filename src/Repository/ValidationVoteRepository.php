<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Thematic;
use App\Entity\User;
use App\Entity\ValidationVote;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ValidationVote>
 */
class ValidationVoteRepository extends ServiceEntityRepository
{
	public function __construct(ManagerRegistry $registry)
	{
		parent::__construct($registry, ValidationVote::class);
	}

	public function findOneByUserAndThematic(User $user, Thematic $thematic): ?ValidationVote
	{
		return $this->findOneBy([
			'user' => $user,
			'thematic' => $thematic,
		]);
	}
}
