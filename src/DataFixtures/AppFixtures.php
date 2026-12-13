<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Comment;
use App\Entity\CommentUpvote;
use App\Entity\PollVote;
use App\Entity\Thematic;
use App\Entity\User;
use App\Entity\ValidationVote;
use App\Entity\VoteOption;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
	public function __construct(
		private readonly UserPasswordHasherInterface $passwordHasher,
	) {
	}

	public function load(ObjectManager $manager): void
	{
		$adminClaire = $this->createUser($manager, 'claire.dupont@agoravote.fr', 'Claire Dupont', ['ROLE_ADMIN'], 'Admin123!');
		$adminAmina = $this->createUser($manager, 'amina.benali@mairie-lyon.fr', 'Amina Benali', ['ROLE_ADMIN'], 'Admin123!');
		$claireMoreau = $this->createUser($manager, 'claire.moreau@citoyen.fr', 'Claire Moreau', ['ROLE_USER'], 'Citoyen123!');
		$thomasLefevre = $this->createUser($manager, 'thomas.lefevre@citoyen.fr', 'Thomas Lefèvre', ['ROLE_USER'], 'Citoyen123!');
		$nadiaBenali = $this->createUser($manager, 'nadia.benali@citoyen.fr', 'Nadia Benali', ['ROLE_USER'], 'Citoyen123!');
		$lucasBernard = $this->createUser($manager, 'lucas.bernard@collectif-vert.org', 'Lucas Bernard', ['ROLE_USER'], 'Citoyen123!');

		$allUsers = [$adminClaire, $adminAmina, $claireMoreau, $thomasLefevre, $nadiaBenali, $lucasBernard];

		// 1. Plan Vélo (open)
		$velo = $this->createThematic(
			$manager,
			'Plan Vélo Métropolitain 2026 : axes prioritaires',
			"Dans le cadre du plan de mobilité douce 2026-2030, la municipalité soumet au vote citoyen les modalités de réaménagement des axes cyclables du coeur de ville. L'objectif est de sécuriser les déplacements quotidiens, de réduire les conflits d'usage avec les piétons et les transports en commun, et d'améliorer le maillage vers les pôles scolaires et commerciaux.",
			'/images/demo/velo.svg',
			Thematic::STATUS_OPEN,
			$adminClaire,
			[
				'Création de pistes bidirectionnelles séparées par une bordure physique sur les grands boulevards',
				"Passage de l'ensemble de l'hypercentre en zone de rencontre limitée à 20 km/h",
				'Installation de 300 arceaux et consignes sécurisées près des arrêts de tramway',
				'Maintien du tracé actuel avec renforcement de la signalisation au sol uniquement',
			],
			new \DateTimeImmutable('-10 days'),
			new \DateTimeImmutable('+20 days'),
		);

		$veloOptions = $velo->getVoteOptions()->toArray();
		foreach ([$adminClaire, $adminAmina, $claireMoreau, $thomasLefevre, $lucasBernard] as $voter) {
			$manager->persist(new PollVote($voter, $veloOptions[0]));
		}
		foreach ([$nadiaBenali, $claireMoreau, $adminAmina] as $voter) {
			$manager->persist(new PollVote($voter, $veloOptions[1]));
		}
		foreach ([$thomasLefevre, $lucasBernard] as $voter) {
			$manager->persist(new PollVote($voter, $veloOptions[2]));
		}
		$manager->persist(new PollVote($nadiaBenali, $veloOptions[3]));

		$c1 = $this->createComment(
			$manager,
			$velo,
			$claireMoreau,
			"La séparation physique par une bordure est indispensable sur les grands boulevards. Aujourd'hui, la simple bande peinte est régulièrement envahie par les livraisons en double file, ce qui oblige les cyclistes à se déporter sur la voie des bus.",
			new \DateTimeImmutable('-2 days'),
		);
		$c2 = $this->createComment(
			$manager,
			$velo,
			$thomasLefevre,
			"En complément des pistes, il faut absolument multiplier les consignes sécurisées près du tramway. Beaucoup d'habitants hésitent encore à prendre leur vélo pour rejoindre le centre par crainte du vol.",
			new \DateTimeImmutable('-3 days'),
		);
		$c3 = $this->createComment(
			$manager,
			$velo,
			$nadiaBenali,
			"Attention à bien préserver la largeur des trottoirs pour les personnes à mobilité réduite et les poussettes. Une zone de rencontre à 20 km/h dans les rues commerçantes étroites serait plus adaptée qu'une piste dédiée.",
			new \DateTimeImmutable('-4 days'),
		);
		foreach ([$adminClaire, $thomasLefevre, $lucasBernard, $adminAmina] as $upvoter) {
			$manager->persist(new CommentUpvote($upvoter, $c1));
		}
		foreach ([$claireMoreau, $nadiaBenali, $lucasBernard] as $upvoter) {
			$manager->persist(new CommentUpvote($upvoter, $c2));
		}
		foreach ([$adminClaire, $claireMoreau] as $upvoter) {
			$manager->persist(new CommentUpvote($upvoter, $c3));
		}

		// 2. Jardins partagés (validation)
		$jardins = $this->createThematic(
			$manager,
			'Création de jardins partagés dans les parcs municipaux',
			"Proposition citoyenne visant à réserver 15 % de la surface des parcs de quartier à des parcelles potagères gérées par les associations locales, avec composteurs collectifs et points d'eau partagés.",
			'/images/demo/jardins.svg',
			Thematic::STATUS_VALIDATION,
			$lucasBernard,
			[
				'Réserver 15 % des parcs avec gestion associative',
				'Expérimentation sur 3 parcs pilotes pendant 1 an',
				'Conserver les pelouses libres sans clôture',
			],
			new \DateTimeImmutable('-2 days'),
		);
		foreach ([$adminClaire, $claireMoreau, $thomasLefevre, $nadiaBenali, $lucasBernard] as $voter) {
			$manager->persist(new ValidationVote($voter, $jardins, true));
		}
		$manager->persist(new ValidationVote($adminAmina, $jardins, false));
		$this->createComment(
			$manager,
			$jardins,
			$lucasBernard,
			"Les parcelles pourraient inclure des bacs surélevés accessibles aux écoles du quartier et aux seniors.",
			new \DateTimeImmutable('-1 day'),
		);

		// 3. Médiathèques le dimanche (open)
		$mediatheque = $this->createThematic(
			$manager,
			'Extension des horaires des médiathèques le dimanche',
			"Votez sur les modalités d'ouverture dominicale des trois médiathèques principales afin de faciliter l'accès aux espaces d'étude, aux postes informatiques et aux collections culturelles.",
			'/images/demo/mediatheque.svg',
			Thematic::STATUS_OPEN,
			$adminAmina,
			[
				'Ouverture continue de 10h à 18h toute l\'année',
				'Ouverture l\'après-midi de 13h à 19h hors vacances d\'été',
				'Maintien de la fermeture le dimanche avec nocturne le jeudi',
			],
			new \DateTimeImmutable('-12 days'),
			new \DateTimeImmutable('+18 days'),
		);
		$medOpts = $mediatheque->getVoteOptions()->toArray();
		foreach ([$claireMoreau, $thomasLefevre, $nadiaBenali, $adminClaire] as $voter) {
			$manager->persist(new PollVote($voter, $medOpts[0]));
		}
		foreach ([$lucasBernard, $adminAmina] as $voter) {
			$manager->persist(new PollVote($voter, $medOpts[1]));
		}
		$this->createComment(
			$manager,
			$mediatheque,
			$nadiaBenali,
			"Un vrai plus pour les étudiants qui préparent leurs examens et n'ont pas de bureau calme à domicile.",
			new \DateTimeImmutable('-5 days'),
		);

		// 4. Éclairage public nocturne (validation)
		$eclairage = $this->createThematic(
			$manager,
			"Extinction modulée de l'éclairage public nocturne",
			"Évaluation d'une réduction de l'intensité lumineuse entre 1h et 5h du matin dans les zones résidentielles pour réduire la consommation énergétique municipale et limiter la pollution lumineuse.",
			'/images/demo/eclairage.svg',
			Thematic::STATUS_VALIDATION,
			$thomasLefevre,
			[
				'Abaissement LED à 30 % entre 1h et 5h',
				'Extinction totale hors axes principaux',
				'Maintien à 100 % avec détecteurs de présence',
			],
			new \DateTimeImmutable('-3 days'),
		);
		foreach ([$adminClaire, $adminAmina, $thomasLefevre, $lucasBernard] as $voter) {
			$manager->persist(new ValidationVote($voter, $eclairage, true));
		}
		foreach ([$claireMoreau, $nadiaBenali] as $voter) {
			$manager->persist(new ValidationVote($voter, $eclairage, false));
		}

		// 5. Tarification solidaire des transports (open)
		$transports = $this->createThematic(
			$manager,
			'Tarification solidaire des transports en commun',
			"Déterminez le nouveau barème d'abonnement mensuel basé sur le quotient familial pour les usagers réguliers du réseau de bus et tramway, afin d'encourager le report modal.",
			'/images/demo/transports.svg',
			Thematic::STATUS_OPEN,
			$adminClaire,
			[
				'Gratuité complète pour les moins de 26 ans et bas quotients familiaux',
				'Réduction progressive par tranches de quotient familial (-25 % à -75 %)',
				'Tarif unique réduit le week-end pour tous les usagers',
			],
			new \DateTimeImmutable('-14 days'),
			new \DateTimeImmutable('+16 days'),
		);
		$trOpts = $transports->getVoteOptions()->toArray();
		foreach ($allUsers as $index => $voter) {
			$manager->persist(new PollVote($voter, $trOpts[$index % 2]));
		}
		$manager->persist(new PollVote($thomasLefevre, $trOpts[2]));

		// 6. Budget participatif sport (validation)
		$sport = $this->createThematic(
			$manager,
			'Budget participatif : rénovation des équipements sportifs',
			"Soumission d'une enveloppe de 250 000 € dédiée à la modernisation des terrains de proximité, vestiaires municipaux et agrès de sport en accès libre.",
			'/images/demo/sport.svg',
			Thematic::STATUS_VALIDATION,
			$claireMoreau,
			[
				'Rénovation prioritaire des vestiaires et sanitaires',
				'Création de deux terrains multisports éclairés',
				'Parcours de remise en forme en plein air',
			],
			new \DateTimeImmutable('-1 day'),
		);
		foreach ([$claireMoreau, $thomasLefevre, $nadiaBenali] as $voter) {
			$manager->persist(new ValidationVote($voter, $sport, true));
		}
		$manager->persist(new ValidationVote($lucasBernard, $sport, false));

		$manager->flush();
	}

	/**
	 * @param list<string> $roles
	 */
	private function createUser(ObjectManager $manager, string $email, string $displayName, array $roles, string $plainPassword): User
	{
		$user = (new User())
			->setEmail($email)
			->setDisplayName($displayName)
			->setRoles($roles);
		$user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));
		$manager->persist($user);

		return $user;
	}

	/**
	 * @param list<string> $optionLabels
	 */
	private function createThematic(
		ObjectManager $manager,
		string $title,
		string $description,
		string $imagePath,
		string $status,
		User $author,
		array $optionLabels,
		\DateTimeImmutable $createdAt,
		?\DateTimeImmutable $votingEndsAt = null,
	): Thematic {
		$thematic = (new Thematic())
			->setTitle($title)
			->setDescription($description)
			->setImageFilename($imagePath)
			->setStatus($status)
			->setAuthor($author)
			->setCreatedAt($createdAt)
			->setValidationEndsAt($createdAt->modify('+7 days'))
			->setVotingEndsAt($votingEndsAt);

		foreach ($optionLabels as $label) {
			$thematic->addVoteOption(new VoteOption($label));
		}

		$manager->persist($thematic);

		return $thematic;
	}

	private function createComment(
		ObjectManager $manager,
		Thematic $thematic,
		User $author,
		string $content,
		\DateTimeImmutable $createdAt,
	): Comment {
		$comment = (new Comment())
			->setThematic($thematic)
			->setAuthor($author)
			->setContent($content)
			->setCreatedAt($createdAt);
		$manager->persist($comment);

		return $comment;
	}
}
