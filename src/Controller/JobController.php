<?php

namespace App\Controller;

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
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

#[Route('/job')]
final class JobController extends AbstractController
{
    #[Route(name: 'app_job_index', methods: ['GET'])]
    public function index(Request $request, JobRepository $jobRepository): Response
    {
        $keyword = trim((string) $request->query->get('keyword', ''));
        $city = trim((string) $request->query->get('city', ''));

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
            $queryBuilder
                ->andWhere('LOWER(job.city) LIKE :city OR LOWER(job.address) LIKE :city')
                ->setParameter('city', '%' . mb_strtolower($city) . '%');
        }

        return $this->render('job/index.html.twig', [
            'jobs' => $queryBuilder->getQuery()->getResult(),
            'keyword' => $keyword,
            'city' => $city,
        ]);
    }

    #[Route('/new', name: 'app_job_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_COMPANY')]
    public function new(Request $request, EntityManagerInterface $entityManager, TokenInterface $token, LoggerInterface $logger): Response
    {
        try {
            $getUser = $token->getUserIdentifier() ?? '';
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

    #[Route('/{id}', name: 'app_job_show', methods: ['GET'])]
    public function show(Job $job): Response
    {
        return $this->render('job/show.html.twig', [
            'job' => $job,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_job_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Job $job, EntityManagerInterface $entityManager, TokenInterface $token, LoggerInterface $logger): Response
    {
        try {
            $tokenUser = $token->getUserIdentifier();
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

            return $this->redirectToRoute('app_job_index', [], Response::HTTP_SEE_OTHER);
        }
    }

    #[Route('/{id}', name: 'app_job_delete', methods: ['POST'])]
    public function delete(Request $request, Job $job, EntityManagerInterface $entityManager, TokenInterface $token, LoggerInterface $logger): Response
    {
        try {
            $tokenUser = $token->getUserIdentifier();
            $user = $entityManager->getRepository(User::class)->findOneBy(['email' => $tokenUser]);

            if (!$user instanceof User || $job->getCompany() !== $user->getCompany()) {
                throw new Exception('Error Company not match', 1);
            }

            if ($this->isCsrfTokenValid('delete' . $job->getId(), $request->getPayload()->getString('_token'))) {
                $entityManager->remove($job);
                $entityManager->flush();
            }

            return $this->redirectToRoute('app_job_index', [], Response::HTTP_SEE_OTHER);
        } catch (\Throwable $th) {
            $logger->error($th->getMessage());

            return $this->redirectToRoute('app_job_index', [], Response::HTTP_SEE_OTHER);
        }
    }
}
