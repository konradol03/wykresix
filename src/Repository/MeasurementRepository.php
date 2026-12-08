<?php

namespace App\Repository;

use App\Entity\Measurement;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Measurement>
 */
class MeasurementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Measurement::class);
    }

    /**
     * @return array<string, int>
     */
    public function getDailyActivityForUser(\App\Entity\User $user, \DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        $rows = $this->createQueryBuilder('m')
            ->select('m.date AS measurementDate')
            ->addSelect('COUNT(m.id) AS activityCount')
            ->join('m.category', 'c')
            ->andWhere('c.user = :user')
            ->andWhere('m.date >= :from')
            ->andWhere('m.date <= :to')
            ->setParameter('user', $user)
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->groupBy('m.date')
            ->getQuery()
            ->getResult();

        $activity = [];
        foreach ($rows as $row) {
            $date = $row['measurementDate'];
            $activity[$date->format('Y-m-d')] = (int) $row['activityCount'];
        }

        return $activity;
    }

    public function findByDates($category, $from, $to): array
    {
        return $this->createQueryBuilder('m')
            ->andWhere('m.category = :category')
            ->andWhere('m.date >= :from')
            ->andWhere('m.date <= :to')
            ->setParameter('category', $category)
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->orderBy('m.date', 'DESC')
            ->getQuery()
            ->getResult()
            ;
    }
//    /**
//     * @return Measurement[] Returns an array of Measurement objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('m')
//            ->andWhere('m.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('m.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Measurement
//    {
//        return $this->createQueryBuilder('m')
//            ->andWhere('m.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
