<?php 

namespace App\Service;

use App\Entity\Company;
use App\Entity\Job;
use Psr\Log\LoggerInterface;

final class ApplicationService
{
    public function __construct(
        private LoggerInterface $logger
        )
    {
    }

    public function jobOwnedByCompany(Company $company, Job $job): bool {
        try {
            $owned = false;
            foreach ($company->getJobs()->getValues() as $key => $value) {
                if ($value->getId() == $job->getId()) {
                    $owned = true;
                }
            }
            return $owned;
            } catch (\Throwable $th) {
                $this->logger->error($th->getMessage());
                return false;
        }
    }
}
