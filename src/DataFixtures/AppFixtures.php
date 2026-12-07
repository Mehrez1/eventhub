<?php

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(private UserPasswordHasherInterface $hasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $admin = new User();
        $admin->setEmail('admin@eventhub.com')
            ->setFirstName('Admin')
            ->setLastName('EventHub')
            ->setRoles(['ROLE_ADMIN'])
            ->setIsVerified(true);
        $admin->setPassword($this->hasher->hashPassword($admin, 'Admin1234'));
        $manager->persist($admin);

        $client = new User();
        $client->setEmail('client@eventhub.com')
            ->setFirstName('Client')
            ->setLastName('Test')
            ->setIsVerified(true);
        $client->setPassword($this->hasher->hashPassword($client, 'Client1234'));
        $manager->persist($client);

        $manager->flush();
    }
}