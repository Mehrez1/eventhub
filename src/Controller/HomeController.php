<?php

namespace App\Controller;

use App\Repository\CategoryRepository;
use App\Repository\EventRepository;
use App\Repository\SpeakerRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(
        EventRepository $eventRepository,
        CategoryRepository $categoryRepository,
        SpeakerRepository $speakerRepository,
    ): Response {
        $now = new \DateTimeImmutable();

        $allUpcoming = $eventRepository->createQueryBuilder('e')
            ->leftJoin('e.category', 'c')
            ->leftJoin('e.venue', 'v')
            ->addSelect('c', 'v')
            ->andWhere('e.startDate >= :now')
            ->setParameter('now', $now)
            ->orderBy('e.startDate', 'ASC')
            ->setMaxResults(9)
            ->getQuery()
            ->getResult();

        $featuredEvents = array_slice($allUpcoming, 0, 3);
        $upcomingEvents = array_slice($allUpcoming, 3, 6);
        $categories = $categoryRepository->findAll();

        $upcomingCount = (int) $eventRepository->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->andWhere('e.startDate >= :now')
            ->setParameter('now', $now)
            ->getQuery()
            ->getSingleScalarResult();

        return $this->render('home/index.html.twig', [
            'featuredEvents' => $featuredEvents,
            'upcomingEvents' => $upcomingEvents,
            'categories' => $categories,
            'upcomingCount' => $upcomingCount,
            'speakersCount' => $speakerRepository->count([]),
        ]);
    }
}
