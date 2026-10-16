<?php

namespace App\Controller;

use App\Entity\Application;
use App\Entity\Company;
use App\Service\ApplicationService;
use App\Service\JobService;
use DateTimeImmutable;
use Exception;
use App\Entity\Job;
use App\Entity\User;
use App\Form\JobType;
use Psr\Log\LoggerInterface;
use App\Repository\JobRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

#[Route('/job')]
final class JobController extends AbstractController
{
    #[Route(name: 'app_job_index', methods: ['GET'])]
    public function index(Request $request, JobRepository $jobRepository): Response
    {
        $keyword = trim((string) $request->query->get('keyword', ''));
        $city = trim((string) $request->query->get('city', ''));

        $availableTypes = [
            'CDI', 'CDD', 'Alternance', 'Stage', 'Intérim', 'Freelance',
        ];

        $types = array_values(array_intersect(
            $availableTypes,
            (array) $request->query->all('type')
        ));

        // Compteurs réels par type, indépendants des cases cochées.
        $countQueryBuilder = $jobRepository->createQueryBuilder('countJob')
            ->select('LOWER(countJob.type) AS contractType, COUNT(countJob.id) AS total')
            ->leftJoin('countJob.id_company', 'countCompany');

        if ($keyword !== '') {
            $countQueryBuilder
                ->andWhere(
                    'LOWER(countJob.title) LIKE :countKeyword
                    OR LOWER(countJob.description) LIKE :countKeyword
                    OR LOWER(countCompany.name) LIKE :countKeyword'
                )
                ->setParameter('countKeyword', '%' . mb_strtolower($keyword) . '%');
        }

        if ($city !== '') {
            $cityCondition = 'LOWER(countJob.city) LIKE :countCity OR LOWER(countJob.address) LIKE :countCity';
            $countQueryBuilder->setParameter('countCity', '%' . mb_strtolower($city) . '%');

            if (ctype_digit($city)) {
                $cityCondition .= ' OR countJob.postal_code = :countPostalCode';
                $countQueryBuilder->setParameter('countPostalCode', (int) $city);
            }

            $countQueryBuilder->andWhere($cityCondition);
        }

        $countQueryBuilder->groupBy('countJob.type');

        $typeCounts = [];
        foreach ($countQueryBuilder->getQuery()->getArrayResult() as $countRow) {
            $typeCounts[mb_strtolower($countRow['contractType'])] = (int) $countRow['total'];
        }

        $queryBuilder = $jobRepository->createQueryBuilder('job')
            ->leftJoin('job.id_company', 'company')
            ->addSelect('company')
            ->orderBy('job.id', 'DESC');

        if ($keyword !== '') {
            $queryBuilder
                ->andWhere(
                    'LOWER(job.title) LIKE :keyword
                    OR LOWER(job.description) LIKE :keyword
                    OR LOWER(company.name) LIKE :keyword'
                )
                ->setParameter('keyword', '%' . mb_strtolower($keyword) . '%');
        }

        if ($city !== '') {
            $cityCondition = 'LOWER(job.city) LIKE :city OR LOWER(job.address) LIKE :city';
            $queryBuilder->setParameter('city', '%' . mb_strtolower($city) . '%');

            if (ctype_digit($city)) {
                $cityCondition .= ' OR job.postal_code = :postalCode';
                $queryBuilder->setParameter('postalCode', (int) $city);
            }

            $queryBuilder->andWhere($cityCondition);
        }

        if ($types !== []) {
            $queryBuilder
                ->andWhere('LOWER(job.type) IN (:types)')
                ->setParameter(
                    'types',
                    array_map('mb_strtolower', $types)
                );
        }

        return $this->render('job/index.html.twig', [
            'jobs' => $queryBuilder->getQuery()->getResult(),
            'keyword' => $keyword,
            'city' => $city,
            'types' => $types,
            'typeCounts' => $typeCounts,
        ]);
    }

    #[Route('/new', name: 'app_job_new', methods: ['GET', 'POST'])]
    #[IsGranted(new Expression('is_granted("ROLE_ADMIN") or is_granted("ROLE_COMPANY")'))]
    public function new(Request $request, EntityManagerInterface $entityManager, LoggerInterface $logger): Response
    {
        try {
            $getUser = $this->getUser()->getUserIdentifier();
            $user = $entityManager->getRepository(User::class)->findOneBy(['email' => $getUser]);

            if (!$user instanceof User || $user->getCompany() === null) {
                throw new Exception('Error Processing Request', 1);
            }

            $job = new Job();
            $job->setCompany($user->getCompany());
            $form = $this->createForm(JobType::class, $job);
            $form->handleRequest($request);

            if ($form->isSubmitted() && $form->isValid()) {
                $entityManager->persist($job);
                $entityManager->flush();

                return $this->redirectToRoute('app_job_index', [], Response::HTTP_SEE_OTHER);
            }

            return $this->render('job/new.html.twig', [
                'job' => $job,
                'form' => $form,
            ]);
        } catch (\Throwable $th) {
            $logger->error($th->getMessage());

            return $this->redirectToRoute('app_job_index', [], Response::HTTP_SEE_OTHER);
        }
    }

