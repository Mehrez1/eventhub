<?php

namespace App\Service;

use App\Entity\Payment;
use App\Entity\PromoCode;
use App\Entity\Reservation;
use App\Entity\TicketType;
use App\Entity\User;
use App\Enum\ReservationStatus;
use App\Repository\PromoCodeRepository;
use App\Repository\ReservationRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

class ReservationService
{
    /** Nombre maximal de réservations en attente de paiement par utilisateur. */
    private const MAX_PENDING_PER_USER = 3;
    /** Une réservation non payée libère ses places au bout de ce délai. */
    private const PENDING_TTL_MINUTES = 30;

    public function __construct(
        private EntityManagerInterface $em,
        private PromoCodeRepository $promoCodeRepository,
        private ReservationRepository $reservationRepository,
    ) {
    }

    public function createReservation(
        User $user,
        TicketType $ticketType,
        int $quantity,
        ?string $promoCodeInput = null
    ): Reservation {
        if ($quantity < 1 || $quantity > 10) {
            throw new \InvalidArgumentException('La quantité doit être comprise entre 1 et 10.');
        }

        $this->releaseExpiredPending();

        if ($this->reservationRepository->countPendingByUser($user) >= self::MAX_PENDING_PER_USER) {
            throw new \DomainException(sprintf(
                'Vous avez déjà %d réservations en attente de paiement. Payez-les ou annulez-les avant d\'en créer une nouvelle.',
                self::MAX_PENDING_PER_USER
            ));
        }

        return $this->em->wrapInTransaction(function () use ($user, $ticketType, $quantity, $promoCodeInput): Reservation {
            /** @var TicketType|null $lockedTicket */
            $lockedTicket = $this->em->find(TicketType::class, $ticketType->getId(), LockMode::PESSIMISTIC_WRITE);
            if (!$lockedTicket) {
                throw new \DomainException('Type de billet introuvable.');
            }

            if ($lockedTicket->getQuantityAvailable() < $quantity) {
                throw new \DomainException('Stock insuffisant pour ce type de billet.');
            }

            $subtotal = (float) $lockedTicket->getPrice() * $quantity;
            $promoCode = null;

            if ($promoCodeInput !== null && trim($promoCodeInput) !== '') {
                $promoCode = $this->promoCodeRepository->findActiveByCode($promoCodeInput);
                if (!$promoCode instanceof PromoCode || !$promoCode->isUsable()) {
                    throw new \DomainException('Code promo invalide, expiré ou épuisé.');
                }

                $discount = $promoCode->getDiscountPercent() ?? 0;
                $subtotal = round($subtotal * (1 - ($discount / 100)), 2);
                $promoCode->setUsedCount($promoCode->getUsedCount() + 1);
            }

            $lockedTicket->setQuantityAvailable($lockedTicket->getQuantityAvailable() - $quantity);

            $reservation = (new Reservation())
                ->setUser($user)
                ->setTicketType($lockedTicket)
                ->setPromoCode($promoCode)
                ->setQuantity($quantity)
                ->setTotal(number_format(max(0, $subtotal), 2, '.', ''))
                ->setStatus(ReservationStatus::PENDING)
                ->setReference($this->generateUniqueReference());

            $this->em->persist($reservation);

            return $reservation;
        });
    }

    /**
     * Annule les réservations non payées depuis trop longtemps et remet leurs places en stock.
     */
    public function releaseExpiredPending(): int
    {
        $before = new \DateTimeImmutable(sprintf('-%d minutes', self::PENDING_TTL_MINUTES));
        $released = 0;

        foreach ($this->reservationRepository->findExpiredPending($before) as $reservation) {
            $this->cancelReservation($reservation);
            ++$released;
        }

        return $released;
    }

    public function confirmPayment(Reservation $reservation, string $method = 'Carte bancaire'): Payment
    {
        if ($reservation->getStatus() === ReservationStatus::CANCELLED) {
            throw new \DomainException('Impossible de payer une réservation annulée.');
        }

        if ($reservation->getStatus() === ReservationStatus::CONFIRMED && $reservation->getPayment() !== null) {
            return $reservation->getPayment();
        }

        return $this->em->wrapInTransaction(function () use ($reservation, $method): Payment {
            $payment = (new Payment())
                ->setReservation($reservation)
                ->setAmount((string) $reservation->getTotal())
                ->setMethod($method)
                ->setStatus('paid');

            $reservation->setStatus(ReservationStatus::CONFIRMED);
            $reservation->setPayment($payment);

            $this->em->persist($payment);

            return $payment;
        });
    }

    public function cancelReservation(Reservation $reservation): void
    {
        if ($reservation->getStatus() === ReservationStatus::CANCELLED) {
            return;
        }

        $this->em->wrapInTransaction(function () use ($reservation): void {
            $ticketType = $reservation->getTicketType();
            if ($ticketType !== null) {
                $ticketType->setQuantityAvailable(
                    ($ticketType->getQuantityAvailable() ?? 0) + ($reservation->getQuantity() ?? 0)
                );
            }

            $promoCode = $reservation->getPromoCode();
            if ($promoCode !== null && $promoCode->getUsedCount() > 0) {
                $promoCode->setUsedCount($promoCode->getUsedCount() - 1);
            }

            $payment = $reservation->getPayment();
            if ($payment !== null) {
                $payment->setStatus('refunded');
            }

            $reservation->setStatus(ReservationStatus::CANCELLED);
        });
    }

    private function generateUniqueReference(): string
    {
        $year = date('Y');
        for ($i = 0; $i < 10; $i++) {
            $ref = sprintf('EVT-%s-%04d', $year, random_int(1000, 9999));
            if ($this->reservationRepository->findOneBy(['reference' => $ref]) === null) {
                return $ref;
            }
        }

        return sprintf('EVT-%s-%s', $year, strtoupper(bin2hex(random_bytes(3))));
    }
}
