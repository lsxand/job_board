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
use Symfony\Component\ExpressionLanguage\Expression;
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
        $type = trim((string) $request->query->get('type', ''));
        $schedule = trim((string) $request->query->get('schedule', ''));

        $availableRegions = [
            'Bretagne' => [[22000, 22999], [29000, 29999], [35000, 35999], [56000, 56999]],
            'Île-de-France' => [[75000, 75999], [77000, 77999], [78000, 78999], [91000, 91999], [92000, 92999], [93000, 93999], [94000, 94999], [95000, 95999]],
            'Pays de la Loire' => [[44000, 44999], [49000, 49999], [53000, 53999], [72000, 72999], [85000, 85999]],
        ];

        $regions = array_values(array_intersect(
            array_keys($availableRegions),
            (array) $request->query->all('region')
        ));

        $queryBuilder = $jobRepository->createQueryBuilder('job')
            ->leftJoin('job.id_company', 'company')
            ->addSelect('company')
            ->orderBy('job.id', 'DESC');

        if ($keyword !== '') {
            $queryBuilder
                ->andWhere('LOWER(job.title) LIKE :keyword OR LOWER(job.description) LIKE :keyword OR LOWER(company.name) LIKE :keyword')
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

        if ($type !== '') {
            $queryBuilder
                ->andWhere('LOWER(job.type) LIKE :type')
                ->setParameter('type', '%' . mb_strtolower($type) . '%');
        }

        if ($schedule !== '') {
            $queryBuilder
                ->andWhere('LOWER(job.schedule) LIKE :schedule')
                ->setParameter('schedule', '%' . mb_strtolower($schedule) . '%');
        }

        if ($regions !== []) {
            $regionConditions = [];

            foreach ($regions as $index => $region) {
                $ranges = $availableRegions[$region];
                $rangeConditions = [];

                foreach ($ranges as $rangeIndex => [$minimum, $maximum]) {
                    $minParameter = "regionMin{$index}_{$rangeIndex}";
                    $maxParameter = "regionMax{$index}_{$rangeIndex}";

                    $rangeConditions[] = "(job.postal_code >= :{$minParameter} AND job.postal_code <= :{$maxParameter})";
                    $queryBuilder
                        ->setParameter($minParameter, $minimum)
                        ->setParameter($maxParameter, $maximum);
                }

                $regionConditions[] = '(' . implode(' OR ', $rangeConditions) . ')';
            }

            $queryBuilder->andWhere('(' . implode(' OR ', $regionConditions) . ')');
        }

        return $this->render('job/index.html.twig', [
            'jobs' => $queryBuilder->getQuery()->getResult(),
            'keyword' => $keyword,
            'city' => $city,
            'type' => $type,
            'schedule' => $schedule,
            'regions' => $regions,
        ]);
    }

    #[Route('/new', name: 'app_job_new', methods: ['GET', 'POST'])]
    // #[IsGranted(new Expression('is_granted("ROLE_ADMIN") or is_granted("ROLE_COMPANY")'))]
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
                $entityManager->persist($job);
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
                if ($value == 'ROLE_ADMIN' && $this->isCsrfTokenValid('delete' . $job->getId(), $request->getPayload()->getString('_token'))) {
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
