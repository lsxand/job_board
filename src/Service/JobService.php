<?php

namespace App\Service;

use App\Entity\Job;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;


final class JobService
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
    }

    public function applyExist(Job $job, User $thisUser): bool
    {
        $applications = $job->getApplications();
        foreach ($applications as $application) {
            if ($application->getUser()?->getId() === $thisUser->getId()) {
                return true;
            }
        }
        return false;
    }
}
