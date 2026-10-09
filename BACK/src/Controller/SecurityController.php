<?php

namespace App\Controller;

use App\Form\LoginType;
use App\Service\SecurityService;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class SecurityController extends AbstractController
{
    #[Route(path: '/login', name: 'secu.login', methods: ['GET', 'POST'])]
    public function login(AuthenticationUtils $authenticationUtils, Request $request, SecurityService $securityService): Response
    {
        // if ($this->getUser()) {
        //     return $this->redirectToRoute('target_path');
        // }

        // get the login error if there is one
        $error = $authenticationUtils->getLastAuthenticationError();

        if (!$request->isMethod('POST')) {
            return $this->render('security/login.html.twig', ["error" => $error]);
        }

        // $email = $request->request->get('email');
        // $password = $request->request->get('password');
        // $user = $securityService->loginUser($email, $password);
        // if (!$user) {
        //     return $this->render('security/login.html.twig', ["error" => $error]);
        // }

        $form = $this->createForm(LoginType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $user = $securityService->loginUser($form->getData());
            if (!$user) {
                return $this->render('security/login.html.twig', ['error'=> $error]);
            }
            return $this->render('user/index.html.twig', ['error' => $error]);
        }
        return $this->render('security/login.html.twig', ['error' => $error]);
    }



    #[Route(path: '/register', name: 'secu.register', methods: ['GET', 'POST'])]
    public function register(
        AuthenticationUtils $authenticationUtils,
        SecurityService $securityService,
        LoggerInterface $logger,
        Request $request
    ): Response {
        if (!$request->isMethod('POST')) {
            return $this->render('security/register.html.twig', ['error' => null]);
        }
        try {
            // get the login error if there is one
            $error = $authenticationUtils->getLastAuthenticationError();
            if (!$securityService->registerUser($request->request->all())) {
                return $this->render('security/register.html.twig', ['error' => $error]);
            }
            return $this->redirectToRoute('secu.login');

        } catch (\Throwable $th) {
            $logger->error('Error during user registration: ' . $th->getMessage(), ['exception' => $th]);
            return $this->render('security/register.html.twig', ['error' => $error]);
        }
    }



    #[Route(path: '/logout', name: 'secu.logout')]
    public function logout(): void
    {
        throw new \LogicException('This method can be blank - it will be intercepted by the logout key on your firewall.');
    }
}
