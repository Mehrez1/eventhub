EventHub

Plateforme web de découverte et de réservation d'événements (concerts, conférences, ateliers, soirées…), développée avec Symfony 6.4 dans le cadre de la matière Développement des applications sécurisées.

L'application comporte deux parties :

Partie client : inscription, connexion, catalogue d'événements, réservation, historique des réservations.
Partie admin (/admin, rôle ROLE_ADMIN) : gestion du catalogue, des réservations, des clients et statistiques.
Équipe
| Membre | Responsabilités | Entités |
| --- | --- | --- |
| Membre 1 – Mehrez Maiz | Sécurité et utilisateurs, gestion des clients (admin), dashboard statistiques | User |
| Membre 2 – Dhia Barsaoui | Catalogue : CRUD admin, pages client, recherche et filtres, uploads | Category, Venue, Event |
| Membre 3 – Ahmed Dali | Réservations, codes promo, paiement simulé, « Mes réservations » | TicketType, Reservation, Payment, PromoCode |
| Membre 4 – Achref Saidani | Templates, page d'accueil, intervenants et avis, responsive, déploiement | Speaker, Review |

Technologies
PHP 8.3+ (ou 8.2+ avec VichUploader 2.x) et Symfony 6.4 (LTS), Doctrine ORM, Twig
MySQL 8 / MariaDB
Bootstrap 5 (client et administration)
Chart.js pour les statistiques
Bundles : symfonycasts/verify-email-bundle, symfonycasts/reset-password-bundle, symfony/rate-limiter, doctrine/doctrine-fixtures-bundle, fakerphp/faker, knplabs/knp-paginator-bundle, vich/uploader-bundle
Git / GitHub
Prérequis
PHP 8.3 ou plus (VichUploader 3 l'exige), avec les extensions intl, pdo_mysql, mbstring, openssl, curl, fileinfo, gd, zip
Composer
Symfony CLI
MySQL ou MariaDB (Laragon ou XAMPP en local)
Git
Installation
bash
git clone https://github.com/Mehrez1/eventhub.git
cd eventhub
git checkout develop
composer install

Créez le fichier .env.local à la racine (il n'est jamais commité) :

dotenv
DATABASE_URL="mysql://root:@127.0.0.1:3306/eventhub?serverVersion=8.0&charset=utf8mb4"
MAILER_DSN=smtp://127.0.0.1:1025
Avec MariaDB, remplacez serverVersion=8.0 par serverVersion=mariadb-10.11.0 (adaptez le numéro).
MAILER_DSN=smtp://127.0.0.1:1025 envoie les emails vers Mailpit (http://127.0.0.1:8025). Sans Mailpit, utilisez MAILER_DSN=null://null : aucun email n'est envoyé, mais vous pouvez lire chaque email dans le profiler Symfony (panneau E-mails).

Puis :

bash
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
php bin/console doctrine:fixtures:load
symfony server:start

L'application est disponible sur http://127.0.0.1:8000.

doctrine:fixtures:load vide la base avant de charger les données de démonstration. À utiliser uniquement en développement. Pour ajouter des données sans effacer l'existant : php bin/console doctrine:fixtures:load --append.

Comptes de test (développement uniquement)
Rôle	Email	Mot de passe
Administrateur	admin@eventhub.com	
Client	client@eventhub.com	

Les fixtures créent aussi 25 clients fictifs (mot de passe Client1234). Ces identifiants ne doivent jamais être utilisés en production.

Si un compte créé avant l'ajout de la vérification d'email est bloqué à la connexion :

sql
UPDATE user SET is_verified = 1;
Fonctionnalités
Partie client
- Inscription avec règles de mot de passe (8 caractères minimum, minuscule, majuscule, chiffre) et vérification de l'email par lien signé
- Connexion, déconnexion, mot de passe oublié
- Profil : modification des informations, changement de mot de passe (ancien mot de passe exigé), historique des avis et onglet réservations
- Catalogue d'événements : recherche, filtres (catégorie, ville, période, tarif), tri, vue grille/liste, pagination Bootstrap 5
- Page détail d'événement : intervenants, avis et note moyenne en étoiles, publication d'avis (1 par utilisateur/événement), choix de billet, code promo et réservation
- Paiement simulé et « Mes réservations » (`/mes-reservations`) : suivi, détail et annulation avec remise en stock (protégé par `ReservationVoter`)
- Page contact (`/contact`) avec sujets prédéfinis et protection anti-spam (honeypot + délai) et pages d'erreur personnalisées (403 / 404 / 500)

Partie admin
- Gestion des clients : liste paginée, recherche, détail avec historique des réservations, activation / désactivation, suppression
- Dashboard : KPIs clients, événements, intervenants, avis, note moyenne et graphiques Chart.js
- Gestion du catalogue : événements, catégories, lieux, intervenants (`Speaker`) et modération des avis (`Review`)
- Gestion des réservations : types de billets (`TicketType`), codes promo (`PromoCode`), réservations (filtrables par statut/recherche, changement de statut) et paiements (`Payment`)
Sécurité
Menace	Mesure
XSS	Échappement automatique de Twig (aucun |raw sur du contenu utilisateur), validation des entrées, en-tête Content-Security-Policy
Injection SQL	Doctrine ORM et requêtes paramétrées (setParameter()), aucune concaténation de variables dans une requête
CSRF	Tokens CSRF sur tous les formulaires et sur chaque action de modification ou de suppression (POST)
Force brute	login_throttling : 5 tentatives par minute
Mots de passe	Hash automatique de Symfony (auto), règles de complexité, vérification des fuites connues (NotCompromisedPassword)
Autorisation	access_control, #[IsGranted], hiérarchie de rôles, aucune modification de profil par identifiant dans l'URL (pas d'IDOR)
Comptes	Comptes désactivés ou non confirmés refusés à la connexion (UserChecker)
Énumération de comptes	« Mot de passe oublié » et « Renvoyer l'email » répondent de la même façon pour un compte existant ou non
Session	Cookie HttpOnly, SameSite=Lax, Secure en HTTPS, expiration après 30 minutes d'inactivité
En-têtes HTTP	Content-Security-Policy, X-Frame-Options: DENY, X-Content-Type-Options: nosniff, Referrer-Policy, Permissions-Policy, Strict-Transport-Security (en HTTPS)

La CSP autorise actuellement 'unsafe-inline' pour les scripts (importmap Symfony et Chart.js). La protection principale contre la XSS reste l'échappement de Twig.

Workflow Git
main : version stable
develop : branche d'intégration du groupe
feature/... : une branche par fonctionnalité, créée depuis develop
Chaque membre commite avec son propre compte, avec des messages clairs (feat:, fix:, refactor:)
Une seule personne à la fois pousse une migration ; toujours faire git pull origin develop avant d'en créer une
Structure du projet
src/
  Command/            commandes console (app:seed-demo)
  Controller/         contrôleurs client
  Controller/Admin/   contrôleurs de l'administration
  Entity/             entités Doctrine
  Enum/               énumérations (ReservationStatus)
  Form/               formulaires
  Repository/         requêtes Doctrine
  Security/           UserChecker, EmailVerifier, ReservationVoter
  Service/            logique métier (ReservationService)
  EventSubscriber/    en-têtes de sécurité, expiration d'inactivité
  DataFixtures/       données de démonstration
templates/            vues Twig
migrations/           migrations de la base de données
Déploiement

- **URL de production** : https://eventhub-nnco.onrender.com
- **Hébergeur** : Render (Docker) + base MySQL managée

Le projet inclut une configuration Docker prête pour la production ([Dockerfile](Dockerfile), [docker/apache.conf](docker/apache.conf), [docker/entrypoint.sh](docker/entrypoint.sh) et [render.yaml](render.yaml)) compatible avec **Render** ou **Railway**.

### Variables d'environnement de production
- `APP_ENV=prod`
- `APP_DEBUG=0`
- `APP_SECRET=<clé-aléatoire-32-caractères>`
- `DATABASE_URL=<url-mysql-ou-mariadb-production>`
- `MAILER_DSN=<dsn-smtp-production>` (obligatoire : sans SMTP réel, aucun email de confirmation n'est envoyé et les nouveaux comptes ne peuvent pas se connecter)
- `EMAIL_VERIFICATION=off` (démonstration uniquement) : confirme les comptes à l'inscription, car les services gratuits de Render bloquent l'envoi d'emails par SMTP (ports 25, 465 et 587). Sans cette variable, les comptes sont confirmés automatiquement tant que `MAILER_DSN` est vide ou vaut `null://null` ; dès qu'un vrai `MAILER_DSN` est défini, la confirmation par email redevient obligatoire (`EMAIL_VERIFICATION=on` pour la forcer). L'administrateur peut aussi confirmer un compte à la main depuis la fiche client
- `ADMIN_PASSWORD=<mot-de-passe-fort-10-caractères-minimum>` (création du compte `admin@eventhub.com` par `app:seed-demo` ; remplace aussi l'ancien mot de passe par défaut)
- `CLIENT_PASSWORD=<mot-de-passe>` (facultatif : sinon le compte client de démonstration reçoit un mot de passe aléatoire)

### Commandes de mise en ligne
```bash
composer install --no-dev --optimize-autoloader
php bin/console importmap:install --env=prod
php bin/console asset-map:compile --env=prod
php bin/console doctrine:migrations:migrate --no-interaction --env=prod
php bin/console cache:clear --env=prod
```

### Points de sécurité appliqués en production
- DocumentRoot Apache pointant uniquement sur `/public`
- Exécution de scripts PHP/shell bloquée dans `/public/uploads` (`docker/apache.conf`)
- `expose_php = Off` et `display_errors = Off`
- Cookies de session `HttpOnly`, `SameSite=Lax`, `Secure` automatique en HTTPS, expiration après 30 minutes d'inactivité (`gc_maxlifetime: 1800`)
- En-têtes HTTP de sécurité (`Content-Security-Policy`, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, `Strict-Transport-Security` en HTTPS)
- Hébergement gratuit : le disque de Render est éphémère, les images envoyées depuis l'administration disparaissent à chaque redéploiement (les images de démonstration sont restaurées par `docker/entrypoint.sh`)
- Aucun mot de passe de compte n'est écrit dans le code : `ADMIN_PASSWORD` et `CLIENT_PASSWORD` sont lus dans l'environnement

## Scénarios de démo de sécurité

1. **XSS** : Injecter `<script>alert(1)</script>` dans un avis client (`/catalogue/{id}`), un nom d'intervenant ou le formulaire `/contact` → affiché en texte brut inoffensif grâce à l'auto-échappement Twig (aucun `|raw`) et bloqué par la CSP.
2. **Injection SQL** : Saisir `' OR 1=1 --` dans la barre de recherche du catalogue (`/catalogue`) ou la recherche clients (`/admin/clients`) → aucun contournement grâce aux requêtes paramétrées Doctrine (`setParameter()`).
3. **CSRF** : Soumettre un `POST` vers `/admin/speakers/{id}/delete` ou `/admin/reviews/{id}/delete` sans `_token` valide → action refusée avec message d'erreur.
4. **Autorisation (RBAC)** : Accéder à `/admin`, `/admin/speakers` ou `/admin/reviews` avec le compte `client@eventhub.com` → erreur **403 Accès refusé** (page personnalisée).
5. **Upload sécurisé** : Tenter d'uploader un fichier `.php` ou une image > 2 Mo dans `/admin/speakers/new` → refusé par la contrainte `Assert\Image` + renommage aléatoire (`SmartUniqueNamer`).
6. **Contrainte métier** : Tenter de poster un deuxième avis sur un même événement avec le même compte → bloqué côté interface et validé côté entité (`UNIQ_REVIEW_USER_EVENT`).
7. **Protection IDOR (Réservations)** : Tenter d'accéder à `/mes-reservations/{id}` ou d'annuler la réservation d'un autre utilisateur → bloqué par `ReservationVoter` (erreur **403**).
8. **Calcul serveur & Stock** : Le prix et le total sont toujours recalculés côté serveur dans `ReservationService` (transaction avec verrou pessimiste), un code promo expiré (`EXPIRED15`) est refusé et l'annulation remet les places en stock.
