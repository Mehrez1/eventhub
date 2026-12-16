<?php

namespace App\Controller\Admin;

use App\Entity\Payment;
use App\Repository\PaymentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/payments')]
#[IsGranted('ROLE_ADMIN')]
final class PaymentController extends AbstractController
{
    #[Route('', name: 'admin_payment_index', methods: ['GET'])]
    public function index(PaymentRepository $paymentRepository): Response
    {
        return $this->render('admin/payment/index.html.twig', [
            'payments' => $paymentRepository->findBy([], ['paidAt' => 'DESC']),
        ]);
    }

    #[Route('/{id}/delete', name: 'admin_payment_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Payment $payment, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete' . $payment->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('admin_payment_index');
        }

        $em->remove($payment);
        $em->flush();

        $this->addFlash('success', 'Paiement supprimé.');

        return $this->redirectToRoute('admin_payment_index');
    }
}
