<?php

namespace App\Controller\Admin;

use App\Entity\PromoCode;
use App\Form\PromoCodeType;
use App\Repository\PromoCodeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/promo-codes')]
#[IsGranted('ROLE_ADMIN')]
final class PromoCodeController extends AbstractController
{
    #[Route('', name: 'admin_promo_code_index', methods: ['GET'])]
    public function index(PromoCodeRepository $promoCodeRepository): Response
    {
        return $this->render('admin/promo_code/index.html.twig', [
            'promoCodes' => $promoCodeRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'admin_promo_code_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $promoCode = new PromoCode();
        $form = $this->createForm(PromoCodeType::class, $promoCode);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($promoCode);
            $em->flush();

            $this->addFlash('success', 'Code promo créé.');

            return $this->redirectToRoute('admin_promo_code_index');
        }

        return $this->render('admin/promo_code/new.html.twig', [
            'promoCode' => $promoCode,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_promo_code_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, PromoCode $promoCode, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(PromoCodeType::class, $promoCode);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            $this->addFlash('success', 'Code promo mis à jour.');

            return $this->redirectToRoute('admin_promo_code_index');
        }

        return $this->render('admin/promo_code/edit.html.twig', [
            'promoCode' => $promoCode,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/delete', name: 'admin_promo_code_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, PromoCode $promoCode, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete' . $promoCode->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('admin_promo_code_index');
        }

        $em->remove($promoCode);
        $em->flush();

        $this->addFlash('success', 'Code promo supprimé.');

        return $this->redirectToRoute('admin_promo_code_index');
    }
}
