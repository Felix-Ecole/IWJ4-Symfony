<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Thematic;
use App\Entity\User;
use App\Entity\VoteOption;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AdminDashboardTest extends WebTestCase
{
	private function createUser(EntityManagerInterface $em, string $email, array $roles = ['ROLE_USER']): User
	{
		/** @var UserPasswordHasherInterface $hasher */
		$hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
		$user = (new User())->setEmail($email)->setRoles($roles);
		$user->setPassword($hasher->hashPassword($user, 'Password123!'));
		$em->persist($user);
		$em->flush();

		return $user;
	}

	public function testAdminCanManageRolesAndModerateThematics(): void
	{
		$client = static::createClient();
		/** @var EntityManagerInterface $em */
		$em = static::getContainer()->get(EntityManagerInterface::class);

		$admin = $this->createUser($em, 'super.admin@agoravote.fr', ['ROLE_ADMIN']);
		$citizen = $this->createUser($em, 'citizen.promote@exemple.fr');

		$thematic = (new Thematic())
			->setTitle('Composteurs collectifs en centre-ville')
			->setDescription('Déploiement de bornes de compostage partagées dans chaque quartier résidentiel.')
			->setAuthor($citizen)
			->addVoteOption(new VoteOption('Déploiement immédiat'))
			->addVoteOption(new VoteOption('Phase pilote'));

		$em->persist($thematic);
		$em->flush();

		$client->loginUser($admin);
		$crawler = $client->request('GET', '/admin');
		self::assertResponseIsSuccessful();
		self::assertSelectorTextContains('h1', 'Administration');

		// 1) Promouvoir citizen -> ROLE_ADMIN
		$promoteForm = $crawler->selectButton('Promouvoir Admin')->form();
		$client->submit($promoteForm);
		self::assertResponseRedirects('/admin');

		$em->clear();
		$promoted = $em->getRepository(User::class)->find($citizen->getId());
		self::assertNotNull($promoted);
		self::assertTrue($promoted->isAdmin());

		// 2) Rétrograder citizen -> ROLE_USER
		$crawler = $client->followRedirect();
		$demoteForm = $crawler->selectButton('Rétrograder')->form();
		$client->submit($demoteForm);
		self::assertResponseRedirects('/admin');

		$em->clear();
		$demoted = $em->getRepository(User::class)->find($citizen->getId());
		self::assertNotNull($demoted);
		self::assertFalse($demoted->isAdmin());

		// 3) Valider la thématique (validation -> open)
		$crawler = $client->followRedirect();
		$validateForm = $crawler->selectButton('Valider')->form();
		$client->submit($validateForm);
		self::assertResponseRedirects('/admin');

		$em->clear();
		$validated = $em->getRepository(Thematic::class)->find($thematic->getId());
		self::assertNotNull($validated);
		self::assertSame(Thematic::STATUS_OPEN, $validated->getStatus());

		// 4) Supprimer la thématique depuis l'admin
		$crawler = $client->followRedirect();
		$deleteForm = $crawler->selectButton('Supprimer')->form();
		$client->submit($deleteForm);
		self::assertResponseRedirects('/admin');

		$em->clear();
		self::assertNull($em->getRepository(Thematic::class)->find($thematic->getId()));
	}
}
