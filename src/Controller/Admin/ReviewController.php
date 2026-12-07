<?php

namespace App\Controller\Admin;

use App\Entity\Review;
use App\Repository\EventRepository;
use App\Repository\ReviewRepository;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/reviews')]
#[IsGranted('ROLE_ADMIN')]
final class ReviewController extends AbstractController
{
    #[Route('', name: 'admin_review_index', methods: ['GET'])]
    public function index(
        Request $request,
        ReviewRepository $reviewRepository,
        EventRepository $eventRepository,
        PaginatorInterface $paginator
    ): Response {
        $visibility = $request->query->get('visibility');
        $eventId = $request->query->getInt('event', 0) ?: null;
        $rating = $request->query->getInt('rating', 0) ?: null;

        $reviews = $paginator->paginate(
            $reviewRepository->adminListQuery($visibility, $eventId, $rating),
            $request->query->getInt('page', 1),
            15
        );

        return $this->render('admin/review/index.html.twig', [
            'reviews' => $reviews,
            'visibility' => $visibility,
            'events' => $eventRepository->findBy([], ['title' => 'ASC']),
            'selectedEvent' => $eventId,
            'selectedRating' => $rating,
        ]);
    }

    #[Route('/{id}/toggle', name: 'admin_review_toggle', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function toggle(Review $review, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('toggle' . $review->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('admin_review_index');
        }

        $review->setIsVisible(!$review->isVisible());
        $em->flush();

        $this->addFlash(
            'success',
            $review->isVisible() ? 'Avis affiché publiquement.' : 'Avis masqué.'
        );

        return $this->redirectToRoute('admin_review_index');
    }

    #[Route('/{id}/delete', name: 'admin_review_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Review $review, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete' . $review->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('admin_review_index');
        }

        $em->remove($review);
        $em->flush();

        $this->addFlash('success', 'Avis supprimé.');

        return $this->redirectToRoute('admin_review_index');
    }
}
