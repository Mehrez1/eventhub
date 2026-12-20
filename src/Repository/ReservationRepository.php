<?php

namespace App\Repository;

use App\Entity\Reservation;
use App\Entity\TicketType;
use App\Entity\User;
use App\Enum\ReservationStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Reservation>
 */
class ReservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reservation::class);
    }

    /**
     * @return Reservation[]
     */
    public function findByUserOrdered(User $user): array
    {
        return $this->createQueryBuilder('r')
            ->innerJoin('r.ticketType', 't')
            ->innerJoin('t.event', 'e')
            ->leftJoin('r.payment', 'p')
            ->addSelect('t', 'e', 'p')
            ->andWhere('r.user = :user')
            ->setParameter('user', $user)
            ->orderBy('r.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function adminListQuery(?string $status = null, string $search = ''): QueryBuilder
    {
        $qb = $this->createQueryBuilder('r')
            ->innerJoin('r.user', 'u')
            ->innerJoin('r.ticketType', 't')
            ->innerJoin('t.event', 'e')
            ->leftJoin('r.payment', 'p')
            ->addSelect('u', 't', 'e', 'p')
            ->orderBy('r.createdAt', 'DESC');

        if ($status !== null && $status !== '') {
            $enum = ReservationStatus::tryFrom($status);
            if ($enum !== null) {
                $qb->andWhere('r.status = :status')->setParameter('status', $enum);
            }
        }

        if ($search !== '') {
            $qb->andWhere('r.reference LIKE :q OR u.email LIKE :q OR e.title LIKE :q')
               ->setParameter('q', '%' . $search . '%');
        }

        return $qb;
    }

    public function countPendingByUser(User $user): int
    {
        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->andWhere('r.user = :user')
            ->andWhere('r.status = :status')
            ->setParameter('user', $user)
            ->setParameter('status', ReservationStatus::PENDING)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Réservations en attente de paiement créées avant la date donnée.
     *
     * @return Reservation[]
     */
    public function findExpiredPending(\DateTimeImmutable $before, int $limit = 50): array
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.status = :status')
            ->andWhere('r.createdAt < :before')
            ->setParameter('status', ReservationStatus::PENDING)
            ->setParameter('before', $before)
            ->orderBy('r.createdAt', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function countByStatus(ReservationStatus $status): int
    {
        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->andWhere('r.status = :status')
            ->setParameter('status', $status)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countNotCancelled(): int
    {
        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->andWhere('r.status <> :cancelled')
            ->setParameter('cancelled', ReservationStatus::CANCELLED)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Réservations (non annulées) et chiffre d'affaires (confirmées) sur les derniers mois.
     *
     * @return array{labels: string[], counts: int[], revenue: float[]}
     */
    public function monthlyStats(int $months = 12): array
    {
        $start = (new \DateTimeImmutable('first day of this month midnight'))->modify('-' . ($months - 1) . ' months');

        $keys = [];
        for ($i = 0; $i < $months; $i++) {
            $keys[] = $start->modify("+$i months")->format('Y-m');
        }
        $counts = array_fill_keys($keys, 0);
        $revenue = array_fill_keys($keys, 0.0);

        $created = $this->createQueryBuilder('r')
            ->select('r.createdAt AS createdAt')
            ->andWhere('r.status <> :cancelled')
            ->andWhere('r.createdAt >= :start')
            ->setParameter('cancelled', ReservationStatus::CANCELLED)
            ->setParameter('start', $start)
            ->getQuery()
            ->getArrayResult();
        foreach ($created as $row) {
            $key = $row['createdAt']->format('Y-m');
            if (isset($counts[$key])) {
                $counts[$key]++;
            }
        }

        $paid = $this->createQueryBuilder('r')
            ->select('r.createdAt AS createdAt, r.total AS total')
            ->andWhere('r.status = :confirmed')
            ->andWhere('r.createdAt >= :start')
            ->setParameter('confirmed', ReservationStatus::CONFIRMED)
            ->setParameter('start', $start)
            ->getQuery()
            ->getArrayResult();
        foreach ($paid as $row) {
            $key = $row['createdAt']->format('Y-m');
            if (isset($revenue[$key])) {
                $revenue[$key] += (float) $row['total'];
            }
        }

        return [
            'labels' => $keys,
            'counts' => array_values($counts),
            'revenue' => array_map(static fn (float $v): float => round($v, 2), array_values($revenue)),
        ];
    }

    /**
     * Événements les plus réservés (billets non annulés).
     *
     * @return array<int, array{title: string, sold: string}>
     */
    public function topEvents(int $limit = 5): array
    {
        return $this->createQueryBuilder('r')
            ->select('e.title AS title, SUM(r.quantity) AS sold')
            ->innerJoin('r.ticketType', 't')
            ->innerJoin('t.event', 'e')
            ->andWhere('r.status <> :cancelled')
            ->setParameter('cancelled', ReservationStatus::CANCELLED)
            ->groupBy('e.id')
            ->orderBy('sold', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getArrayResult();
    }

    /**
     * Billets réservés par catégorie d'événement.
     *
     * @return array<int, array{name: string, sold: string}>
     */
    public function soldByCategory(): array
    {
        return $this->createQueryBuilder('r')
            ->select('c.name AS name, SUM(r.quantity) AS sold')
            ->innerJoin('r.ticketType', 't')
            ->innerJoin('t.event', 'e')
            ->innerJoin('e.category', 'c')
            ->andWhere('r.status <> :cancelled')
            ->setParameter('cancelled', ReservationStatus::CANCELLED)
            ->groupBy('c.id')
            ->orderBy('sold', 'DESC')
            ->getQuery()
            ->getArrayResult();
    }

    /**
     * Taux de remplissage = billets réservés / (réservés + restants).
     *
     * @return array{events: array<int, array{title: string, rate: float}>, overall: float}
     */
    public function fillRates(int $limit = 6): array
    {
        $em = $this->getEntityManager();

        $remaining = $em->createQueryBuilder()
            ->select('e.id AS eid, e.title AS title, SUM(t.quantityAvailable) AS remaining')
            ->from(TicketType::class, 't')
            ->innerJoin('t.event', 'e')
            ->groupBy('e.id')
            ->getQuery()
            ->getArrayResult();

        $sold = $em->createQueryBuilder()
            ->select('e.id AS eid, SUM(r.quantity) AS sold')
            ->from(Reservation::class, 'r')
            ->innerJoin('r.ticketType', 't')
            ->innerJoin('t.event', 'e')
            ->andWhere('r.status <> :cancelled')
            ->setParameter('cancelled', ReservationStatus::CANCELLED)
            ->groupBy('e.id')
            ->getQuery()
            ->getArrayResult();

        $soldById = array_column($sold, 'sold', 'eid');
        $rows = [];
        $totalSold = 0;
        $totalCapacity = 0;
        foreach ($remaining as $row) {
            $s = (int) ($soldById[$row['eid']] ?? 0);
            $capacity = $s + (int) $row['remaining'];
            if ($capacity <= 0) {
                continue;
            }
            $totalSold += $s;
            $totalCapacity += $capacity;
            $rows[] = ['title' => (string) $row['title'], 'rate' => round($s / $capacity * 100, 1)];
        }
        usort($rows, static fn (array $a, array $b): int => $b['rate'] <=> $a['rate']);

        return [
            'events' => array_slice($rows, 0, $limit),
            'overall' => $totalCapacity > 0 ? round($totalSold / $totalCapacity * 100, 1) : 0.0,
        ];
    }

    public function sumConfirmedRevenue(): float
    {
        $sum = $this->createQueryBuilder('r')
            ->select('SUM(r.total)')
            ->andWhere('r.status = :status')
            ->setParameter('status', ReservationStatus::CONFIRMED)
            ->getQuery()
            ->getSingleScalarResult();

        return $sum !== null ? (float) $sum : 0.0;
    }
}
