# AgoraVote

Plateforme citoyenne de consultation, de validation communautaire et de débat démocratique développée avec **Symfony 7.4 LTS (PHP 8.3)**, **Doctrine ORM**, **PostgreSQL 16** et **FrankenPHP**, entièrement conteneurisée avec Docker.

## Prérequis

- Docker et Docker Compose v2+
- Aucune installation locale de PHP, Composer, Symfony CLI ou PostgreSQL n'est requise.

## Lancement rapide (Docker uniquement)

```bash
# 1. Construire et démarrer les conteneurs (FrankenPHP sur :80/:443 avec redirection auto 80 -> 443 + PostgreSQL 16)
docker compose up -d --build

# 2. Appliquer les migrations Doctrine
docker compose exec app php bin/console doctrine:migrations:migrate --no-interaction

# 3. Charger les données de démonstration réalistes (utilisateurs, thématiques, votes, commentaires)
docker compose exec app php bin/console doctrine:fixtures:load --no-interaction
```

L'application est accessible en HTTPS sur `https://localhost` (ou sur l'adresse IP de votre hôte Docker). Toute requête HTTP sur le port `80` est automatiquement redirigée (`308`) vers HTTPS (`443`) avec certificat TLS interne FrankenPHP/Caddy (ports personnalisables via `AGORAVOTE_HTTP_PORT` et `AGORAVOTE_HTTPS_PORT`).

## Comptes de démonstration (Fixtures)

| Rôle | E-mail | Mot de passe |
| --- | --- | --- |
| Administrateur (`ROLE_ADMIN`) | `claire.dupont@agoravote.fr` | `Admin123!` |
| Administrateur (`ROLE_ADMIN`) | `amina.benali@mairie-lyon.fr` | `Admin123!` |
| Utilisateur (`ROLE_USER`) | `claire.moreau@citoyen.fr` | `Citoyen123!` |
| Utilisateur (`ROLE_USER`) | `thomas.lefevre@citoyen.fr` | `Citoyen123!` |
| Utilisateur (`ROLE_USER`) | `nadia.benali@citoyen.fr` | `Citoyen123!` |
| Utilisateur (`ROLE_USER`) | `lucas.bernard@collectif-vert.org` | `Citoyen123!` |

## Exécution des tests (PHPUnit) et contrôles qualité

Les tests fonctionnels (`WebTestCase`) tournent sur une base PostgreSQL dédiée (`agoravote_test`) avec isolation transactionnelle via `dama/doctrine-test-bundle`.

```bash
# Préparer la base de test (à faire une seule fois ou après une nouvelle migration)
docker compose exec app php bin/console doctrine:database:create --env=test --if-not-exists
docker compose exec app php bin/console doctrine:migrations:migrate --env=test --no-interaction

# Lancer toute la suite de tests PHPUnit
docker compose exec app php bin/phpunit

# Vérifier la syntaxe Twig et YAML
docker compose exec app php bin/console lint:twig templates
docker compose exec app php bin/console lint:yaml config
```

## Fonctionnalités principales

1. **Thématiques & Options de vote (CRUD complet + Upload Symfony) :**
   - Consultation et filtrage par statut (`Toutes`, `En validation`, `Ouvertes au vote`, `Clôturées`).
   - Création avec options de vote dynamiques (`CollectionType`) et upload d'image sécurisé (`PNG`/`JPG` <= 5 Mo via `UploadedFile`, `SluggerInterface` et contrainte `#[Assert\Image]`).
   - Édition et suppression protégées par `ThematicVoter` (auteur ou `ROLE_ADMIN`) et jeton CSRF.
2. **Validation communautaire & Votes à choix multiples :**
   - Chaque nouvelle thématique démarre en phase de validation communautaire pour 7 jours avec vote **UP / DOWN** unique par utilisateur (modifiable).
   - Transition automatique vers `open` à l'échéance si le ratio est positif (`UP > DOWN`), via évaluation à la volée ou via la commande CLI :
     ```bash
     docker compose exec app php bin/console app:thematics:evaluate-validations
     ```
   - Vote à choix multiples modifiable (« Modifier mon vote ») avec calcul dynamique des voix, participants et pourcentages.
3. **Débat & Commentaires (CRUD + Upvote unique) :**
   - Publication, édition et suppression protégées par `CommentVoter` (auteur ou `ROLE_ADMIN`).
   - Système d'Upvote unique par utilisateur avec bascule (toggle) et protection CSRF.
4. **Authentification, Rôles, RGPD & Administration :**
   - Inscription (e-mail unique, mot de passe >= 8 caractères haché via `UserPasswordHasherInterface`, consentement RGPD obligatoire), connexion et déconnexion.
   - Page dédiée **Mentions légales & Confidentialité (RGPD)** (`/mentions-legales`).
   - Tableau de bord `/admin` réservé à `ROLE_ADMIN` : promotion/rétrogradation des utilisateurs et validation/suppression des thématiques.

## Architecture Twig (Composants Stitch)

- Layouts : `templates/base.html.twig`, `templates/auth_base.html.twig`
- Composants réutilisables (`templates/components/`) : `_head.html.twig`, `_navbar.html.twig`, `_footer.html.twig`, `_status_badge.html.twig`, `_thematic_card.html.twig`, `_vote_option_bar.html.twig`, `_comment_item.html.twig`, `_flash_messages.html.twig`

## Arrêt de la stack

```bash
docker compose down
```

## Déploiement sur serveur (Production)

1. Cloner le dépôt sur le serveur (avec Docker et Docker Compose v2+ installés) :
   ```bash
   git clone <url-du-depot> agoravote
   cd agoravote
   ```
2. Définir les variables d'environnement de production (exemple dans un `.env.local` ou via l'environnement du shell) :
   ```bash
   export APP_ENV=prod
   export APP_SECRET=$(openssl rand -hex 32)
   ```
3. Démarrer la stack sur les ports `80` et `443` (redirection automatique HTTP -> HTTPS) et exécuter les migrations :
   ```bash
   docker compose up -d --build
   docker compose exec app php bin/console doctrine:migrations:migrate --no-interaction
   ```
   *(Optionnel, uniquement en environnement `dev` pour une démo ; `DoctrineFixturesBundle` n'est pas chargé en `prod`)* :
   ```bash
   docker compose exec app php bin/console doctrine:fixtures:load --env=dev --no-interaction
   ```

## CI/CD : Image Docker (GitHub Actions)

Le workflow [.github/workflows/docker-image.yml](.github/workflows/docker-image.yml) construit nativement l'image Docker multi-architecture (`linux/amd64` et `linux/arm64` sans QEMU) à chaque push sur `main`, tag `v*` ou déclenchement manuel (`workflow_dispatch`), puis publie le manifeste sur **GitHub Container Registry (`ghcr.io`)** grâce au `GITHUB_TOKEN` natif.
