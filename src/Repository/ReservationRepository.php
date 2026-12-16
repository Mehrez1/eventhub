<?php

namespace App\Repository;

use App\Entity\Reservation;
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
