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
        $user  = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $thisUser->getUserIdentifier()]);
        foreach ($applications as $application) {
            if ($application->getId() === $user->getId()) {
                return true;
            }
        }
        return false;
    }
}
