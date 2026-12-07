<?php

namespace App\DataFixtures;

use App\Entity\Review;
use App\Entity\Speaker;
use App\Repository\EventRepository;
use App\Repository\UserRepository;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;

class SpeakerReviewFixtures extends Fixture implements DependentFixtureInterface
{
    public function __construct(
        private EventRepository $eventRepository,
        private UserRepository $userRepository,
    ) {
    }

    public function getDependencies(): array
    {
        return [
            AppFixtures::class,
            CatalogueFixtures::class,
            ClientsFixtures::class,
        ];
    }

    public function load(ObjectManager $manager): void
    {
        $events = $this->eventRepository->findAll();
        $users = $this->userRepository->findAll();

        if ($events === [] || $users === []) {
            return;
        }

        $faker = Factory::create('fr_FR');

        // 1. Créer des intervenants (Speakers) et les associer aux événements
        $speakersData = [
            [
                'name' => 'Dr. Amira Ben Salem',
                'bio' => 'Experte en intelligence artificielle et architecture logicielle, conférencière internationale avec plus de 12 ans d\'expérience.',
            ],
            [
                'name' => 'Youssef Trabelsi',
                'bio' => 'Coach sportif certifié et organisateur de tournois nationaux, passionné par le sport collectif et la préparation mentale.',
            ],
            [
                'name' => 'Sarra Gharbi',
                'bio' => 'Directrice artistique et curatrice d\'expositions culturelles en Tunisie et en Méditerranée.',
            ],
            [
                'name' => 'Karim Mansouri',
                'bio' => 'Ingénieur cybersécurité et formateur Symfony, spécialisé dans la sécurisation des applications web modernes.',
            ],
            [
                'name' => 'Nadia Khelifi',
                'bio' => 'Entrepreneure tech et mentore auprès de startups innovantes, intervenante régulière lors de sommets technologiques.',
            ],
            [
                'name' => 'Mehdi Bouazizi',
                'bio' => 'Musicien, producteur et animateur culturel actif sur la scène artistique tunisienne depuis 15 ans.',
            ],
        ];

        $speakers = [];
        foreach ($speakersData as $data) {
            $speaker = new Speaker();
            $speaker->setName($data['name'])
                ->setBio($data['bio']);
            $manager->persist($speaker);
            $speakers[] = $speaker;
        }

        foreach ($events as $index => $event) {
            $count = min(2, count($speakers));
            for ($i = 0; $i < $count; $i++) {
                $speaker = $speakers[($index + $i) % count($speakers)];
                $speaker->addEvent($event);
            }
        }

        // 2. Créer des avis (Reviews) uniques par paire (User, Event)
        $comments = [
            'Excellente organisation, accueil chaleureux et contenu très enrichissant.',
            'Très bonne expérience globale, j\'ai beaucoup appris et les intervenants étaient top.',
            'Lieu agréable et programme bien structuré, je recommande vivement !',
            'Événement intéressant mais un peu d\'attente à l\'entrée.',
            'Super ambiance du début à la fin, hâte de participer à la prochaine édition.',
            'Contenu de qualité et échanges très constructifs avec les participants.',
        ];

        foreach ($events as $eventIndex => $event) {
            $shuffledUsers = $users;
            shuffle($shuffledUsers);
            $reviewers = array_slice($shuffledUsers, 0, min(4, count($shuffledUsers)));

            foreach ($reviewers as $rIndex => $user) {
                $review = new Review();
                $review->setEvent($event)
                    ->setUser($user)
                    ->setRating($faker->numberBetween(3, 5))
                    ->setComment($comments[($eventIndex + $rIndex) % count($comments)])
                    ->setCreatedAt(\DateTimeImmutable::createFromMutable($faker->dateTimeBetween('-3 months', 'now')))
                    ->setIsVisible(!($eventIndex === 0 && $rIndex === 0)); // 1 avis masqué pour tester la modération

                $manager->persist($review);
            }
        }

        $manager->flush();
    }
}
