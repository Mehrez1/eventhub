<?php

namespace App\Command;

use App\Entity\Category;
use App\Entity\Event;
use App\Entity\PromoCode;
use App\Entity\Review;
use App\Entity\Speaker;
use App\Entity\TicketType;
use App\Entity\User;
use App\Entity\Venue;
use App\Repository\CategoryRepository;
use App\Repository\EventRepository;
use App\Repository\PromoCodeRepository;
use App\Repository\UserRepository;
use App\Repository\VenueRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:seed-demo',
    description: 'Initialise les comptes et données de démonstration si la base est vide.',
)]
class SeedDemoCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $em,
        private UserPasswordHasherInterface $hasher,
        private UserRepository $userRepository,
        private EventRepository $eventRepository,
        private CategoryRepository $categoryRepository,
        private VenueRepository $venueRepository,
        private PromoCodeRepository $promoCodeRepository,
    ) {
        parent::__construct();
    }

    /** Anciens mots de passe de démonstration, publiés dans le dépôt : à remplacer. */
    private const LEGACY_ADMIN_PASSWORD = 'Admin1234';
    private const LEGACY_CLIENT_PASSWORD = 'Client1234';
    private const MIN_PASSWORD_LENGTH = 10;

    private function env(string $name): ?string
    {
        $value = $_SERVER[$name] ?? $_ENV[$name] ?? getenv($name);

        return is_string($value) && $value !== '' ? $value : null;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $adminPassword = $this->env('ADMIN_PASSWORD');
        if ($adminPassword !== null && strlen($adminPassword) < self::MIN_PASSWORD_LENGTH) {
            $output->writeln('<error>ADMIN_PASSWORD doit contenir au moins ' . self::MIN_PASSWORD_LENGTH . ' caractères : ignoré.</error>');
            $adminPassword = null;
        }

        $admin = $this->userRepository->findOneBy(['email' => 'admin@eventhub.com']);
        if (!$admin) {
            if ($adminPassword === null) {
                $output->writeln('<comment>ADMIN_PASSWORD non défini : le compte administrateur n\'est pas créé.</comment>');
            } else {
                $admin = (new User())
                    ->setEmail('admin@eventhub.com')
                    ->setFirstName('Admin')
                    ->setLastName('EventHub')
                    ->setRoles(['ROLE_ADMIN'])
                    ->setIsVerified(true)
                    ->setIsActive(true);
                $admin->setPassword($this->hasher->hashPassword($admin, $adminPassword));
                $this->em->persist($admin);
            }
        } elseif ($adminPassword !== null && !$this->hasher->isPasswordValid($admin, $adminPassword)) {
            $admin->setPassword($this->hasher->hashPassword($admin, $adminPassword))
                ->setIsVerified(true)
                ->setIsActive(true);
            $output->writeln('Mot de passe administrateur synchronisé avec ADMIN_PASSWORD.');
        } elseif ($this->hasher->isPasswordValid($admin, self::LEGACY_ADMIN_PASSWORD)) {
            $output->writeln('<error>ATTENTION : le compte admin utilise encore le mot de passe par défaut. Définissez ADMIN_PASSWORD.</error>');
        }

        // Le compte client sert d'auteur aux avis de démonstration. Sans CLIENT_PASSWORD,
        // il reçoit un mot de passe aléatoire que personne ne connaît.
        $clientPassword = $this->env('CLIENT_PASSWORD');
        if ($clientPassword !== null && strlen($clientPassword) < self::MIN_PASSWORD_LENGTH) {
            $clientPassword = null;
        }
        $client = $this->userRepository->findOneBy(['email' => 'client@eventhub.com']);
        if (!$client) {
            $client = (new User())
                ->setEmail('client@eventhub.com')
                ->setFirstName('Client')
                ->setLastName('Test')
                ->setIsVerified(true)
                ->setIsActive(true);
            $client->setPassword($this->hasher->hashPassword($client, $clientPassword ?? bin2hex(random_bytes(16))));
            $this->em->persist($client);
        } elseif ($clientPassword !== null && !$this->hasher->isPasswordValid($client, $clientPassword)) {
            $client->setPassword($this->hasher->hashPassword($client, $clientPassword))
                ->setIsVerified(true)
                ->setIsActive(true);
            $output->writeln('Mot de passe du compte client synchronisé avec CLIENT_PASSWORD.');
        } elseif ($this->hasher->isPasswordValid($client, self::LEGACY_CLIENT_PASSWORD)) {
            $client->setPassword($this->hasher->hashPassword($client, bin2hex(random_bytes(16))));
            $output->writeln('Mot de passe du compte client de démonstration remplacé.');
        }

        if ($this->eventRepository->count([]) === 0) {
            $sport = (new Category())->setName('Sport')->setDescription('Événements sportifs')->setIcon('Sport');
            $tech = (new Category())->setName('Technology')->setDescription('Événements technologiques')->setIcon('Technology');
            $culture = (new Category())->setName('Culture')->setDescription('Événements culturels')->setIcon('Culture');
            $this->em->persist($sport);
            $this->em->persist($tech);
            $this->em->persist($culture);

            $stade = (new Venue())->setName('Stade Olympique')->setAddress('Route de Tunis')->setCity('Sousse')->setCapacity(40000)->setDescription('Grand stade sportif');
            $technopole = (new Venue())->setName('Technopole')->setAddress('Route de Raoued')->setCity('Ariana')->setCapacity(2000)->setDescription('Espace dédié à la technologie');
            $centre = (new Venue())->setName('Centre Culturel')->setAddress('Avenue Habib Bourguiba')->setCity('Tunis')->setCapacity(1000)->setDescription('Espace pour événements culturels');
            $this->em->persist($stade);
            $this->em->persist($technopole);
            $this->em->persist($centre);

            $s1 = (new Speaker())->setName('Dr. Amira Ben Salem')->setBio('Experte en intelligence artificielle et architecture logicielle, conférencière internationale.');
            $s2 = (new Speaker())->setName('Youssef Trabelsi')->setBio('Coach sportif certifié et organisateur de tournois nationaux.');
            $s3 = (new Speaker())->setName('Sarra Gharbi')->setBio('Directrice artistique et curatrice d\'expositions culturelles en Tunisie.');
            $s4 = (new Speaker())->setName('Karim Mansouri')->setBio('Ingénieur cybersécurité et formateur Symfony.');
            $this->em->persist($s1);
            $this->em->persist($s2);
            $this->em->persist($s3);
            $this->em->persist($s4);

            $e1 = (new Event())
                ->setTitle('Tournoi de football')
                ->setDescription('Grand tournoi de football inter-universitaire sous les projecteurs du Stade Olympique.')
                ->setStartDate(new \DateTime('2027-03-10 10:00:00'))
                ->setEndDate(new \DateTime('2027-03-10 18:00:00'))
                ->setBasePrice(20.0)
                ->setStatus('Published')
                ->setImage('event-football.jpg')
                ->setCategory($sport)
                ->setVenue($stade);
            $e1->addSpeaker($s2);

            $e2 = (new Event())
                ->setTitle('Conférence sur l’intelligence artificielle')
                ->setDescription('Une conférence dédiée à l\'intelligence artificielle, au cloud et à la cybersécurité.')
                ->setStartDate(new \DateTime('2027-04-15 09:00:00'))
                ->setEndDate(new \DateTime('2027-04-15 17:00:00'))
                ->setBasePrice(35.0)
                ->setStatus('Published')
                ->setImage('event-ai.jpg')
                ->setCategory($tech)
                ->setVenue($technopole);
            $e2->addSpeaker($s1)->addSpeaker($s4);

            $e3 = (new Event())
                ->setTitle('Exposition culturelle')
                ->setDescription('Une exposition artistique et culturelle réunissant peintres et sculpteurs contemporains.')
                ->setStartDate(new \DateTime('2027-05-20 11:00:00'))
                ->setEndDate(new \DateTime('2027-05-20 19:00:00'))
                ->setBasePrice(15.0)
                ->setStatus('Published')
                ->setImage('event-culture.jpg')
                ->setCategory($culture)
                ->setVenue($centre);
            $e3->addSpeaker($s3);

            $this->em->persist($e1);
            $this->em->persist($e2);
            $this->em->persist($e3);

            $r1 = (new Review())->setEvent($e2)->setUser($client)->setRating(5)->setComment('Excellente conférence, intervenants passionnants et organisation impeccable !');
            $r2 = (new Review())->setEvent($e1)->setUser($client)->setRating(4)->setComment('Super ambiance au stade, très belle organisation.');
            $this->em->persist($r1);
            $this->em->persist($r2);
        }

        $this->em->flush();

        // Compléter les 4 événements supplémentaires + images si absents
        $extraEvents = [
            ['Festival de cinéma', 'Projection de films indépendants et rencontres avec des réalisateurs.', '2027-06-15 18:00:00', '2027-06-15 23:00:00', 25.0, 'Culture', 'Centre Culturel', 'event-cinema.jpg'],
            ['Marathon de Sousse', 'Course annuelle ouverte à tous les niveaux le long du littoral.', '2027-07-10 08:00:00', '2027-07-10 13:00:00', 10.0, 'Sport', 'Stade Olympique', 'event-marathon.jpg'],
            ['Atelier de photographie', 'Apprenez les bases de la photographie artistique en studio.', '2027-08-05 14:00:00', '2027-08-05 18:00:00', 40.0, 'Culture', 'Centre Culturel', 'event-photo.jpg'],
            ['Salon des nouvelles technologies', 'Un salon présentant les innovations, la robotique et le cloud.', '2027-09-20 09:00:00', '2027-09-20 18:00:00', 30.0, 'Technology', 'Technopole', 'event-tech.jpg'],
        ];

        foreach ($extraEvents as [$title, $desc, $start, $end, $price, $catName, $venueName, $img]) {
            if ($this->eventRepository->findOneBy(['title' => $title]) === null) {
                $cat = $this->categoryRepository->findOneBy(['name' => $catName]);
                $venue = $this->venueRepository->findOneBy(['name' => $venueName]);
                if ($cat && $venue) {
                    $ev = (new Event())
                        ->setTitle($title)
                        ->setDescription($desc)
                        ->setStartDate(new \DateTime($start))
                        ->setEndDate(new \DateTime($end))
                        ->setBasePrice($price)
                        ->setStatus('Published')
                        ->setImage($img)
                        ->setCategory($cat)
                        ->setVenue($venue);
                    $this->em->persist($ev);
                }
            }
        }
        $this->em->flush();

        // Ajouter les types de billets manquants pour chaque événement
        foreach ($this->eventRepository->findAll() as $ev) {
            if ($ev->getTicketTypes()->isEmpty()) {
                $base = (float) ($ev->getBasePrice() ?? 20.0);
                $this->em->persist((new TicketType())->setEvent($ev)->setName('Standard')->setPrice(number_format($base, 2, '.', ''))->setQuantityAvailable(100));
                $this->em->persist((new TicketType())->setEvent($ev)->setName('VIP')->setPrice(number_format($base * 2, 2, '.', ''))->setQuantityAvailable(25));
                $this->em->persist((new TicketType())->setEvent($ev)->setName('Étudiant')->setPrice(number_format(max(0, $base * 0.7), 2, '.', ''))->setQuantityAvailable(50));
            }
        }

        // Ajouter les codes promo de démonstration si absents
        if ($this->promoCodeRepository->count([]) === 0) {
            $this->em->persist((new PromoCode())->setCode('EVENT10')->setDiscountPercent(10)->setExpiresAt(new \DateTimeImmutable('+6 months'))->setUsageMax(100)->setIsActive(true));
            $this->em->persist((new PromoCode())->setCode('WELCOME20')->setDiscountPercent(20)->setExpiresAt(new \DateTimeImmutable('+3 months'))->setUsageMax(50)->setIsActive(true));
            $this->em->persist((new PromoCode())->setCode('VIP30')->setDiscountPercent(30)->setExpiresAt(new \DateTimeImmutable('+2 months'))->setUsageMax(20)->setIsActive(true));
        }

        $this->em->flush();
        $output->writeln('Demo data seeded successfully.');

        return Command::SUCCESS;
    }
}
