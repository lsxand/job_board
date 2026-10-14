<?php

namespace App\Controller;

use App\Entity\Company;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CompanyJobsController extends AbstractController
{
    #[Route('/company/{id}/jobs', name: 'app_company_jobs', methods: ['GET'])]
    public function index(Company $company): Response
    {
        return $this->render('company/jobs.html.twig', [
            'company' => $company,
            'jobs' => $company->getJobs(),
        ]);
    }
}
