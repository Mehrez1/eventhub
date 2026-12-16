<?php

namespace App\Controller;

use App\Entity\Event;
use App\Entity\Reservation;
use App\Entity\TicketType;
use App\Entity\User;
use App\Enum\ReservationStatus;
use App\Repository\ReservationRepository;
use App\Repository\TicketTypeRepository;
use App\Security\Voter\ReservationVoter;
use App\Service\ReservationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class ReservationController extends AbstractController
{
    #[Route('/mes-reservations', name: 'app_mes_reservations', methods: ['GET'])]
    public function index(ReservationRepository $reservationRepository): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        return $this->render('reservation/index.html.twig', [
            'reservations' => $reservationRepository->findByUserOrdered($user),
        ]);
    }

    #[Route('/catalogue/{id}/reserver', name: 'app_reservation_book', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function book(
        Event $event,
        Request $request,
        TicketTypeRepository $ticketTypeRepository,
        ReservationService $reservationService
    ): Response {
        if (!$this->isCsrfTokenValid('book' . $event->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('app_catalogue_show', ['id' => $event->getId()]);
        }

        $ticketTypeId = $request->request->getInt('ticket_type_id');
        $quantity = $request->request->getInt('quantity', 1);
        $promoCode = trim((string) $request->request->get('promo_code', ''));

        /** @var TicketType|null $ticketType */
        $ticketType = $ticketTypeRepository->find($ticketTypeId);
        if (!$ticketType || $ticketType->getEvent()?->getId() !== $event->getId()) {
            $this->addFlash('danger', 'Type de billet invalide pour cet événement.');

            return $this->redirectToRoute('app_catalogue_show', ['id' => $event->getId()]);
        }

        /** @var User $user */
        $user = $this->getUser();

        try {
            $reservation = $reservationService->createReservation(
                $user,
                $ticketType,
                $quantity,
                $promoCode !== '' ? $promoCode : null
            );

            $this->addFlash('success', 'Réservation créée (' . $reservation->getReference() . '). Finalisez votre paiement.');

            return $this->redirectToRoute('app_reservation_pay', ['id' => $reservation->getId()]);
        } catch (\Throwable $e) {
            $this->addFlash('danger', $e->getMessage());

            return $this->redirectToRoute('app_catalogue_show', ['id' => $event->getId()]);
        }
    }

    #[Route('/mes-reservations/{id}', name: 'app_reservation_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted(ReservationVoter::VIEW, subject: 'reservation')]
    public function show(Reservation $reservation): Response
    {
        return $this->render('reservation/show.html.twig', [
            'reservation' => $reservation,
        ]);
    }

    #[Route('/mes-reservations/{id}/paiement', name: 'app_reservation_pay', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted(ReservationVoter::PAY, subject: 'reservation')]
    public function pay(
        Reservation $reservation,
        Request $request,
        ReservationService $reservationService
    ): Response {
        if ($reservation->getStatus() === ReservationStatus::CANCELLED) {
            $this->addFlash('danger', 'Cette réservation est annulée.');

            return $this->redirectToRoute('app_mes_reservations');
        }

        if ($reservation->getStatus() === ReservationStatus::CONFIRMED) {
            return $this->redirectToRoute('app_reservation_show', ['id' => $reservation->getId()]);
        }

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('pay' . $reservation->getId(), (string) $request->request->get('_token'))) {
                $this->addFlash('danger', 'Jeton CSRF invalide.');

                return $this->redirectToRoute('app_reservation_pay', ['id' => $reservation->getId()]);
            }

            $method = (string) $request->request->get('method', 'Carte bancaire');
            if (!in_array($method, ['Carte bancaire', 'Carte e-Dinar'], true)) {
                $method = 'Carte bancaire';
            }

            try {
                $reservationService->confirmPayment($reservation, $method);
                $this->addFlash('success', 'Paiement confirmé ! Votre réservation ' . $reservation->getReference() . ' est validée.');

                return $this->redirectToRoute('app_reservation_show', ['id' => $reservation->getId()]);
            } catch (\Throwable $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->render('reservation/pay.html.twig', [
            'reservation' => $reservation,
        ]);
    }

    #[Route('/mes-reservations/{id}/annuler', name: 'app_reservation_cancel', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(ReservationVoter::CANCEL, subject: 'reservation')]
    public function cancel(
        Reservation $reservation,
        Request $request,
        ReservationService $reservationService
    ): Response {
        if (!$this->isCsrfTokenValid('cancel' . $reservation->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('app_mes_reservations');
        }

        $reservationService->cancelReservation($reservation);
        $this->addFlash('success', 'Réservation ' . $reservation->getReference() . ' annulée et places remises en stock.');

        return $this->redirectToRoute('app_mes_reservations');
    }
}
