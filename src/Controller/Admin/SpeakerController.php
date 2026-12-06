<?php

namespace App\Controller\Admin;

use App\Entity\Speaker;
use App\Form\SpeakerType;
use App\Repository\SpeakerRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/speakers')]
#[IsGranted('ROLE_ADMIN')]
final class SpeakerController extends AbstractController
{
    #[Route('', name: 'admin_speaker_index', methods: ['GET'])]
    public function index(SpeakerRepository $speakerRepository): Response
    {
        return $this->render('admin/speaker/index.html.twig', [
            'speakers' => $speakerRepository->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/new', name: 'admin_speaker_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $speaker = new Speaker();
        $form = $this->createForm(SpeakerType::class, $speaker);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($speaker);
            $em->flush();

            $this->addFlash('success', 'Intervenant créé avec succès.');

            return $this->redirectToRoute('admin_speaker_index');
        }

        return $this->render('admin/speaker/new.html.twig', [
            'speaker' => $speaker,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'admin_speaker_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Speaker $speaker): Response
    {
        return $this->render('admin/speaker/show.html.twig', [
            'speaker' => $speaker,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_speaker_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, Speaker $speaker, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(SpeakerType::class, $speaker);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            $this->addFlash('success', 'Intervenant mis à jour.');

            return $this->redirectToRoute('admin_speaker_index');
        }

        return $this->render('admin/speaker/edit.html.twig', [
            'speaker' => $speaker,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/delete', name: 'admin_speaker_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, Speaker $speaker, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete' . $speaker->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('admin_speaker_index');
        }

        $em->remove($speaker);
        $em->flush();

        $this->addFlash('success', 'Intervenant supprimé.');

        return $this->redirectToRoute('admin_speaker_index');
    }
}
