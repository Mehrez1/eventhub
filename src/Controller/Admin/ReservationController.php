<?php

namespace App\Controller\Admin;

use App\Entity\Reservation;
use App\Enum\ReservationStatus;
use App\Repository\ReservationRepository;
use App\Service\ReservationService;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/reservations')]
#[IsGranted('ROLE_ADMIN')]
final class ReservationController extends AbstractController
{
    #[Route('', name: 'admin_reservation_index', methods: ['GET'])]
    public function index(
        Request $request,
        ReservationRepository $reservationRepository,
        PaginatorInterface $paginator
    ): Response {
        $status = $request->query->get('status');
        $q = trim((string) $request->query->get('q', ''));

        $reservations = $paginator->paginate(
            $reservationRepository->adminListQuery($status, $q),
            $request->query->getInt('page', 1),
            15
        );

        return $this->render('admin/reservation/index.html.twig', [
            'reservations' => $reservations,
            'status' => $status,
            'q' => $q,
        ]);
    }

    #[Route('/{id}', name: 'admin_reservation_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Reservation $reservation): Response
    {
        return $this->render('admin/reservation/show.html.twig', [
            'reservation' => $reservation,
        ]);
    }

    #[Route('/{id}/status', name: 'admin_reservation_status', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function changeStatus(
        Reservation $reservation,
        Request $request,
        EntityManagerInterface $em,
        ReservationService $reservationService
    ): Response {
        if (!$this->isCsrfTokenValid('status' . $reservation->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('admin_reservation_index');
        }

        $newStatus = ReservationStatus::tryFrom((string) $request->request->get('status'));
        if ($newStatus === null) {
            $this->addFlash('danger', 'Statut invalide.');

            return $this->redirectToRoute('admin_reservation_show', ['id' => $reservation->getId()]);
        }

        if ($reservation->getStatus() === ReservationStatus::CANCELLED && $newStatus !== ReservationStatus::CANCELLED) {
            $this->addFlash('danger', 'Une réservation annulée ne peut pas être réactivée : le stock a été remis en vente.');

            return $this->redirectToRoute('admin_reservation_show', ['id' => $reservation->getId()]);
        }

        if ($newStatus === ReservationStatus::CANCELLED) {
            $reservationService->cancelReservation($reservation);
        } elseif ($newStatus === ReservationStatus::CONFIRMED) {
            $reservationService->confirmPayment($reservation, 'Validation admin');
        } else {
            $reservation->setStatus($newStatus);
            $em->flush();
        }

        $this->addFlash('success', 'Statut de la réservation mis à jour.');

        return $this->redirectToRoute('admin_reservation_show', ['id' => $reservation->getId()]);
    }

    #[Route('/{id}/delete', name: 'admin_reservation_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(
        Reservation $reservation,
        Request $request,
        EntityManagerInterface $em,
        ReservationService $reservationService
    ): Response
    {
        if (!$this->isCsrfTokenValid('delete' . $reservation->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('admin_reservation_index');
        }

        // Remet les places en stock (et le code promo) avant la suppression
        if ($reservation->getStatus() !== ReservationStatus::CANCELLED) {
            $reservationService->cancelReservation($reservation);
        }

        $em->remove($reservation);
        $em->flush();

        $this->addFlash('success', 'Réservation supprimée.');

        return $this->redirectToRoute('admin_reservation_index');
    }
}
