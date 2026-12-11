<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\VoteOption;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<VoteOption>
 */
class VoteOptionRepository extends ServiceEntityRepository
{
	public function __construct(ManagerRegistry $registry)
	{
		parent::__construct($registry, VoteOption::class);
	}
}
