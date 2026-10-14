<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\UserType;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/user')]
final class UserController extends AbstractController
{
    #[Route('/all', name: 'app_user_index', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function getAllUsers(UserRepository $userRepository): Response
    {
        return $this->render('user/index.html.twig', [
            'users' => $userRepository->findAll(),
        ]);
    }

    #[Route(name: 'app_user_index', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function index(): Response
    {
        return $this->render('user/index.html.twig', [
            'user' => $this->getUser(),
        ]);
    }

    #[Route('/{id}', name: 'app_user_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(User $user, TokenInterface $token, EntityManagerInterface $entityManager, LoggerInterface $logger): Response
    {
        try {
            $userIdentifier = $token->getUserIdentifier();
            $tokenUser = $entityManager->getRepository(User::class)->findOneBy(['email' => $userIdentifier]);
            if (!$user instanceof User) {
                throw new Exception("Error Processing Request", 1);
            }

            if ($user->getId() !== $tokenUser->getId()) {
                throw $this->createAccessDeniedException("Acces denied: Other user profile");
            }

            return $this->render('user/show.html.twig', [
                'user' => $user,
            ]);
        } catch (\Throwable $th) {
            $logger->error($th->getMessage());
            return $this->redirectToRoute('app_user_show', ['id' => $tokenUser->getId()]);
        }
    }

    #[Route('/{id}/edit', name: 'app_user_edit', requirements: ['id' => '\d+'], methods: ['GET', 'PUT'])]
    public function edit(Request $request, User $user, EntityManagerInterface $entityManager, TokenInterface $token, LoggerInterface $logger): Response
    {
        try {
            $userIdentifier = $token->getUserIdentifier();
            $tokenUser = $entityManager->getRepository(User::class)->findOneBy(['email' => $userIdentifier]);
            if (!$user instanceof User) {
                throw new Exception("Error Processing Request", 1);
            }

            if ($user->getId() !== $tokenUser->getId()) {
                throw $this->createAccessDeniedException("Acces denied: Other user profile");
            }
            $form = $this->createForm(UserType::class, $user);
            $form->handleRequest($request);

            if ($form->isSubmitted() && $form->isValid()) {
                $entityManager->flush();

                return $this->redirectToRoute('app_user_index');
            }

            return $this->render('user/edit.html.twig', [
                'user' => $user,
                'form' => $form,
            ]);
        } catch (\Throwable $th) {
            $logger->error($th->getMessage());
            return $this->redirectToRoute('app_user_edit', ['id' => $tokenUser->getId()]);
        }
    }

    #[Route('/{id}', name: 'app_user_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function delete(Request $request, User $user, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete' . $user->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($user);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_user_index', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/applications', name: 'app_user_application', methods: ['GET'])]
    public function getApplication(Request $request, UserRepository $userRepository): Response
    {
        $user = $userRepository->findOneBy(['email' => $this->getUser()->getUserIdentifier()]);
        if ($user->getCompany() !== null) {
            $jobs = $user->getCompany()->getJobs();
            return $this->render('company/applications.html.twig', ['jobs' => $jobs]);

        }

        return $this->render('user/applications.html.twig', ['applications' => $user->getApplications()]);
    }
}
