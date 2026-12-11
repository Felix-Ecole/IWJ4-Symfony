<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\VoteOptionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: VoteOptionRepository::class)]
#[ORM\Table(name: 'vote_option')]
class VoteOption
{
	#[ORM\Id]
	#[ORM\GeneratedValue]
	#[ORM\Column]
	private ?int $id = null;

	#[ORM\Column(length: 255)]
	#[Assert\NotBlank(message: "Le libellé de l'option ne peut pas être vide.")]
	#[Assert\Length(max: 255)]
	private ?string $label = null;

	#[ORM\ManyToOne(inversedBy: 'voteOptions')]
	#[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
	private ?Thematic $thematic = null;

	/**
	 * @var Collection<int, PollVote>
	 */
	#[ORM\OneToMany(targetEntity: PollVote::class, mappedBy: 'voteOption', cascade: ['remove'], orphanRemoval: true)]
	private Collection $votes;

	public function __construct(?string $label = null)
	{
		$this->label = $label;
		$this->votes = new ArrayCollection();
	}

	public function getId(): ?int
	{
		return $this->id;
	}

	public function getLabel(): ?string
	{
		return $this->label;
	}

	public function setLabel(?string $label): static
	{
		$this->label = $label !== null ? trim($label) : null;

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
	 * @return Collection<int, PollVote>
	 */
	public function getVotes(): Collection
	{
		return $this->votes;
	}
}
