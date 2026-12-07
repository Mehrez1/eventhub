<?php

namespace App\Controller;

use App\Entity\Event;
use App\Entity\Review;
use App\Entity\User;
use App\Form\ReviewType;
use App\Repository\EventRepository;
use App\Repository\CategoryRepository;
use App\Repository\ReviewRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Knp\Component\Pager\PaginatorInterface;

final class CatalogueController extends AbstractController
{
    #[Route('/catalogue', name: 'app_catalogue')]
    public function index(
        EventRepository $eventRepository,
        CategoryRepository $categoryRepository,
        Request $request,
        PaginatorInterface $paginator
    ): Response {
        // Recherche par titre
        $search = trim($request->query->getString('search'));

        // Filtrage par catégorie
        $categoryId = $request->query->getString('category');

        // Tri des événements
        $sort = $request->query->getString('sort');

        $qb = $eventRepository->createQueryBuilder('e');

        if ($search !== '') {
            $qb->andWhere('e.title LIKE :search')
               ->setParameter('search', '%' . addcslashes($search, '%_') . '%');
        }

        if ($categoryId !== '') {
            $qb->andWhere('e.category = :category')
               ->setParameter('category', $categoryId);
        }

        // Options de tri
        switch ($sort) {
            case 'date_asc':
                $qb->orderBy('e.startDate', 'ASC');
                break;

            case 'date_desc':
                $qb->orderBy('e.startDate', 'DESC');
                break;

            case 'price_asc':
                $qb->orderBy('e.basePrice', 'ASC');
                break;

            case 'price_desc':
                $qb->orderBy('e.basePrice', 'DESC');
                break;
        }

        $events = $paginator->paginate(
            $qb,
            $request->query->getInt('page', 1),
            6,
            [
                'sortFieldParameterName' => 'knp_sort',
            ]
        );

        $categories = $categoryRepository->findAll();
        $totalEvents = $events->getTotalItemCount();

        return $this->render('catalogue/index.html.twig', [
            'events' => $events,
            'categories' => $categories,
            'search' => $search,
            'selectedCategory' => $categoryId,
            'sort' => $sort,
            'totalEvents' => $totalEvents,
        ]);
    }

    // Détail d'un événement
    #[Route('/catalogue/{id}', name: 'app_catalogue_show', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function show(
        Event $event,
        Request $request,
        ReviewRepository $reviewRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $user = $this->getUser();
        $existingReview = null;
        $reviewForm = null;

        if ($user instanceof User) {
            $existingReview = $reviewRepository->findOneByUserAndEvent($user, $event);

            if ($existingReview === null) {
                $review = new Review();
                $review->setUser($user);
                $review->setEvent($event);

                $form = $this->createForm(ReviewType::class, $review);
                $form->handleRequest($request);

                if ($form->isSubmitted() && $form->isValid()) {
                    $entityManager->persist($review);
                    $entityManager->flush();

                    $this->addFlash('success', 'Votre avis a bien été publié.');

                    return $this->redirectToRoute('app_catalogue_show', ['id' => $event->getId()]);
                }

                $reviewForm = $form->createView();
            }
        }

        return $this->render('catalogue/show.html.twig', [
            'event' => $event,
            'reviews' => $reviewRepository->findVisibleByEvent($event),
            'averageRating' => $reviewRepository->getAverageRatingForEvent($event),
            'existingReview' => $existingReview,
            'reviewForm' => $reviewForm,
        ]);
    }
}
