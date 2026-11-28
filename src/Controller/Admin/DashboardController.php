<?php

namespace App\Controller\Admin;

use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin', name: 'admin_dashboard')]
#[IsGranted('ROLE_ADMIN')]
class DashboardController extends AbstractController
{
    public function __invoke(UserRepository $users): Response
    {
        $perMonth = $users->registrationsPerMonth();

        return $this->render('admin/dashboard.html.twig', [
            'totalUsers' => $users->countAll(),
            'activeUsers' => $users->countByActive(true),
            'inactiveUsers' => $users->countByActive(false),
            'newThisMonth' => $users->countSince(new \DateTimeImmutable('first day of this month midnight')),
            'monthLabels' => array_keys($perMonth),
            'monthValues' => array_values($perMonth),
        ]);
    }
}