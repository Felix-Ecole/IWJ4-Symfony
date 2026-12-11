<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'app_user')]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', fields: ['email'])]
#[UniqueEntity(fields: ['email'], message: 'Un compte existe déjà avec cette adresse e-mail.')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
	#[ORM\Id]
	#[ORM\GeneratedValue]
	#[ORM\Column]
	private ?int $id = null;

	#[ORM\Column(length: 180)]
	#[Assert\NotBlank(message: 'Veuillez saisir une adresse e-mail.')]
	#[Assert\Email(message: 'Veuillez saisir une adresse e-mail valide.')]
	private ?string $email = null;

	#[ORM\Column(length: 100, nullable: true)]
	private ?string $displayName = null;

	/**
	 * @var list<string>
	 */
	#[ORM\Column]
	private array $roles = [];

	#[ORM\Column]
	private ?string $password = null;

	#[ORM\Column]
	private \DateTimeImmutable $rgpdAcceptedAt;

	#[ORM\Column]
	private \DateTimeImmutable $createdAt;

	/**
	 * @var Collection<int, Thematic>
	 */
	#[ORM\OneToMany(targetEntity: Thematic::class, mappedBy: 'author', orphanRemoval: true)]
	private Collection $thematics;

	/**
	 * @var Collection<int, Comment>
	 */
	#[ORM\OneToMany(targetEntity: Comment::class, mappedBy: 'author', orphanRemoval: true)]
	private Collection $comments;

	public function __construct()
	{
		$now = new \DateTimeImmutable();
		$this->createdAt = $now;
		$this->rgpdAcceptedAt = $now;
		$this->thematics = new ArrayCollection();
		$this->comments = new ArrayCollection();
	}

	public function getId(): ?int
	{
		return $this->id;
	}

	public function getEmail(): ?string
	{
		return $this->email;
	}

	public function setEmail(string $email): static
	{
		$this->email = mb_strtolower(trim($email));

		return $this;
	}

	public function getDisplayName(): string
	{
		if ($this->displayName !== null && trim($this->displayName) !== '') {
			return $this->displayName;
		}

		$localPart = explode('@', (string) $this->email)[0] ?? 'Citoyen';
		$parts = preg_split('/[._-]+/', $localPart) ?: [$localPart];
		$formatted = array_map(static fn (string $part): string => mb_convert_case($part, MB_CASE_TITLE, 'UTF-8'), array_filter($parts));

		return $formatted !== [] ? implode(' ', $formatted) : 'Citoyen';
	}

	public function setDisplayName(?string $displayName): static
	{
		$this->displayName = $displayName !== null ? trim($displayName) : null;

		return $this;
	}

	public function getUserIdentifier(): string
	{
		return (string) $this->email;
	}

	/**
	 * @return list<string>
	 */
	public function getRoles(): array
	{
		$roles = $this->roles;
		$roles[] = 'ROLE_USER';

		return array_values(array_unique($roles));
	}

	/**
	 * @param list<string> $roles
	 */
	public function setRoles(array $roles): static
	{
		$this->roles = array_values(array_unique($roles));

		return $this;
	}

	public function isAdmin(): bool
	{
		return in_array('ROLE_ADMIN', $this->getRoles(), true);
	}

	public function getPassword(): ?string
	{
		return $this->password;
	}

	public function setPassword(string $password): static
	{
		$this->password = $password;

		return $this;
	}

	public function eraseCredentials(): void
	{
	}

	public function getRgpdAcceptedAt(): \DateTimeImmutable
	{
		return $this->rgpdAcceptedAt;
	}

	public function setRgpdAcceptedAt(\DateTimeImmutable $rgpdAcceptedAt): static
	{
		$this->rgpdAcceptedAt = $rgpdAcceptedAt;

		return $this;
	}

	public function getCreatedAt(): \DateTimeImmutable
	{
		return $this->createdAt;
	}

	/**
	 * @return Collection<int, Thematic>
	 */
	public function getThematics(): Collection
	{
		return $this->thematics;
	}

	/**
	 * @return Collection<int, Comment>
	 */
	public function getComments(): Collection
	{
		return $this->comments;
	}
}
