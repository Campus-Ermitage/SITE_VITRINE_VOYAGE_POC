<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

// Les routes de ce contrôleur sont déclarées dans config/routes.yaml
class AccueilController extends AbstractController
{
    public function index(): Response
    {
        return $this->render('accueil/index.html.twig');
    }
}
