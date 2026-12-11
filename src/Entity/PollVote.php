<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\PollVoteRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PollVoteRepository::class)]
#[ORM\Table(name: 'poll_vote')]
#[ORM\UniqueConstraint(name: 'UNIQ_POLL_USER_OPTION', columns: ['user_id', 'vote_option_id'])]
class PollVote
{
	#[ORM\Id]
	#[ORM\GeneratedValue]
	#[ORM\Column]
	private ?int $id = null;

	#[ORM\ManyToOne]
	#[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
	private ?User $user = null;

	#[ORM\ManyToOne(inversedBy: 'votes')]
	#[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
	private ?VoteOption $voteOption = null;

	#[ORM\Column]
	private \DateTimeImmutable $createdAt;

	public function __construct(User $user, VoteOption $voteOption)
	{
		$this->user = $user;
		$this->voteOption = $voteOption;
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

	public function getVoteOption(): ?VoteOption
	{
		return $this->voteOption;
	}

	public function getCreatedAt(): \DateTimeImmutable
	{
		return $this->createdAt;
	}
}
