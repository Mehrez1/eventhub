<?php

namespace App\Controller;

use App\Repository\CategoryRepository;
use App\Repository\EventRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(EventRepository $eventRepository, CategoryRepository $categoryRepository): Response
    {
        $now = new \DateTimeImmutable();

        $upcomingEvents = $eventRepository->createQueryBuilder('e')
            ->leftJoin('e.category', 'c')
            ->leftJoin('e.venue', 'v')
            ->addSelect('c', 'v')
            ->andWhere('e.startDate >= :now')
            ->setParameter('now', $now)
            ->orderBy('e.startDate', 'ASC')
            ->setMaxResults(6)
            ->getQuery()
            ->getResult();

        $featuredEvents = array_slice($upcomingEvents, 0, 3);
        $categories = $categoryRepository->findAll();

        return $this->render('home/index.html.twig', [
            'featuredEvents' => $featuredEvents,
            'upcomingEvents' => $upcomingEvents,
            'categories' => $categories,
        ]);
    }
}
