<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Comment;
use App\Entity\CommentUpvote;
use App\Entity\Thematic;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CommentUpvote>
 */
class CommentUpvoteRepository extends ServiceEntityRepository
{
	public function __construct(ManagerRegistry $registry)
	{
		parent::__construct($registry, CommentUpvote::class);
	}

	public function findOneByUserAndComment(User $user, Comment $comment): ?CommentUpvote
	{
		return $this->findOneBy([
			'user' => $user,
			'comment' => $comment,
		]);
	}

	/**
	 * @return list<int>
	 */
	public function findUpvotedCommentIds(User $user, Thematic $thematic): array
	{
		$rows = $this->createQueryBuilder('cu')
			->select('IDENTITY(cu.comment) AS commentId')
			->innerJoin('cu.comment', 'c')
			->andWhere('cu.user = :user')
			->andWhere('c.thematic = :thematic')
			->setParameter('user', $user)
			->setParameter('thematic', $thematic)
			->getQuery()
			->getArrayResult();

		return array_map(static fn (array $row): int => (int) $row['commentId'], $rows);
	}
}
