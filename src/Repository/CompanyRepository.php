<?php

namespace App\Repository;

use App\Entity\Company;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Company>
 */
class CompanyRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Company::class);
    }

    public function registerCompany(Company $company): void {
        $this->getEntityManager()->persist($company);
        $this->getEntityManager()->flush();
    }

//    /**
//     * @return Company[] Returns an array of Company objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('c')
//            ->andWhere('c.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('c.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Company
//    {
//        return $this->createQueryBuilder('c')
//            ->andWhere('c.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }







    /**
     * Récupère les entreprises triées par nom
     * avec leurs offres chargées dans la même requête.
     *
     * @return Company[]
     */
    // public function findAllOrderedByNameWithJobs(): array
    // {
    //     return $this->createQueryBuilder('c')
    //         ->leftJoin('c.jobs', 'j')
    //         ->addSelect('j')
    //         ->orderBy('c.name', 'ASC')
    //         ->getQuery()
    //         ->getResult();
    // }
}
