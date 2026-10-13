<?php

namespace App\Controller;

use App\Repository\CompanyRepository;
use App\Repository\JobRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PublicController extends AbstractController
{
    #[Route('/', name: 'job.index', methods: ['GET'])]
    public function jobs(
        Request $request,
        JobRepository $jobRepository
    ): Response {
        $keyword = trim((string) $request->query->get('keyword', ''));
        $city = trim((string) $request->query->get('city', ''));

        $queryBuilder = $jobRepository->createQueryBuilder('j')
            ->leftJoin('j.id_company', 'c')
            ->addSelect('c');

        if ($keyword !== '') {
            $queryBuilder
                ->andWhere(
                    'LOWER(j.title) LIKE :keyword
                    OR LOWER(j.description) LIKE :keyword
                    OR LOWER(c.name) LIKE :keyword'
                )
                ->setParameter(
                    'keyword',
                    '%' . mb_strtolower($keyword) . '%'
                );
        }

        if ($city !== '') {
            $queryBuilder
                ->andWhere(
                    'LOWER(j.city) LIKE :city
                    OR LOWER(j.address) LIKE :city'
                )
                ->setParameter(
                    'city',
                    '%' . mb_strtolower($city) . '%'
                );
        }

        $jobs = $queryBuilder
            ->orderBy('j.id', 'DESC')
            ->getQuery()
            ->getResult();

        return $this->render('job/index.html.twig', [
            'jobs' => $jobs,
            'keyword' => $keyword,
            'city' => $city,
        ]);
    }

    #[Route('/entreprises', name: 'company.public_index', methods: ['GET'])]
    public function companies(
        CompanyRepository $companyRepository
    ): Response {
        $connection = $companyRepository->getEntityManager()->getConnection();

        // Diagnostic : forcer une nouvelle connexion en contexte HTTP.
        $connection->close();
        $connection->connect();

        $companies = $companyRepository->findAllOrderedByNameWithJobs();
        $sqlCount = (int) $connection->fetchOne('SELECT COUNT(*) FROM company');

        $response = $this->render('company/index.html.twig', [
            'companies' => $companies,
        ]);

        $response->headers->set(
            'X-JobBoard-Companies-Count',
            (string) count($companies)
        );
        $response->headers->set(
            'X-JobBoard-SQL-Count',
            (string) $sqlCount
        );
        $response->headers->set(
            'X-JobBoard-Database',
            (string) $connection->fetchOne('SELECT current_database()')
        );
        $response->headers->set(
            'X-JobBoard-DB-Server',
            (string) $connection->fetchOne('SELECT inet_server_addr()')
        );

        return $response;
    }

    #[Route('/a-propos', name: 'page.about', methods: ['GET'])]
    public function about(): Response
    {
        return $this->render('pages/about.html.twig');
    }
}
