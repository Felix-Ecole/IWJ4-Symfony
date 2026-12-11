<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\CommentUpvoteRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CommentUpvoteRepository::class)]
#[ORM\Table(name: 'comment_upvote')]
#[ORM\UniqueConstraint(name: 'UNIQ_COMMENT_UPVOTE_USER', columns: ['user_id', 'comment_id'])]
class CommentUpvote
{
	#[ORM\Id]
	#[ORM\GeneratedValue]
	#[ORM\Column]
	private ?int $id = null;

	#[ORM\ManyToOne]
	#[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
	private ?User $user = null;

	#[ORM\ManyToOne(inversedBy: 'upvotes')]
	#[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
	private ?Comment $comment = null;

	#[ORM\Column]
	private \DateTimeImmutable $createdAt;

	public function __construct(User $user, Comment $comment)
	{
		$this->user = $user;
		$this->comment = $comment;
		$this->createdAt = new \DateTimeImmutable();
	}

	public function getId(): ?int
	{
		return $this->id;
	}

	public function getUser(): ?User
	{
		return $this->user;
	}

	public function getComment(): ?Comment
	{
		return $this->comment;
	}

	public function getCreatedAt(): \DateTimeImmutable
	{
		return $this->createdAt;
	}
}
