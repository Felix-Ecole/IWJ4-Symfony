<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Comment;
use App\Entity\Thematic;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Comment>
 */
class CommentRepository extends ServiceEntityRepository
{
	public function __construct(ManagerRegistry $registry)
	{
		parent::__construct($registry, Comment::class);
	}

	/**
	 * @return list<Comment>
	 */
	public function findByThematicOrdered(Thematic $thematic): array
	{
		/** @var list<Comment> $result */
		$result = $this->createQueryBuilder('c')
			->leftJoin('c.author', 'a')->addSelect('a')
			->leftJoin('c.upvotes', 'u')->addSelect('u')
			->andWhere('c.thematic = :thematic')
			->setParameter('thematic', $thematic)
			->orderBy('c.createdAt', 'DESC')
			->getQuery()
			->getResult();

		return $result;
	}
}
