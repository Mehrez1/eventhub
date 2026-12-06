<?php

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class ClientsFixtures extends Fixture implements FixtureGroupInterface
{
    public function __construct(private UserPasswordHasherInterface $hasher)
    {
    }

    public static function getGroups(): array
    {
        return ['clients'];
    }

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');
        $password = $this->hasher->hashPassword(new User(), 'Client1234');

        for ($i = 0; $i < 25; $i++) {
            $user = new User();
            $user->setEmail($faker->unique()->safeEmail())
                ->setFirstName($faker->firstName())
                ->setLastName($faker->lastName())
                ->setPhone($faker->numerify('2# ### ###'))
                ->setIsActive($faker->boolean(90))
                ->setIsVerified(true)
                ->setCreatedAt(\DateTimeImmutable::createFromMutable($faker->dateTimeBetween('-12 months')))
                ->setPassword($password);
            $manager->persist($user);
        }

        $manager->flush();
    }
}