    #[Route('/{id}', name: 'app_job_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Job $job, EntityManagerInterface $entityManager): Response
    {
        return $this->render('job/show.html.twig', [
            'job' => $job,
            'allJobs' => $entityManager->getRepository(Job::class)->findAll(),
        ]);
    }

    #[Route('/{id}/edit', name: 'app_job_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted(new Expression('is_granted("ROLE_ADMIN") or is_granted("ROLE_COMPANY")'))]
    public function edit(Request $request, Job $job, EntityManagerInterface $entityManager, LoggerInterface $logger): Response
    {
        try {
            $tokenUser = $this->getUser()->getUserIdentifier();
            $user = $entityManager->getRepository(User::class)->findOneBy(['email' => $tokenUser]);

            if (!$user instanceof User || $job->getCompany() !== $user->getCompany()) {
                throw new Exception('Error Company not match', 1);
            }

            $form = $this->createForm(JobType::class, $job);
            $form->handleRequest($request);

            if ($form->isSubmitted() && $form->isValid()) {
                $entityManager->flush();

                return $this->redirectToRoute('app_job_index', [], Response::HTTP_SEE_OTHER);
            }

            return $this->render('job/edit.html.twig', [
                'job' => $job,
                'form' => $form,
            ]);
        } catch (\Throwable $th) {
            $logger->error($th->getMessage());
            $this->addFlash('error', $this->createAccessDeniedException('Invalid CSRF token.'));
            return $this->redirectToRoute('app_job_index', [], Response::HTTP_SEE_OTHER);
        }
    }

    #[Route('/{id}', name: 'app_job_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    #[IsGranted(new Expression('is_granted("ROLE_ADMIN") or is_granted("ROLE_COMPANY")'))]
    public function delete(Request $request, Job $job, EntityManagerInterface $entityManager, LoggerInterface $logger): Response
    {
        try {
            $tokenUser = $this->getUser()->getUserIdentifier();
            $user = $entityManager->getRepository(User::class)->findOneBy(['email' => $tokenUser]);
            
            foreach ($user->getRoles() as $key => $value) {
                if ($value == 'ROLE_ADMIN') {
                    $entityManager->remove($job);
                    $entityManager->flush();
                }
            }

            if ($job->getCompany() !== $user->getCompany()) {
                throw new Exception('Error Company not match', 1);
            }

            if ($this->isCsrfTokenValid('delete' . $job->getId(), $request->getPayload()->getString('_token'))) {
                $entityManager->remove($job);
                $entityManager->flush();
            }

            return $this->redirectToRoute('app_job_index');
        } catch (\Throwable $th) {
            $logger->error($th->getMessage());
            return $this->redirectToRoute('app_job_index', [], Response::HTTP_SEE_OTHER);
        }
    }


    #[Route('/{id}/apply', name: 'app_job_apply', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function apply(Request $request, EntityManagerInterface $entityManager, ApplicationService $applicationService, Job $job, JobService $jobService): Response
    {
        if (!$this->isCsrfTokenValid('apply' . $job->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }
        if ($jobService->applyExist($job, $this->getUser())) {
            return $this->render('job/show.html.twig', [
                'application' => '',
                'job' => $job,
                'succes' => '',
                'error' => 'You already apply to this job.'
            ]);
        }

        $application = new Application();
        $company = $entityManager->getRepository(Company::class)->find($request->request->get('company')) ?? '';

        if (!empty($company) && $applicationService->jobOwnedByCompany($company, $job)) {
            $application->setCreatedAt(new DateTimeImmutable());
            $application->setUser($this->getUser());
            $application->setJob($job);
            $application->setCompany($job->getCompany());
            $entityManager->persist($application);
            $entityManager->flush();


            $user = $entityManager->getRepository(User::class)->findOneBy(['email' => $this->getUser()->getUserIdentifier()]);
            $user->addApplication($application);
            return $this->render('job/show.html.twig', [
                'application' => $application,
                'job' => $job,
                'succes' => 'Success',
                'error' => ''
            ]);
        }
        return $this->render('job/show.html.twig', [
            'application' => $application,
            'job' => $job,
            'succes' => '',
            'error' => 'Job apply failed'
        ]);

    }
}
