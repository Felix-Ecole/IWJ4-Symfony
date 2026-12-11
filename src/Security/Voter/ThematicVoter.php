<?php

declare(strict_types=1);

namespace App\Security\Voter;

use App\Entity\Thematic;
use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, Thematic>
 */
class ThematicVoter extends Voter
{
	public const EDIT = 'THEMATIC_EDIT';
	public const DELETE = 'THEMATIC_DELETE';

	public function __construct(
		private readonly Security $security,
	) {
	}

	protected function supports(string $attribute, mixed $subject): bool
	{
		return in_array($attribute, [self::EDIT, self::DELETE], true)
			&& $subject instanceof Thematic;
	}

	protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
	{
		$user = $token->getUser();
		if (!$user instanceof User) {
			return false;
		}

		if ($this->security->isGranted('ROLE_ADMIN')) {
			return true;
		}

		return $subject->getAuthor()?->getId() === $user->getId();
	}
}
