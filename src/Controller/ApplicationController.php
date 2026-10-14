<?php

namespace App\Controller;

use App\Entity\Application;
use App\Entity\Company;
use App\Entity\Job;
use App\Form\ApplicationType;
use App\Repository\ApplicationRepository;
use App\Service\ApplicationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/application')]
final class ApplicationController extends AbstractController
{
    #[Route(name: 'app_application_index', methods: ['GET'])]
    // #[IsGranted('ROLE_ADMIN')]
    public function index(ApplicationRepository $applicationRepository): Response
    {
        return $this->render('application/index.html.twig', [
            'applications' => $applicationRepository->findAll(),
        ]);
    }



    /**
     * - User doit pouvoir get ses applications
     * - Company doit pouvoir get les applications de ses jobs
     * 
     * 
     */



    #[Route(name: 'app_application_new', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function new(Request $request, EntityManagerInterface $entityManager, ApplicationService $applicationService): Response
    {
        $application = new Application();
        $application->setUser($this->getUser());
        $job = $entityManager->getRepository(Job::class)->find($request->request->get('job'));
        $company = $entityManager->getRepository(Company::class)->find($request->request->get('company'));
        if ($applicationService->jobOwnedByCompany($company, $job)) {

        // add jib et company à la maion dans le form!!
            $application->setCreatedAt(date_create_immutable('now'));
            $form = $this->createForm(ApplicationType::class, $application);
            $form->handleRequest($request);
            dd($form->getData());
            if ($form->isSubmitted() && $form->isValid()) {
                $entityManager->persist($application);
                $entityManager->flush();

                return $this->redirectToRoute('app_application_index', [], Response::HTTP_SEE_OTHER);
            }

            return $this->render('job/show.html.twig', [
                'application' => $application,
                'form' => $form,
                'job' => $job,
            ]);
        }
        return $this->render('job/index.html.twig', [
            'application' => $application,
        ]);

    }

    #[Route('/{id}', name: 'app_application_show', methods: ['GET'])]
    public function show(Application $application): Response
    {
        return $this->render('application/show.html.twig', [
            'application' => $application,
        ]);
    }

    // #[Route('/{id}/edit', name: 'app_application_edit', methods: ['GET', 'POST'])]
    // public function edit(Request $request, Application $application, EntityManagerInterface $entityManager): Response
    // {
    //     $form = $this->createForm(ApplicationType::class, $application);
    //     $form->handleRequest($request);

    //     if ($form->isSubmitted() && $form->isValid()) {
    //         $entityManager->flush();

    //         return $this->redirectToRoute('app_application_index', [], Response::HTTP_SEE_OTHER);
    //     }

    //     return $this->render('application/edit.html.twig', [
    //         'application' => $application,
    //         'form' => $form,
    //     ]);
    // }

    #[Route('/{id}', name: 'app_application_delete', methods: ['POST'])]
    public function delete(Request $request, Application $application, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete' . $application->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($application);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_application_index', [], Response::HTTP_SEE_OTHER);
    }
}
