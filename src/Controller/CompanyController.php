<?php

namespace App\Controller;

use App\Entity\Company;
use App\Repository\CompanyRepository;
use App\Service\CompanyService;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/company')]
final class CompanyController extends AbstractController
{
    #[Route('/', name: 'app_company_index', methods: ['GET'])]
    public function getAllCompany(CompanyRepository $companyRepository): Response
    {
        return $this->render('company/index.html.twig', [
            'companies' => $companyRepository->findAll(),
        ]);
    }

    #[Route('/{id}', name: 'app_company_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Company $company): Response
    {
        return $this->render('company/show.html.twig', [
            'company' => $company,
        ]);
    }

    #[Route('/{id}/jobs', name: 'app_company_jobs', methods: ['GET'])]
    public function index(Company $company): Response
    {
        return $this->render('company/jobs.html.twig', [
            'company' => $company,
            'jobs' => $company->getJobs(),
        ]);
    }

    #[Route('/{id}/delete', name: 'app_admin_company_delete', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function deleteCompany(Company $company, Request $request, CompanyService $companyService, CompanyRepository $companyRepository, LoggerInterface $logger): Response
    {
        try {
            if (!$this->isCsrfTokenValid('delete' . $company->getId(), $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Token CSRF invalide.');
            }
            // dd($company);

            if (!$this->isGranted('ROLE_ADMIN')) {
                throw $this->createAccessDeniedException('Vous ne pouvez supprimé cette company.');
            }

            $companyService->deleteCompany($company);
            return $this->redirectToRoute('app_company_index');

        } catch (\Throwable $th) {
            //throw $th;
            $logger->error(sprintf('Delete comany admin route: ', $th->getMessage()));
            return $this->render('company/index.html.twig', [
                'error' => 'Error: ' . $th->getMessage(),
                'companies' => $companyRepository->findAll()
            ]);
        }

    }
}
