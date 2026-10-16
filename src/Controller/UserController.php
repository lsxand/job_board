<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\UserType;
use App\Repository\UserRepository;
use App\Service\SecurityService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/user')]
final class UserController extends AbstractController
{
    #[Route('/all', name: 'app_admin_users', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function getAllUsers(UserRepository $userRepository): Response
    {
        return $this->render('admin/users.html.twig', [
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
    #[IsGranted('ROLE_USER')]
    public function show(User $user): Response
    {
        $currentUser = $this->getUser();

        if (
            !$currentUser instanceof User
            || (
                !$this->isGranted('ROLE_ADMIN')
                && $user->getId() !== $currentUser->getId()
            )
        ) {
            throw $this->createAccessDeniedException(
                'Vous ne pouvez pas consulter le profil de cet utilisateur.'
            );
        }

        return $this->render('user/show.html.twig', [
            'user' => $user,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_user_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST', 'PUT'])]
    #[IsGranted('ROLE_USER')]
    public function edit(
        Request $request,
        User $user,
        EntityManagerInterface $entityManager,
        LoggerInterface $logger
    ): Response {
        $currentUser = $this->getUser();

        if (
            !$currentUser instanceof User
            || (
                !$this->isGranted('ROLE_ADMIN')
                && $user->getId() !== $currentUser->getId()
            )
        ) {
            throw $this->createAccessDeniedException(
                'Vous ne pouvez pas modifier le profil de cet utilisateur.'
            );
        }

        try {
            $form = $this->createForm(UserType::class, $user);
            $form->handleRequest($request);

            if ($form->isSubmitted() && $form->isValid()) {
                $entityManager->flush();

                if ($this->isGranted('ROLE_ADMIN')) {
                    return $this->redirectToRoute('app_admin_users');
                }

                return $this->redirectToRoute('app_user_index');
            }

            return $this->render('user/edit.html.twig', [
                'user' => $user,
                'form' => $form,
            ]);
        } catch (\Throwable $exception) {
            $logger->error('Erreur lors de la modification utilisateur : ' . $exception->getMessage());
            throw $exception;
        }
    }

    #[Route('/{id}', name: 'app_user_delete', requirements: ['id' => '\d+'], methods: ['POST', 'DELETE'])]
    #[IsGranted(new Expression('is_granted("ROLE_USER") or is_granted("ROLE_COMPANY") or is_granted("ROLE_ADMIN")'))]
    public function delete(
        Request $request,
        User $user,
        EntityManagerInterface $entityManager,
        Security $security
    ): Response {
        $currentUser = $this->getUser();

        if (
            !$currentUser instanceof User
            || (
                !$this->isGranted('ROLE_ADMIN')
                && $user->getId() !== $currentUser->getId()
            )
        ) {
            throw $this->createAccessDeniedException(
                'Vous ne pouvez pas supprimer le compte de cet utilisateur.'
            );
        }

        if (
            !$this->isCsrfTokenValid(
                'delete' . $user->getId(),
                $request->request->getString('_token')
            )
        ) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }

        $entityManager->remove($user);
        $entityManager->flush();


        if ($this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('app_admin_users', [], Response::HTTP_SEE_OTHER);
        }


        $response = $security->logout(false);
        return $response ?? $this->redirectToRoute('app_home', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/applications', name: 'app_user_applications', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function getApplication(UserRepository $userRepository): Response
    {
        $currentUser = $this->getUser();

        if (!$currentUser instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $user = $userRepository->findOneBy([
            'email' => $currentUser->getUserIdentifier(),
        ]);

        if (!$user) {
            throw $this->createNotFoundException('Utilisateur introuvable.');
        }

        if ($user->getCompany() !== null) {
            return $this->render('company/applications.html.twig', [
                'jobs' => $user->getCompany()->getJobs(),
            ]);
        }

        return $this->render('user/applications.html.twig', [
            'applications' => $user->getApplications(),
        ]);
    }
}
