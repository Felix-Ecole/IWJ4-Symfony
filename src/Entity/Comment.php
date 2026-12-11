<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\CommentRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: CommentRepository::class)]
#[ORM\Table(name: 'comment')]
class Comment
{
	#[ORM\Id]
	#[ORM\GeneratedValue]
	#[ORM\Column]
	private ?int $id = null;

	#[ORM\Column(type: Types::TEXT)]
	#[Assert\NotBlank(message: 'Votre commentaire ne peut pas être vide.')]
	#[Assert\Length(min: 2, max: 2000, minMessage: 'Le commentaire doit contenir au moins {{ limit }} caractères.')]
	private ?string $content = null;

	#[ORM\Column]
	private \DateTimeImmutable $createdAt;

	#[ORM\Column(nullable: true)]
	private ?\DateTimeImmutable $updatedAt = null;

	#[ORM\ManyToOne(inversedBy: 'comments')]
	#[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
	private ?User $author = null;

	#[ORM\ManyToOne(inversedBy: 'comments')]
	#[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
	private ?Thematic $thematic = null;

	/**
	 * @var Collection<int, CommentUpvote>
	 */
	#[ORM\OneToMany(targetEntity: CommentUpvote::class, mappedBy: 'comment', cascade: ['remove'], orphanRemoval: true)]
	private Collection $upvotes;

	public function __construct()
	{
		$this->createdAt = new \DateTimeImmutable();
		$this->upvotes = new ArrayCollection();
	}

	public function getId(): ?int
	{
		return $this->id;
	}

	public function getContent(): ?string
	{
		return $this->content;
	}

	public function setContent(?string $content): static
	{
		$this->content = $content !== null ? trim($content) : null;

		return $this;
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

	public function getAuthor(): ?User
	{
		return $this->author;
	}

	public function setAuthor(?User $author): static
	{
		$this->author = $author;

		return $this;
	}

	public function getThematic(): ?Thematic
	{
		return $this->thematic;
	}

	public function setThematic(?Thematic $thematic): static
	{
		$this->thematic = $thematic;

		return $this;
	}

	/**
	 * @return Collection<int, CommentUpvote>
	 */
	public function getUpvotes(): Collection
	{
		return $this->upvotes;
	}

	public function getUpvotesCount(): int
	{
		return $this->upvotes->count();
	}
}
