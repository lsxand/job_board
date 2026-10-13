<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PublicController extends AbstractController
{
    #[Route('/', name: 'job.index', methods: ['GET'])]
    public function jobs(): Response
    {
        return $this->render('job/index.html.twig');
    }

    #[Route('/entreprises', name: 'company.index', methods: ['GET'])]
    public function companies(): Response
    {
        return $this->render('company/index.html.twig');
    }

    #[Route('/a-propos', name: 'page.about', methods: ['GET'])]
    public function about(): Response
    {
        return $this->render('pages/about.html.twig');
    }
}
