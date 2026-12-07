<?php

namespace App\Repository;

use App\Entity\Event;
use App\Entity\Review;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Review>
 */
class ReviewRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Review::class);
    }

    /**
     * @return Review[]
     */
    public function findVisibleByEvent(Event $event): array
    {
        return $this->createQueryBuilder('r')
            ->innerJoin('r.user', 'u')
            ->addSelect('u')
            ->andWhere('r.event = :event')
            ->andWhere('r.isVisible = :visible')
            ->setParameter('event', $event)
            ->setParameter('visible', true)
            ->orderBy('r.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function getAverageRatingForEvent(Event $event): ?float
    {
        $avg = $this->createQueryBuilder('r')
            ->select('AVG(r.rating)')
            ->andWhere('r.event = :event')
            ->andWhere('r.isVisible = :visible')
            ->setParameter('event', $event)
            ->setParameter('visible', true)
            ->getQuery()
            ->getSingleScalarResult();

        return $avg !== null ? round((float) $avg, 1) : null;
    }

    public function findOneByUserAndEvent(User $user, Event $event): ?Review
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.user = :user')
            ->andWhere('r.event = :event')
            ->setParameter('user', $user)
            ->setParameter('event', $event)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function adminListQuery(?string $visibility = null, ?int $eventId = null, ?int $rating = null): QueryBuilder
    {
        $qb = $this->createQueryBuilder('r')
            ->innerJoin('r.user', 'u')
            ->innerJoin('r.event', 'e')
            ->addSelect('u', 'e')
            ->orderBy('r.createdAt', 'DESC');

        if ($visibility === 'visible') {
            $qb->andWhere('r.isVisible = :visible')->setParameter('visible', true);
        } elseif ($visibility === 'hidden') {
            $qb->andWhere('r.isVisible = :visible')->setParameter('visible', false);
        }

        if ($eventId !== null && $eventId > 0) {
            $qb->andWhere('e.id = :eventId')->setParameter('eventId', $eventId);
        }

        if ($rating !== null && $rating >= 1 && $rating <= 5) {
            $qb->andWhere('r.rating = :rating')->setParameter('rating', $rating);
        }

        return $qb;
    }
}
