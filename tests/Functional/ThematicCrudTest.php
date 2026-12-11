<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Thematic;
use App\Entity\User;
use App\Entity\VoteOption;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class ThematicCrudTest extends WebTestCase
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

	private function createTempPng(): string
	{
		$path = sys_get_temp_dir() . '/agoravote_test_' . bin2hex(random_bytes(4)) . '.png';
		$img = imagecreatetruecolor(20, 20);
		$color = imagecolorallocate($img, 79, 70, 229);
		imagefill($img, 0, 0, $color);
		imagepng($img, $path);
		imagedestroy($img);

		return $path;
	}

	public function testCreateThematicWithValidPngUploadStartsInValidation(): void
	{
		$client = static::createClient();
		/** @var EntityManagerInterface $em */
		$em = static::getContainer()->get(EntityManagerInterface::class);
		$author = $this->createUser($em, 'author.upload@exemple.fr');

		$client->loginUser($author);
		$crawler = $client->request('GET', '/thematiques/nouvelle');
		self::assertResponseIsSuccessful();

		$tmpPng = $this->createTempPng();

		$form = $crawler->selectButton('Soumettre la thématique')->form();
		$form['thematic[title]'] = 'Aménagement des pistes cyclables nord';
		$form['thematic[description]'] = 'Proposition citoyenne pour sécuriser la traversée cyclable entre la gare et le parc.';
		$form['thematic[imageFile]']->upload($tmpPng);
		$form['thematic[voteOptions][0][label]'] = 'Piste bidirectionnelle protégée';
		$form['thematic[voteOptions][1][label]'] = 'Zone 30 apaisée';
		$form['thematic[voteOptions][2][label]'] = 'Statu quo';

		$client->submit($form);
		self::assertResponseRedirects();
		$client->followRedirect();
		self::assertResponseIsSuccessful();

		$thematic = $em->getRepository(Thematic::class)->findOneBy(['title' => 'Aménagement des pistes cyclables nord']);
		self::assertNotNull($thematic);
		self::assertSame(Thematic::STATUS_VALIDATION, $thematic->getStatus());
		self::assertCount(3, $thematic->getVoteOptions());
		self::assertNotNull($thematic->getImageFilename());
		self::assertStringEndsWith('.png', $thematic->getImageFilename());

		// Nettoyage du fichier uploadé en test
		$uploadPath = static::getContainer()->getParameter('thematics_images_directory') . '/' . $thematic->getImageFilename();
		if (is_file($uploadPath)) {
			@unlink($uploadPath);
		}
		@unlink($tmpPng);
	}

	public function testUploadRejectsInvalidMimeType(): void
	{
		$client = static::createClient();
		/** @var EntityManagerInterface $em */
		$em = static::getContainer()->get(EntityManagerInterface::class);
		$author = $this->createUser($em, 'author.badmime@exemple.fr');

		$client->loginUser($author);
		$crawler = $client->request('GET', '/thematiques/nouvelle');

		$badFile = sys_get_temp_dir() . '/fake_script_' . bin2hex(random_bytes(4)) . '.txt';
		file_put_contents($badFile, '<?php echo "not an image";');

		$form = $crawler->selectButton('Soumettre la thématique')->form();
		$form['thematic[title]'] = 'Thématique avec fichier invalide';
		$form['thematic[description]'] = 'Description suffisamment longue pour passer la validation de longueur.';
		$form['thematic[imageFile]']->upload($badFile);
		$form['thematic[voteOptions][0][label]'] = 'Option A';
		$form['thematic[voteOptions][1][label]'] = 'Option B';

		$client->submit($form);
		self::assertResponseStatusCodeSame(422);
		self::assertSelectorTextContains('body', 'PNG ou JPG');
		@unlink($badFile);
	}

	public function testUploadRejectsOversizedFile(): void
	{
		$client = static::createClient();
		/** @var EntityManagerInterface $em */
		$em = static::getContainer()->get(EntityManagerInterface::class);
		$author = $this->createUser($em, 'author.bigfile@exemple.fr');

		$client->loginUser($author);
		$crawler = $client->request('GET', '/thematiques/nouvelle');

		$bigPng = $this->createTempPng();
		// Gonfle le fichier PNG au-delà de 5 Mo (5,2 Mo)
		file_put_contents($bigPng, str_repeat("\0", 5_300_000), FILE_APPEND);

		$form = $crawler->selectButton('Soumettre la thématique')->form();
		$form['thematic[title]'] = 'Thématique avec image trop lourde';
		$form['thematic[description]'] = 'Description suffisamment longue pour passer la validation de longueur.';
		$form['thematic[imageFile]']->upload($bigPng);
		$form['thematic[voteOptions][0][label]'] = 'Option A';
		$form['thematic[voteOptions][1][label]'] = 'Option B';

		$client->submit($form);
		self::assertResponseStatusCodeSame(422);
		self::assertSelectorTextContains('body', '5 Mo');
		@unlink($bigPng);
	}

	public function testVoterRestrictsEditAndDeleteToAuthorOrAdmin(): void
	{
		$client = static::createClient();
		/** @var EntityManagerInterface $em */
		$em = static::getContainer()->get(EntityManagerInterface::class);

		$author = $this->createUser($em, 'owner@exemple.fr');
		$otherUser = $this->createUser($em, 'intruder@exemple.fr');
		$admin = $this->createUser($em, 'admin.voter@exemple.fr', ['ROLE_ADMIN']);

		$thematic = (new Thematic())
			->setTitle('Rénovation des terrains de sport')
			->setDescription('Proposition dédiée à la modernisation des terrains de proximité et vestiaires municipaux.')
			->setAuthor($author)
			->addVoteOption(new VoteOption('Rénovation complète'))
			->addVoteOption(new VoteOption('Éclairage LED seul'));

		$em->persist($thematic);
		$em->flush();

		// Un autre utilisateur ne peut ni modifier ni supprimer
		$client->loginUser($otherUser);
		$client->request('GET', '/thematiques/' . $thematic->getId() . '/modifier');
		self::assertResponseStatusCodeSame(403);

		// L'auteur peut modifier
		$client->loginUser($author);
		$crawler = $client->request('GET', '/thematiques/' . $thematic->getId() . '/modifier');
		self::assertResponseIsSuccessful();

		$form = $crawler->selectButton('Enregistrer les modifications')->form();
		$form['thematic[title]'] = 'Rénovation des terrains sportifs municipaux';
		$client->submit($form);
		self::assertResponseRedirects('/thematiques/' . $thematic->getId());

		// L'administrateur peut supprimer via le bouton CSRF
		$client->loginUser($admin);
		$crawler = $client->request('GET', '/thematiques/' . $thematic->getId());
		self::assertResponseIsSuccessful();
		$deleteForm = $crawler->selectButton('Supprimer')->form();
		$client->submit($deleteForm);
		self::assertResponseRedirects('/');

		$em->clear();
		self::assertNull($em->getRepository(Thematic::class)->find($thematic->getId()));
	}
}
