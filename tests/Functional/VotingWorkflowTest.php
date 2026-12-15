<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Thematic;
use App\Entity\User;
use App\Entity\ValidationVote;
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

	public function testExpiredValidationWithNonPositiveRatioClosesAndBlocksVote(): void
	{
		$client = static::createClient();
		/** @var EntityManagerInterface $em */
		$em = static::getContainer()->get(EntityManagerInterface::class);

		$author = $this->createUser($em, 'author.reject@exemple.fr');
		$upVoter = $this->createUser($em, 'up.reject@exemple.fr');
		$downVoter = $this->createUser($em, 'down.reject@exemple.fr');
		$lateVoter = $this->createUser($em, 'late.reject@exemple.fr');

		$thematic = (new Thematic())
			->setTitle('Extension payante du stationnement nocturne')
			->setDescription('Proposition soumise à validation communautaire destinée à être rejetée à égalité de voix.')
			->setAuthor($author)
			->addVoteOption(new VoteOption('Oui'))
			->addVoteOption(new VoteOption('Non'));

		$em->persist($thematic);
		$em->persist(new ValidationVote($upVoter, $thematic, true));
		$em->persist(new ValidationVote($downVoter, $thematic, false));
		$em->flush();

		// Récupère le formulaire de validation avant l'échéance
		$client->loginUser($lateVoter);
		$crawler = $client->request('GET', '/thematiques/' . $thematic->getId());
		self::assertResponseIsSuccessful();
		$token = $crawler->filter('form[action$="/validation-vote"] input[name="_token"]')->attr('value');

		// Fait expirer la période de validation (1 UP <= 1 DOWN -> clôture)
		/** @var EntityManagerInterface $em */
		$em = static::getContainer()->get(EntityManagerInterface::class);
		$managed = $em->getRepository(Thematic::class)->find($thematic->getId());
		self::assertNotNull($managed);
		$managed->setValidationEndsAt(new \DateTimeImmutable('-1 hour'));
		$em->flush();

		// Un vote POST direct après expiration doit déclencher la clôture et être bloqué
		$client->request('POST', '/thematiques/' . $thematic->getId() . '/validation-vote', [
			'_token' => $token,
			'direction' => 'up',
		]);
		self::assertResponseRedirects('/thematiques/' . $thematic->getId());

		/** @var EntityManagerInterface $em */
		$em = static::getContainer()->get(EntityManagerInterface::class);
		$em->clear();
		$closed = $em->getRepository(Thematic::class)->find($thematic->getId());
		self::assertNotNull($closed);
		self::assertSame(Thematic::STATUS_CLOSED, $closed->getStatus());
		self::assertSame(1, $closed->getUpVotesCount());
		self::assertSame(1, $closed->getDownVotesCount());
	}

	public function testExpiredOpenPollClosesBlocksVoteAndAppearsInClosedFilter(): void
	{
		$client = static::createClient();
		/** @var EntityManagerInterface $em */
		$em = static::getContainer()->get(EntityManagerInterface::class);

		$author = $this->createUser($em, 'author.closepoll@exemple.fr');
		$lateVoter = $this->createUser($em, 'late.poll@exemple.fr');

		$opt1 = new VoteOption('Maintien des horaires actuels');
		$opt2 = new VoteOption('Extension en soirée');

		$thematic = (new Thematic())
			->setTitle('Horaires des piscines municipales en été')
			->setDescription('Scrutin ouvert dont la date de clôture va expirer avant la soumission d\'un vote tardif.')
			->setStatus(Thematic::STATUS_OPEN)
			->setVotingEndsAt(new \DateTimeImmutable('+2 days'))
			->setAuthor($author)
			->addVoteOption($opt1)
			->addVoteOption($opt2);

		$batchThematic = (new Thematic())
			->setTitle('Réaménagement de la place du marché')
			->setDescription('Second scrutin ouvert déjà expiré pour vérifier la clôture en lot via evaluateAllExpired.')
			->setStatus(Thematic::STATUS_OPEN)
			->setVotingEndsAt(new \DateTimeImmutable('-2 hours'))
			->setAuthor($author)
			->addVoteOption(new VoteOption('Piétonnisation'))
			->addVoteOption(new VoteOption('Halle couverte'));

		$em->persist($thematic);
		$em->persist($batchThematic);
		$em->flush();

		// Récupère le jeton CSRF du scrutin tant qu'il est ouvert
		$client->loginUser($lateVoter);
		$crawler = $client->request('GET', '/thematiques/' . $thematic->getId());
		self::assertResponseIsSuccessful();
		$token = $crawler->filter('#poll-form input[name="_token"]')->attr('value');

		// Fait expirer le scrutin avant le POST
		/** @var EntityManagerInterface $em */
		$em = static::getContainer()->get(EntityManagerInterface::class);
		$managed = $em->getRepository(Thematic::class)->find($thematic->getId());
		self::assertNotNull($managed);
		$managed->setVotingEndsAt(new \DateTimeImmutable('-1 hour'));
		$em->flush();

		$client->request('POST', '/thematiques/' . $thematic->getId() . '/vote', [
			'_token' => $token,
			'options' => [(string) $opt1->getId()],
		]);
		self::assertResponseRedirects('/thematiques/' . $thematic->getId());

		/** @var EntityManagerInterface $em */
		$em = static::getContainer()->get(EntityManagerInterface::class);
		$em->clear();
		$closed = $em->getRepository(Thematic::class)->find($thematic->getId());
		self::assertNotNull($closed);
		self::assertSame(Thematic::STATUS_CLOSED, $closed->getStatus());
		self::assertSame(0, $closed->getTotalPollVotesCount());

		// Vérifie la clôture en lot via evaluateAllExpired() et le filtre ?status=closed
		/** @var ThematicValidationService $validationService */
		$validationService = static::getContainer()->get(ThematicValidationService::class);
		self::assertSame(1, $validationService->evaluateAllExpired());

		$em->clear();
		$batchClosed = $em->getRepository(Thematic::class)->find($batchThematic->getId());
		self::assertNotNull($batchClosed);
		self::assertSame(Thematic::STATUS_CLOSED, $batchClosed->getStatus());

		$client->request('GET', '/?status=closed');
		self::assertResponseIsSuccessful();
		self::assertSelectorTextContains('#themes-grid', 'Horaires des piscines municipales en été');
		self::assertSelectorTextContains('#themes-grid', 'Réaménagement de la place du marché');
	}
}
