<?php

namespace App\Command;

use App\Entity\Category;
use App\Entity\Event;
use App\Entity\Review;
use App\Entity\Speaker;
use App\Entity\User;
use App\Entity\Venue;
use App\Repository\EventRepository;
use App\Repository\UserRepository;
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
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $admin = $this->userRepository->findOneBy(['email' => 'admin@eventhub.com']);
        if (!$admin) {
            $admin = (new User())
                ->setEmail('admin@eventhub.com')
                ->setFirstName('Admin')
                ->setLastName('EventHub')
                ->setRoles(['ROLE_ADMIN'])
                ->setIsVerified(true)
                ->setIsActive(true);
            $admin->setPassword($this->hasher->hashPassword($admin, 'Admin1234'));
            $this->em->persist($admin);
        }

        $client = $this->userRepository->findOneBy(['email' => 'client@eventhub.com']);
        if (!$client) {
            $client = (new User())
                ->setEmail('client@eventhub.com')
                ->setFirstName('Client')
                ->setLastName('Test')
                ->setIsVerified(true)
                ->setIsActive(true);
            $client->setPassword($this->hasher->hashPassword($client, 'Client1234'));
            $this->em->persist($client);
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
        $output->writeln('Demo data seeded successfully.');

        return Command::SUCCESS;
    }
}
