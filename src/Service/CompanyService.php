<?php


namespace App\Service;

use App\Entity\Application;
use App\Entity\Company;
use App\Repository\CompanyRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Exception;

class CompanyService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserRepository $userRepository,
        private CompanyRepository $companyRepository
    ) {
    }


    public function deleteCompany(Company $company): void
    {
        if (!$company instanceof Company) {
            throw new Exception("Data invalid: une instance de Company est attendu", 1);
        }

        $user = $this->userRepository->findOneBy(['company' => $company]);
        $this->companyRepository->removeCompany($company, $user);
        return;
    }

    public function removeCandidate(Application $application): void
    {
        if (!$application instanceof Application) {
            throw new Exception('Object of Application::class expected',1);
        }
        $this->companyRepository->removeCandidate($application);
        return;
    }
}