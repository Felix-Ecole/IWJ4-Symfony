<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ValidationVoteRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ValidationVoteRepository::class)]
#[ORM\Table(name: 'validation_vote')]
#[ORM\UniqueConstraint(name: 'UNIQ_VALIDATION_USER_THEMATIC', columns: ['user_id', 'thematic_id'])]
class ValidationVote
{
	#[ORM\Id]
	#[ORM\GeneratedValue]
	#[ORM\Column]
	private ?int $id = null;

	#[ORM\ManyToOne]
	#[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
	private ?User $user = null;

	#[ORM\ManyToOne(inversedBy: 'validationVotes')]
	#[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
	private ?Thematic $thematic = null;

	#[ORM\Column]
	private bool $isUp = true;

	#[ORM\Column]
	private \DateTimeImmutable $createdAt;

	public function __construct(User $user, Thematic $thematic, bool $isUp)
	{
		$this->user = $user;
		$this->thematic = $thematic;
		$this->isUp = $isUp;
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

	public function getThematic(): ?Thematic
	{
		return $this->thematic;
	}

	public function isUp(): bool
	{
		return $this->isUp;
	}

	public function setIsUp(bool $isUp): static
	{
		$this->isUp = $isUp;

		return $this;
	}

	public function getCreatedAt(): \DateTimeImmutable
	{
		return $this->createdAt;
	}
}
