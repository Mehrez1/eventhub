<?php

namespace App\Controller\Admin;

use App\Entity\TicketType;
use App\Form\TicketTypeType;
use App\Repository\TicketTypeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/ticket-types')]
#[IsGranted('ROLE_ADMIN')]
final class TicketTypeController extends AbstractController
{
    #[Route('', name: 'admin_ticket_type_index', methods: ['GET'])]
    public function index(TicketTypeRepository $ticketTypeRepository): Response
    {
        return $this->render('admin/ticket_type/index.html.twig', [
            'ticketTypes' => $ticketTypeRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'admin_ticket_type_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $ticketType = new TicketType();
        $form = $this->createForm(TicketTypeType::class, $ticketType);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($ticketType);
            $em->flush();

            $this->addFlash('success', 'Type de billet créé.');

            return $this->redirectToRoute('admin_ticket_type_index');
        }

        return $this->render('admin/ticket_type/new.html.twig', [
            'ticketType' => $ticketType,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_ticket_type_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, TicketType $ticketType, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(TicketTypeType::class, $ticketType);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            $this->addFlash('success', 'Type de billet mis à jour.');

            return $this->redirectToRoute('admin_ticket_type_index');
        }

        return $this->render('admin/ticket_type/edit.html.twig', [
            'ticketType' => $ticketType,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/delete', name: 'admin_ticket_type_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, TicketType $ticketType, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete' . $ticketType->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('admin_ticket_type_index');
        }

        if ($ticketType->getReservations()->count() > 0) {
            $this->addFlash('danger', 'Impossible de supprimer un billet déjà lié à des réservations.');

            return $this->redirectToRoute('admin_ticket_type_index');
        }

        $em->remove($ticketType);
        $em->flush();

        $this->addFlash('success', 'Type de billet supprimé.');

        return $this->redirectToRoute('admin_ticket_type_index');
    }
}
