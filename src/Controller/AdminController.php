<?php

namespace App\Controller;

use App\Repository\UserRepository;
use App\Service\SecurityService;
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
            foreach ($request->request->all() as $key => $value) {
                $value = htmlspecialchars(trim($value));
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
}
