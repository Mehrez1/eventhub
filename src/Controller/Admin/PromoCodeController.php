<?php

namespace App\Controller\Admin;

use App\Entity\PromoCode;
use App\Form\PromoCodeType;
use App\Repository\PromoCodeRepository;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/promo-code')]
#[IsGranted('ROLE_ADMIN')]
final class PromoCodeController extends AbstractController
{
    #[Route('', name: 'app_promo_code_index', methods: ['GET'])]
    public function index(PromoCodeRepository $promoCodeRepository): Response
    {
        return $this->render('promo_code/index.html.twig', [
            'promo_codes' => $promoCodeRepository->findBy([], ['id' => 'DESC']),
        ]);
    }

    #[Route('/new', name: 'app_promo_code_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $promoCode = new PromoCode();
        $form = $this->createForm(PromoCodeType::class, $promoCode);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($promoCode);
            $entityManager->flush();

            $this->addFlash('success', 'Code promo créé.');

            return $this->redirectToRoute('app_promo_code_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('promo_code/new.html.twig', [
            'promo_code' => $promoCode,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_promo_code_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(PromoCode $promoCode): Response
    {
        return $this->render('promo_code/show.html.twig', [
            'promo_code' => $promoCode,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_promo_code_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, PromoCode $promoCode, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(PromoCodeType::class, $promoCode);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Code promo modifié.');

            return $this->redirectToRoute('app_promo_code_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('promo_code/edit.html.twig', [
            'promo_code' => $promoCode,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_promo_code_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, PromoCode $promoCode, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('delete' . $promoCode->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide, suppression refusée.');

            return $this->redirectToRoute('app_promo_code_index', [], Response::HTTP_SEE_OTHER);
        }

        try {
            $entityManager->remove($promoCode);
            $entityManager->flush();
            $this->addFlash('success', 'Code promo supprimé.');
        } catch (ForeignKeyConstraintViolationException) {
            $this->addFlash('danger', 'Ce code est utilisé par des réservations : désactive-le au lieu de le supprimer.');
        }

        return $this->redirectToRoute('app_promo_code_index', [], Response::HTTP_SEE_OTHER);
    }
}