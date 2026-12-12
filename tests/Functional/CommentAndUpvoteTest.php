<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Comment;
use App\Entity\Thematic;
use App\Entity\User;
use App\Entity\VoteOption;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class CommentAndUpvoteTest extends WebTestCase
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

	public function testCommentCrudVoterAndUniqueUpvoteToggle(): void
	{
		$client = static::createClient();
		/** @var EntityManagerInterface $em */
		$em = static::getContainer()->get(EntityManagerInterface::class);

		$author = $this->createUser($em, 'comment.author@exemple.fr');
		$otherUser = $this->createUser($em, 'comment.other@exemple.fr');
		$admin = $this->createUser($em, 'comment.admin@exemple.fr', ['ROLE_ADMIN']);

		$thematic = (new Thematic())
			->setTitle('Horaires des médiathèques le dimanche')
			->setDescription('Débat citoyen sur les plages horaires souhaitées pour l\'ouverture dominicale.')
			->setStatus(Thematic::STATUS_OPEN)
			->setAuthor($author)
			->addVoteOption(new VoteOption('10h - 18h'))
			->addVoteOption(new VoteOption('13h - 19h'));

		$em->persist($thematic);
		$em->flush();

		// 1) Création d'un commentaire par l'auteur
		$client->loginUser($author);
		$crawler = $client->request('GET', '/thematiques/' . $thematic->getId());
		self::assertResponseIsSuccessful();

		$form = $crawler->selectButton('Publier')->form([
			'comment[content]' => 'Une ouverture de 10h à 18h conviendrait très bien aux familles et étudiants.',
		]);
		$client->submit($form);
		self::assertResponseRedirects('/thematiques/' . $thematic->getId());

		$em->clear();
		$comment = $em->getRepository(Comment::class)->findOneBy(['thematic' => $thematic->getId()]);
		self::assertNotNull($comment);

		// 2) Upvote par otherUser -> compteur passe à 1, puis second clic -> toggle à 0 (unicité)
		$client->loginUser($otherUser);
		$crawler = $client->request('GET', '/thematiques/' . $thematic->getId());
		$upvoteForm = $crawler->filter('#comment-' . $comment->getId() . ' button.upvote-btn')->form();
		$client->submit($upvoteForm);
		self::assertResponseRedirects('/thematiques/' . $thematic->getId());

		$crawler = $client->followRedirect();
		self::assertSelectorTextContains('#comment-' . $comment->getId() . ' .upvote-count', '1');

		$upvoteForm = $crawler->filter('#comment-' . $comment->getId() . ' button.upvote-btn')->form();
		$client->submit($upvoteForm);
		self::assertResponseRedirects('/thematiques/' . $thematic->getId());

		$crawler = $client->followRedirect();
		self::assertSelectorTextContains('#comment-' . $comment->getId() . ' .upvote-count', '0');

		// 3) Voter : otherUser ne peut pas modifier le commentaire d'author
		$client->request('GET', '/commentaires/' . $comment->getId() . '/modifier');
		self::assertResponseStatusCodeSame(403);

		// 4) L'auteur peut modifier son commentaire
		$client->loginUser($author);
		$crawler = $client->request('GET', '/commentaires/' . $comment->getId() . '/modifier');
		self::assertResponseIsSuccessful();

		$editForm = $crawler->selectButton('Enregistrer')->form([
			'comment[content]' => 'Une ouverture de 10h à 18h est idéale pour les révisions.',
		]);
		$client->submit($editForm);
		self::assertResponseRedirects('/thematiques/' . $thematic->getId());

		// 5) L'admin peut supprimer le commentaire
		$client->loginUser($admin);
		$crawler = $client->request('GET', '/thematiques/' . $thematic->getId());
		$deleteForm = $crawler->filter('#comment-' . $comment->getId())->selectButton('Supprimer')->form();
		$client->submit($deleteForm);
		self::assertResponseRedirects('/thematiques/' . $thematic->getId());

		$em->clear();
		self::assertNull($em->getRepository(Comment::class)->find($comment->getId()));
	}
}
