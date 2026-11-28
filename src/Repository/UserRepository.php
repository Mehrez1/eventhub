<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;
use Doctrine\ORM\QueryBuilder;
/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    /**
     * Used to upgrade (rehash) the user's password automatically over time.
     */
    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }
    public function searchQuery(?string $q): QueryBuilder
{
    $qb = $this->createQueryBuilder('u')
        ->orderBy('u.createdAt', 'DESC');

    if ($q !== null && $q !== '') {
        $qb->andWhere('u.email LIKE :q OR u.firstName LIKE :q OR u.lastName LIKE :q OR u.phone LIKE :q')
            ->setParameter('q', '%' . addcslashes($q, '%_') . '%');
    }

    return $qb;
}
public function countAll(): int
{
    return (int) $this->createQueryBuilder('u')
        ->select('COUNT(u.id)')
        ->getQuery()
        ->getSingleScalarResult();
}

public function countByActive(bool $active): int
{
    return (int) $this->createQueryBuilder('u')
        ->select('COUNT(u.id)')
        ->where('u.isActive = :active')
        ->setParameter('active', $active)
        ->getQuery()
        ->getSingleScalarResult();
}

public function countSince(\DateTimeImmutable $since): int
{
    return (int) $this->createQueryBuilder('u')
        ->select('COUNT(u.id)')
        ->where('u.createdAt >= :since')
        ->setParameter('since', $since)
        ->getQuery()
        ->getSingleScalarResult();
}

/**
 * @return array<string,int> ex. ['2026-01' => 4, '2026-02' => 7, ...] sur 12 mois
 */
public function registrationsPerMonth(): array
{
    $start = (new \DateTimeImmutable('first day of this month midnight'))->modify('-11 months');

    $counts = [];
    for ($i = 0; $i < 12; $i++) {
        $counts[$start->modify("+$i months")->format('Y-m')] = 0;
    }

    $rows = $this->createQueryBuilder('u')
        ->select('u.createdAt')
        ->where('u.createdAt >= :start')
        ->setParameter('start', $start)
        ->getQuery()
        ->getArrayResult();

    foreach ($rows as $row) {
        $key = $row['createdAt']->format('Y-m');
        if (isset($counts[$key])) {
            $counts[$key]++;
        }
    }

    return $counts;
}
    //    /**
    //     * @return User[] Returns an array of User objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('u')
    //            ->andWhere('u.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('u.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?User
    //    {
    //        return $this->createQueryBuilder('u')
    //            ->andWhere('u.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
