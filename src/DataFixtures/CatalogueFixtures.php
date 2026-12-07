<?php

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\Venue;
use App\Entity\Event;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use App\Repository\CategoryRepository;
use App\Repository\VenueRepository;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;

class CatalogueFixtures extends Fixture implements FixtureGroupInterface
{
    public static function getGroups(): array
    {
        return ['catalogue'];
    }

    public function __construct(
        private CategoryRepository $categoryRepository,
        private VenueRepository $venueRepository
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        // 1. Créer les catégories si elles n'existent pas
        $categoriesData = [
            'Sport' => [
                'description' => 'Événements sportifs',
                'icon' => 'Sport',
            ],
            'Technology' => [
                'description' => 'Événements technologiques',
                'icon' => 'Technology',
            ],
            'Culture' => [
                'description' => 'Événements culturels',
                'icon' => 'Culture',
            ],
        ];

        $categories = [];

        foreach ($categoriesData as $name => $data) {
            $category = $this->categoryRepository->findOneBy([
                'name' => $name,
            ]);

            if (!$category) {
                $category = new Category();
                $category->setName($name);
                $category->setDescription($data['description']);
                $category->setIcon($data['icon']);

                $manager->persist($category);
            }

            $categories[$name] = $category;
        }

        // 2. Créer les lieux s'ils n'existent pas
        $venuesData = [
            'Stade Olympique' => [
                'address' => 'Route de Tunis',
                'city' => 'Sousse',
                'capacity' => 40000,
                'description' => 'Grand stade sportif',
            ],
            'Centre Culturel' => [
                'address' => 'Avenue Habib Bourguiba',
                'city' => 'Tunis',
                'capacity' => 1000,
                'description' => 'Espace pour événements culturels',
            ],
            'Technopole' => [
                'address' => 'Route de Raoued',
                'city' => 'Ariana',
                'capacity' => 2000,
                'description' => 'Espace dédié à la technologie',
            ],
        ];

        $venues = [];

        foreach ($venuesData as $name => $data) {
            $venue = $this->venueRepository->findOneBy([
                'name' => $name,
            ]);

            if (!$venue) {
                $venue = new Venue();
                $venue->setName($name);
                $venue->setAddress($data['address']);
                $venue->setCity($data['city']);
                $venue->setCapacity($data['capacity']);
                $venue->setDescription($data['description']);

                $manager->persist($venue);
            }

            $venues[$name] = $venue;
        }

        $manager->flush();

        // 3. Créer les événements s'ils n'existent pas
        $eventsData = [
            [
                'title' => 'Tournoi de football',
                'description' => 'Grand tournoi de football.',
                'start' => '2027-03-10 10:00:00',
                'end' => '2027-03-10 18:00:00',
                'price' => 20,
                'category' => 'Sport',
                'venue' => 'Stade Olympique',
            ],
            [
                'title' => 'Conférence sur l’intelligence artificielle',
                'description' => 'Une conférence dédiée à l’intelligence artificielle.',
                'start' => '2027-04-15 09:00:00',
                'end' => '2027-04-15 16:00:00',
                'price' => 35,
                'category' => 'Technology',
                'venue' => 'Technopole',
            ],
            [
                'title' => 'Exposition culturelle',
                'description' => 'Une exposition artistique et culturelle.',
                'start' => '2027-05-20 11:00:00',
                'end' => '2027-05-20 19:00:00',
                'price' => 15,
                'category' => 'Culture',
                'venue' => 'Centre Culturel',
            ],
            [
                'title' => 'Festival de cinéma',
                'description' => 'Un festival dédié aux films et aux œuvres cinématographiques.',
                'start' => '2027-06-15 10:00:00',
                'end' => '2027-06-15 20:00:00',
                'price' => 25,
                'category' => 'Culture',
                'venue' => 'Centre Culturel',
            ],
            [
                'title' => 'Marathon de Sousse',
                'description' => 'Une compétition sportive ouverte aux passionnés de course à pied.',
                'start' => '2027-07-10 08:00:00',
                'end' => '2027-07-10 13:00:00',
                'price' => 10,
                'category' => 'Sport',
                'venue' => 'Stade Olympique',
            ],
            [
                'title' => 'Atelier de photographie',
                'description' => 'Un atelier pratique pour apprendre les techniques de photographie.',
                'start' => '2027-08-05 09:00:00',
                'end' => '2027-08-05 16:00:00',
                'price' => 15,
                'category' => 'Culture',
                'venue' => 'Centre Culturel',
            ],
            [
                'title' => 'Salon des nouvelles technologies',
                'description' => 'Un salon présentant les innovations et les nouvelles technologies.',
                'start' => '2027-09-20 09:00:00',
                'end' => '2027-09-20 18:00:00',
                'price' => 30,
                'category' => 'Technology',
                'venue' => 'Technopole',
            ],
        ];

        foreach ($eventsData as $data) {
            $existingEvent = $manager->getRepository(Event::class)
                ->findOneBy([
                    'title' => $data['title'],
                ]);

            if ($existingEvent) {
                continue;
            }

            $event = new Event();
            $event->setTitle($data['title']);
            $event->setDescription($data['description']);
            $event->setStartDate(new \DateTime($data['start']));
            $event->setEndDate(new \DateTime($data['end']));
            $event->setBasePrice($data['price']);
            $event->setStatus('Published');
            $event->setCategory($categories[$data['category']]);
            $event->setVenue($venues[$data['venue']]);

            $manager->persist($event);
        }

        $manager->flush();
    }
}
