<?php


namespace App\Service;

use App\Entity\Company;
use Doctrine\ORM\EntityManagerInterface;
use Exception;

class CompanyService
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ){}


    public function deleteCompany(Company $company): void
    {
        if (!$company instanceof Company){
            throw new Exception("Data invalid: une instance de Company est attendu",1);
        }
        $this->entityManager->remove($company);
        $this->entityManager->flush();
        return;
    }
}