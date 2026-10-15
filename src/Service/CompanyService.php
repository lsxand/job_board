<?php


namespace App\Service;

use App\Entity\Company;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Exception;

class CompanyService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserRepository $userRepository
    ) {
    }


    public function deleteCompany(Company $company): void
    {
        if (!$company instanceof Company) {
            throw new Exception("Data invalid: une instance de Company est attendu", 1);
        }

        $user = $this->userRepository->findOneBy(['company' => $company]);
        $this->entityManager->remove($company);
        $this->entityManager->remove($user);
        $this->entityManager->flush();

    }
}