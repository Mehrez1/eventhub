<?php

namespace App\DataFixtures;

use App\Entity\Payment;
use App\Entity\PromoCode;
use App\Entity\Reservation;
use App\Entity\TicketType;
use App\Enum\ReservationStatus;
use App\Repository\EventRepository;
use App\Repository\UserRepository;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class ReservationFixtures extends Fixture implements DependentFixtureInterface
{
    public function __construct(
        private EventRepository $eventRepository,
        private UserRepository $userRepository,
    ) {
    }

    public function getDependencies(): array
    {
        return [
            AppFixtures::class,
            CatalogueFixtures::class,
        ];
    }

    public function load(ObjectManager $manager): void
    {
        $events = $this->eventRepository->findAll();
        $client = $this->userRepository->findOneBy(['email' => 'client@eventhub.com']);

        if ($events === []) {
            return;
        }

        $ticketTypesCreated = [];
        foreach ($events as $event) {
            $base = (float) ($event->getBasePrice() ?? 20.0);

            $standard = (new TicketType())
                ->setEvent($event)
                ->setName('Standard')
                ->setPrice(number_format($base, 2, '.', ''))
                ->setQuantityAvailable(100);
            $vip = (new TicketType())
                ->setEvent($event)
                ->setName('VIP')
                ->setPrice(number_format($base * 2, 2, '.', ''))
                ->setQuantityAvailable(25);
            $student = (new TicketType())
                ->setEvent($event)
                ->setName('Étudiant')
                ->setPrice(number_format(max(0, $base * 0.7), 2, '.', ''))
                ->setQuantityAvailable(50);

            $manager->persist($standard);
            $manager->persist($vip);
            $manager->persist($student);
            $ticketTypesCreated[] = $standard;
        }

        $promosData = [
            ['EVENT10', 10, '+6 months', 100, true],
            ['WELCOME20', 20, '+3 months', 50, true],
            ['VIP30', 30, '+2 months', 20, true],
            ['EXPIRED15', 15, '-1 month', 50, true],
            ['DISABLED50', 50, '+6 months', 10, false],
        ];

        $validPromo = null;
        foreach ($promosData as [$code, $percent, $modify, $max, $active]) {
            $promo = (new PromoCode())
                ->setCode($code)
                ->setDiscountPercent($percent)
                ->setExpiresAt(new \DateTimeImmutable($modify))
                ->setUsageMax($max)
                ->setIsActive($active);
            $manager->persist($promo);
            if ($code === 'EVENT10') {
                $validPromo = $promo;
            }
        }

        if ($client && isset($ticketTypesCreated[0])) {
            $tt = $ticketTypesCreated[0];
            $r1 = (new Reservation())
                ->setUser($client)
                ->setTicketType($tt)
                ->setQuantity(2)
                ->setTotal(number_format((float) $tt->getPrice() * 2, 2, '.', ''))
                ->setStatus(ReservationStatus::CONFIRMED)
                ->setReference('EVT-2026-1001');

            $p1 = (new Payment())
                ->setReservation($r1)
                ->setAmount((string) $r1->getTotal())
                ->setMethod('Carte bancaire')
                ->setStatus('paid');
            $r1->setPayment($p1);

            $manager->persist($r1);
            $manager->persist($p1);

            if (isset($ticketTypesCreated[1])) {
                $tt2 = $ticketTypesCreated[1];
                $r2 = (new Reservation())
                    ->setUser($client)
                    ->setTicketType($tt2)
                    ->setPromoCode($validPromo)
                    ->setQuantity(1)
                    ->setTotal(number_format((float) $tt2->getPrice() * 0.9, 2, '.', ''))
                    ->setStatus(ReservationStatus::PENDING)
                    ->setReference('EVT-2026-1002');
                if ($validPromo) {
                    $validPromo->setUsedCount(1);
                }
                $manager->persist($r2);
            }
        }

        $manager->flush();
    }
}
