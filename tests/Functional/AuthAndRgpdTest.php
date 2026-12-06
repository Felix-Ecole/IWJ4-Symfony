<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AuthAndRgpdTest extends WebTestCase
{
	public function testLegalRgpdPageIsAccessible(): void
	{
		$client = static::createClient();
		$client->request('GET', '/mentions-legales');

		self::assertResponseIsSuccessful();
		self::assertSelectorTextContains('h1', 'Mentions légales & Confidentialité (RGPD)');
	}

	public function testRegistrationFailsWithoutRgpdConsent(): void
	{
		$client = static::createClient();
		$crawler = $client->request('GET', '/inscription');
		self::assertResponseIsSuccessful();

		$form = $crawler->selectButton("S'inscrire")->form([
			'registration_form[email]' => 'no-rgpd@exemple.fr',
			'registration_form[plainPassword]' => 'MotDePasseSolide123!',
		]);
		$form['registration_form[agreeTerms]']->untick();

		$client->submit($form);

		self::assertResponseStatusCodeSame(422);
		self::assertSelectorTextContains('body', 'politique de confidentialité');

		/** @var EntityManagerInterface $em */
		$em = static::getContainer()->get(EntityManagerInterface::class);
		self::assertNull($em->getRepository(User::class)->findOneBy(['email' => 'no-rgpd@exemple.fr']));
	}

	public function testRegistrationFailsWithShortPassword(): void
	{
		$client = static::createClient();
		$crawler = $client->request('GET', '/inscription');
		self::assertResponseIsSuccessful();

		$form = $crawler->selectButton("S'inscrire")->form([
			'registration_form[email]' => 'short-pwd@exemple.fr',
			'registration_form[plainPassword]' => '1234567',
		]);
		$form['registration_form[agreeTerms]']->tick();

		$client->submit($form);

		self::assertResponseStatusCodeSame(422);
		self::assertSelectorTextContains('body', 'au moins 8 caractères');

		/** @var EntityManagerInterface $em */
		$em = static::getContainer()->get(EntityManagerInterface::class);
		self::assertNull($em->getRepository(User::class)->findOneBy(['email' => 'short-pwd@exemple.fr']));
	}

	public function testRegistrationSucceedsAndUserCanLogin(): void
	{
		$client = static::createClient();
		$crawler = $client->request('GET', '/inscription');
		self::assertResponseIsSuccessful();

		$form = $crawler->selectButton("S'inscrire")->form([
			'registration_form[email]' => 'citoyen.valide@exemple.fr',
			'registration_form[plainPassword]' => 'MotDePasseSolide123!',
		]);
		$form['registration_form[agreeTerms]']->tick();

		$client->submit($form);
		self::assertResponseRedirects('/connexion');

		/** @var EntityManagerInterface $em */
		$em = static::getContainer()->get(EntityManagerInterface::class);
		$user = $em->getRepository(User::class)->findOneBy(['email' => 'citoyen.valide@exemple.fr']);
		self::assertNotNull($user);
		self::assertContains('ROLE_USER', $user->getRoles());
		self::assertNotSame('MotDePasseSolide123!', $user->getPassword());

		// Connexion avec les identifiants créés
		$crawler = $client->request('GET', '/connexion');
		self::assertResponseIsSuccessful();

		$loginForm = $crawler->selectButton('Se connecter')->form([
			'_username' => 'citoyen.valide@exemple.fr',
			'_password' => 'MotDePasseSolide123!',
		]);
		$client->submit($loginForm);
		self::assertResponseRedirects('/');
		$client->followRedirect();
		self::assertSelectorTextContains('header', 'Déconnexion');
	}

	public function testRoleUserReceives403OnAdminRoute(): void
	{
		$client = static::createClient();
		$container = static::getContainer();

		/** @var EntityManagerInterface $em */
		$em = $container->get(EntityManagerInterface::class);
		/** @var UserPasswordHasherInterface $hasher */
		$hasher = $container->get(UserPasswordHasherInterface::class);

		$user = (new User())->setEmail('simple.user@exemple.fr');
		$user->setPassword($hasher->hashPassword($user, 'Password123!'));
		$em->persist($user);
		$em->flush();

		$client->loginUser($user);
		$client->request('GET', '/admin');

		self::assertResponseStatusCodeSame(403);
	}
}
