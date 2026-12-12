<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Thematic;
use App\Entity\User;
use App\Entity\VoteOption;
use App\Service\ThematicValidationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class VotingWorkflowTest extends WebTestCase
{
	private function createUser(EntityManagerInterface $em, string $email): User
	{
		/** @var UserPasswordHasherInterface $hasher */
		$hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
		$user = (new User())->setEmail($email);
		$user->setPassword($hasher->hashPassword($user, 'Password123!'));
		$em->persist($user);
		$em->flush();

		return $user;
	}

	public function testCommunityValidationUpDownAndTransitionToOpen(): void
	{
		$client = static::createClient();
		/** @var EntityManagerInterface $em */
		$em = static::getContainer()->get(EntityManagerInterface::class);

		$author = $this->createUser($em, 'author.val@exemple.fr');
		$voter1 = $this->createUser($em, 'voter1@exemple.fr');
		$voter2 = $this->createUser($em, 'voter2@exemple.fr');
		$voter3 = $this->createUser($em, 'voter3@exemple.fr');

		$thematic = (new Thematic())
			->setTitle('Création de jardins partagés de quartier')
			->setDescription('Proposition citoyenne visant à réserver des parcelles potagères dans les parcs municipaux.')
			->setAuthor($author)
			->addVoteOption(new VoteOption('Parc Nord'))
			->addVoteOption(new VoteOption('Parc Sud'));

		$em->persist($thematic);
		$em->flush();

		// Voter 1 vote UP
		$client->loginUser($voter1);
		$crawler = $client->request('GET', '/thematiques/' . $thematic->getId());
		self::assertResponseIsSuccessful();
		$client->submit($crawler->selectButton('Voter UP (0)')->form());
		self::assertResponseRedirects('/thematiques/' . $thematic->getId());

		// Voter 2 vote UP
		$client->loginUser($voter2);
		$crawler = $client->request('GET', '/thematiques/' . $thematic->getId());
		$client->submit($crawler->selectButton('Voter UP (1)')->form());
		self::assertResponseRedirects('/thematiques/' . $thematic->getId());

		// Voter 3 vote DOWN
		$client->loginUser($voter3);
		$crawler = $client->request('GET', '/thematiques/' . $thematic->getId());
		$client->submit($crawler->selectButton('Voter DOWN (0)')->form());
		self::assertResponseRedirects('/thematiques/' . $thematic->getId());

		/** @var EntityManagerInterface $em */
		$em = static::getContainer()->get(EntityManagerInterface::class);
		$em->clear();
		$reloaded = $em->getRepository(Thematic::class)->find($thematic->getId());
		self::assertNotNull($reloaded);
		self::assertSame(2, $reloaded->getUpVotesCount());
		self::assertSame(1, $reloaded->getDownVotesCount());
		self::assertSame(Thematic::STATUS_VALIDATION, $reloaded->getStatus());

		// Simulation de la fin de la semaine de validation (ratio positif 2 UP > 1 DOWN -> passage à open)
		$reloaded->setValidationEndsAt(new \DateTimeImmutable('-1 hour'));
		$em->flush();

		/** @var ThematicValidationService $validationService */
		$validationService = static::getContainer()->get(ThematicValidationService::class);
		$updatedCount = $validationService->evaluateAllExpired();
		self::assertSame(1, $updatedCount);

		$em->clear();
		$opened = $em->getRepository(Thematic::class)->find($thematic->getId());
		self::assertNotNull($opened);
		self::assertSame(Thematic::STATUS_OPEN, $opened->getStatus());
		self::assertNotNull($opened->getVotingEndsAt());
	}

	public function testMultiChoiceVotingAndVoteModification(): void
	{
		$client = static::createClient();
		/** @var EntityManagerInterface $em */
		$em = static::getContainer()->get(EntityManagerInterface::class);

		$author = $this->createUser($em, 'author.poll@exemple.fr');
		$voter = $this->createUser($em, 'citizen.poll@exemple.fr');

		$opt1 = new VoteOption('Pistes séparées par bordure');
		$opt2 = new VoteOption('Zone de rencontre 20 km/h');
		$opt3 = new VoteOption('Consignes vélo sécurisées');

		$thematic = (new Thematic())
			->setTitle('Plan vélo centre-ville')
			->setDescription('Choisissez les mesures prioritaires à déployer dans le centre-ville cette année.')
			->setStatus(Thematic::STATUS_OPEN)
			->setVotingEndsAt(new \DateTimeImmutable('+15 days'))
			->setAuthor($author)
			->addVoteOption($opt1)
			->addVoteOption($opt2)
			->addVoteOption($opt3);

		$em->persist($thematic);
		$em->flush();

		$client->loginUser($voter);
		$crawler = $client->request('GET', '/thematiques/' . $thematic->getId());
		self::assertResponseIsSuccessful();

		// Vote initial : sélection multiple (opt1 + opt2)
		$token = $crawler->filter('#poll-form input[name="_token"]')->attr('value');
		$client->request('POST', '/thematiques/' . $thematic->getId() . '/vote', [
			'_token' => $token,
			'options' => [(string) $opt1->getId(), (string) $opt2->getId()],
		]);
		self::assertResponseRedirects('/thematiques/' . $thematic->getId());

		$crawler = $client->followRedirect();
		self::assertSelectorTextContains('#poll-form', 'Modifier mon vote');
		self::assertSelectorTextContains('#poll-form', '50%');

		// Modification du vote : uniquement opt3 -> 100% pour opt3, 0% pour opt1 et opt2
		$token = $crawler->filter('#poll-form input[name="_token"]')->attr('value');
		$client->request('POST', '/thematiques/' . $thematic->getId() . '/vote', [
			'_token' => $token,
			'options' => [(string) $opt3->getId()],
		]);
		self::assertResponseRedirects('/thematiques/' . $thematic->getId());

		$crawler = $client->followRedirect();
		self::assertSelectorTextContains('#poll-form', '100%');
		self::assertSelectorTextContains('#vote-heading ~ p, section[aria-labelledby="vote-heading"]', '1 participant a déjà voté');
	}
}
