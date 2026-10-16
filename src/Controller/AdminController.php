<?php

namespace App\Controller;

use App\Entity\Job;
use App\Form\JobType;
use App\Repository\CompanyRepository;
use App\Repository\UserRepository;
use App\Service\SecurityService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;


#[Route(path: "/admin", name: "app_admin")]
final class AdminController extends AbstractController
{
    // #[Route('/admin', name: 'app_admin_index')]
    // #[IsGranted('ROLE_ADMIN')]
    // public function index(): Response
    // {
    //     return $this->render('admin/index.html.twig', [
    //         'controller_name' => 'AdminController',
    //     ]);
    // }

    #[Route('/new/user', name: 'app_admin_new_user')]
    #[IsGranted('ROLE_ADMIN')]
    public function newUser(Request $request, SecurityService $securityService, LoggerInterface $logger, UserRepository $userRepository): Response
    {
        if (!$request->isMethod('POST')) {
            return $this->render('security/register.html.twig', ['error' => null]);
        }
        if (!$this->isCsrfTokenValid('register', $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }
        try {
            $data = $request->request->all();
            foreach ($data as $key => $value) {
                $data[$key] = htmlspecialchars(trim($value));
            }

            if (empty($request->request->get('name')) && empty($request->request->get('siret'))) {

                $securityService->registerUser($request->request->all());
                return $this->redirectToRoute('app_admin_users', ['users' => $userRepository->findAll()]);
            }
            $securityService->registerCompany($request->request->all());
            return $this->redirectToRoute('app_admin_users', ['users' => $userRepository->findAll()]);

        } catch (\Throwable $th) {
            $logger->error('Error during user registration: ' . $th->getMessage(), ['exception' => $th]);
            return $this->render('security/register.html.twig', ['error' => $th->getMessage()]);
        }
    }

    #[Route(path: '/new/job', name: 'app_admin_new_job', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function newJob(Request $request, CompanyRepository $companyRepository, EntityManagerInterface $entityManager): Response
    {
        if ($request->isMethod('GET')) {
            return $this->render('admin/newJob.html.twig', [
                'companies' => $companyRepository->findAll(),
            ]);
        }

        // $data = $request->request->all();
        // foreach ($data as $key => $value) {
        //     if (is_string($value)) {
        //         $data[$key] = htmlspecialchars(trim($value));
        //     }
        // }
        $company = $companyRepository->find($request->request->get('company_id'));
        if (!$this->isCsrfTokenValid('newJob' . $company->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }

        $job = new Job();

        $form = $this->createForm(JobType::class, $job, ['admin-creation' => $this->isGranted('ROLE_ADMIN')]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($job);
            $entityManager->flush();
            $this->addFlash('success', 'Job crée avec succes!');
            return $this->redirectToRoute('app_job_index');
        }
        $this->addFlash('error', "Le job n'a pas pu être créé.");
        return $this->redirectToRoute('app_job_index');
    }
}
