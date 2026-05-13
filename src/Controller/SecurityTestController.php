<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class SecurityTestController extends AbstractController
{
    #[Route('/admin/security-test', name: 'admin_security_test')]
    public function index(): Response
    {
        return new Response('✅ Accès admin autorisé - Sécurité OK', 200, ['Content-Type' => 'text/plain']);
    }
}
