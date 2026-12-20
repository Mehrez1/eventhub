<?php

namespace App\Controller\Admin;

use App\Repository\CategoryRepository;
use App\Repository\EventRepository;
use App\Enum\ReservationStatus;
use App\Repository\ReservationRepository;
use App\Repository\ReviewRepository;
use App\Repository\SpeakerRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin', name: 'admin_dashboard')]
#[IsGranted('ROLE_ADMIN')]
class DashboardController extends AbstractController
{
    public function __invoke(
        UserRepository $users,
        EventRepository $events,
        CategoryRepository $categories,
        SpeakerRepository $speakers,
        ReviewRepository $reviews,
        ReservationRepository $reservations,
    ): Response {
        $perMonth = $users->registrationsPerMonth();

        // Événements par catégorie (requête paramétrée Doctrine)
        $categoryStats = $categories->createQueryBuilder('c')
            ->select('c.name AS name, COUNT(e.id) AS total')
            ->leftJoin('c.events', 'e')
            ->groupBy('c.id')
            ->orderBy('total', 'DESC')
            ->getQuery()
            ->getArrayResult();

        $categoryLabels = array_column($categoryStats, 'name');
        $categoryValues = array_map('intval', array_column($categoryStats, 'total'));

        // Prochains événements
        $upcomingEvents = $events->createQueryBuilder('e')
            ->leftJoin('e.category', 'c')
            ->leftJoin('e.venue', 'v')
            ->addSelect('c', 'v')
            ->andWhere('e.startDate >= :now')
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('e.startDate', 'ASC')
            ->setMaxResults(5)
            ->getQuery()
            ->getResult();

        // Derniers avis
        $recentReviews = $reviews->createQueryBuilder('r')
            ->innerJoin('r.user', 'u')
            ->innerJoin('r.event', 'e')
            ->addSelect('u', 'e')
            ->orderBy('r.createdAt', 'DESC')
            ->setMaxResults(5)
            ->getQuery()
            ->getResult();

        // Note moyenne globale des avis visibles
        $avgRating = $reviews->createQueryBuilder('r')
            ->select('AVG(r.rating)')
            ->andWhere('r.isVisible = :visible')
            ->setParameter('visible', true)
            ->getQuery()
            ->getSingleScalarResult();

        // Statistiques de réservations (requêtes paramétrées dans le repository)
        $monthly = $reservations->monthlyStats();
        $topEvents = $reservations->topEvents();
        $soldByCategory = $reservations->soldByCategory();
        $fill = $reservations->fillRates();

        return $this->render('admin/dashboard.html.twig', [
            'totalReservations' => $reservations->countNotCancelled(),
            'pendingReservations' => $reservations->countByStatus(ReservationStatus::PENDING),
            'totalRevenue' => $reservations->sumConfirmedRevenue(),
            'overallFillRate' => $fill['overall'],
            'resMonthLabels' => $monthly['labels'],
            'resMonthCounts' => $monthly['counts'],
            'resMonthRevenue' => $monthly['revenue'],
            'topEventLabels' => array_column($topEvents, 'title'),
            'topEventValues' => array_map('intval', array_column($topEvents, 'sold')),
            'soldCategoryLabels' => array_column($soldByCategory, 'name'),
            'soldCategoryValues' => array_map('intval', array_column($soldByCategory, 'sold')),
            'fillLabels' => array_column($fill['events'], 'title'),
            'fillValues' => array_column($fill['events'], 'rate'),
            'totalUsers' => $users->countAll(),
            'activeUsers' => $users->countByActive(true),
            'inactiveUsers' => $users->countByActive(false),
            'newThisMonth' => $users->countSince(new \DateTimeImmutable('first day of this month midnight')),
            'monthLabels' => array_keys($perMonth),
            'monthValues' => array_values($perMonth),
            'totalEvents' => $events->count([]),
            'totalSpeakers' => $speakers->count([]),
            'totalReviews' => $reviews->count([]),
            'avgRating' => $avgRating !== null ? round((float) $avgRating, 1) : null,
            'categoryLabels' => $categoryLabels,
            'categoryValues' => $categoryValues,
            'upcomingEvents' => $upcomingEvents,
            'recentReviews' => $recentReviews,
        ]);
    }
}
