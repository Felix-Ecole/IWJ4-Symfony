<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ThematicRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ThematicRepository::class)]
#[ORM\Table(name: 'thematic')]
class Thematic
{
	public const STATUS_VALIDATION = 'validation';
	public const STATUS_OPEN = 'open';
	public const STATUS_CLOSED = 'closed';

	#[ORM\Id]
	#[ORM\GeneratedValue]
	#[ORM\Column]
	private ?int $id = null;

	#[ORM\Column(length: 180)]
	#[Assert\NotBlank(message: 'Veuillez renseigner un titre.')]
	#[Assert\Length(min: 5, max: 180, minMessage: 'Le titre doit contenir au moins {{ limit }} caractères.')]
	private ?string $title = null;

	#[ORM\Column(type: Types::TEXT)]
	#[Assert\NotBlank(message: 'Veuillez renseigner une description.')]
	#[Assert\Length(min: 20, minMessage: 'La description doit contenir au moins {{ limit }} caractères.')]
	private ?string $description = null;

	#[ORM\Column(length: 255, nullable: true)]
	private ?string $imageFilename = null;

	#[ORM\Column(length: 20)]
	#[Assert\Choice(choices: [self::STATUS_VALIDATION, self::STATUS_OPEN, self::STATUS_CLOSED])]
	private string $status = self::STATUS_VALIDATION;

	#[ORM\Column]
	private \DateTimeImmutable $createdAt;

	#[ORM\Column(nullable: true)]
	private ?\DateTimeImmutable $updatedAt = null;

	#[ORM\Column]
	private \DateTimeImmutable $validationEndsAt;

	#[ORM\Column(nullable: true)]
	private ?\DateTimeImmutable $votingEndsAt = null;

	#[ORM\ManyToOne(inversedBy: 'thematics')]
	#[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
	private ?User $author = null;

	/**
	 * @var Collection<int, VoteOption>
	 */
	#[ORM\OneToMany(targetEntity: VoteOption::class, mappedBy: 'thematic', cascade: ['persist', 'remove'], orphanRemoval: true)]
	#[Assert\Count(min: 2, minMessage: 'Veuillez proposer au moins {{ limit }} options de vote.')]
	#[Assert\Valid]
	private Collection $voteOptions;

	/**
	 * @var Collection<int, ValidationVote>
	 */
	#[ORM\OneToMany(targetEntity: ValidationVote::class, mappedBy: 'thematic', cascade: ['remove'], orphanRemoval: true)]
	private Collection $validationVotes;

	/**
	 * @var Collection<int, Comment>
	 */
	#[ORM\OneToMany(targetEntity: Comment::class, mappedBy: 'thematic', cascade: ['remove'], orphanRemoval: true)]
	#[ORM\OrderBy(['createdAt' => 'DESC'])]
	private Collection $comments;

	public function __construct()
	{
		$now = new \DateTimeImmutable();
		$this->createdAt = $now;
		$this->validationEndsAt = $now->modify('+7 days');
		$this->voteOptions = new ArrayCollection();
		$this->validationVotes = new ArrayCollection();
		$this->comments = new ArrayCollection();
	}

	public function getId(): ?int
	{
		return $this->id;
	}

	public function getTitle(): ?string
	{
		return $this->title;
	}

	public function setTitle(?string $title): static
	{
		$this->title = $title !== null ? trim($title) : null;

		return $this;
	}

	public function getDescription(): ?string
	{
		return $this->description;
	}

	public function setDescription(?string $description): static
	{
		$this->description = $description !== null ? trim($description) : null;

		return $this;
	}

	public function getImageFilename(): ?string
	{
		return $this->imageFilename;
	}

	public function setImageFilename(?string $imageFilename): static
	{
		$this->imageFilename = $imageFilename;

		return $this;
	}

	public function getImagePublicPath(): string
	{
		if ($this->imageFilename === null || $this->imageFilename === '') {
			return '/images/demo/default.svg';
		}

		if (str_starts_with($this->imageFilename, '/')) {
			return $this->imageFilename;
		}

		return '/uploads/thematics/' . $this->imageFilename;
	}

	public function getStatus(): string
	{
		return $this->status;
	}

	public function setStatus(string $status): static
	{
		$this->status = $status;

		return $this;
	}

	public function isInValidation(): bool
	{
		return $this->status === self::STATUS_VALIDATION;
	}

	public function isOpen(): bool
	{
		return $this->status === self::STATUS_OPEN;
	}

	public function getCreatedAt(): \DateTimeImmutable
	{
		return $this->createdAt;
	}

	public function setCreatedAt(\DateTimeImmutable $createdAt): static
	{
		$this->createdAt = $createdAt;

		return $this;
	}

	public function getUpdatedAt(): ?\DateTimeImmutable
	{
		return $this->updatedAt;
	}

	public function setUpdatedAt(?\DateTimeImmutable $updatedAt): static
	{
		$this->updatedAt = $updatedAt;

		return $this;
	}

	public function getValidationEndsAt(): \DateTimeImmutable
	{
		return $this->validationEndsAt;
	}

	public function setValidationEndsAt(\DateTimeImmutable $validationEndsAt): static
	{
		$this->validationEndsAt = $validationEndsAt;

		return $this;
	}

	public function getVotingEndsAt(): ?\DateTimeImmutable
	{
		return $this->votingEndsAt;
	}

	public function setVotingEndsAt(?\DateTimeImmutable $votingEndsAt): static
	{
		$this->votingEndsAt = $votingEndsAt;

		return $this;
	}

	public function getAuthor(): ?User
	{
		return $this->author;
	}

	public function setAuthor(?User $author): static
	{
		$this->author = $author;

		return $this;
	}

	/**
	 * @return Collection<int, VoteOption>
	 */
	public function getVoteOptions(): Collection
	{
		return $this->voteOptions;
	}

	public function addVoteOption(VoteOption $voteOption): static
	{
		if (!$this->voteOptions->contains($voteOption)) {
			$this->voteOptions->add($voteOption);
			$voteOption->setThematic($this);
		}

		return $this;
	}

	public function removeVoteOption(VoteOption $voteOption): static
	{
		if ($this->voteOptions->removeElement($voteOption)) {
			if ($voteOption->getThematic() === $this) {
				$voteOption->setThematic(null);
			}
		}

		return $this;
	}

	/**
	 * @return Collection<int, ValidationVote>
	 */
	public function getValidationVotes(): Collection
	{
		return $this->validationVotes;
	}

	public function getUpVotesCount(): int
	{
		$count = 0;
		foreach ($this->validationVotes as $vote) {
			if ($vote->isUp()) {
				++$count;
			}
		}

		return $count;
	}

	public function getDownVotesCount(): int
	{
		$count = 0;
		foreach ($this->validationVotes as $vote) {
			if (!$vote->isUp()) {
				++$count;
			}
		}

		return $count;
	}

	public function getTotalPollVotesCount(): int
	{
		$total = 0;
		foreach ($this->voteOptions as $option) {
			$total += $option->getVotes()->count();
		}

		return $total;
	}

	public function getUniqueVotersCount(): int
	{
		$voterIds = [];
		foreach ($this->voteOptions as $option) {
			foreach ($option->getVotes() as $vote) {
				$userId = $vote->getUser()?->getId();
				if ($userId !== null) {
					$voterIds[$userId] = true;
				}
			}
		}

		return count($voterIds);
	}

	/**
	 * @return Collection<int, Comment>
	 */
	public function getComments(): Collection
	{
		return $this->comments;
	}
}
