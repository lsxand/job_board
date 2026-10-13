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

    /**
     * Récupère les entreprises triées par nom
     * avec leurs offres chargées dans la même requête.
     *
     * @return Company[]
     */
    public function findAllOrderedByNameWithJobs(): array
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.jobs', 'j')
            ->addSelect('j')
            ->orderBy('c.name', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
