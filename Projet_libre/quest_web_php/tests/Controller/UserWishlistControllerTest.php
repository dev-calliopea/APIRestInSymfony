<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Entity\UserWishlist;
use App\Entity\Wishlist;
use Faker\Factory;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserWishlistControllerTest extends WebTestCase
{
    private $client;
    private $entityManager;
    private $faker;
    private $passwordHasher;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->entityManager = static::getContainer()->get('doctrine')->getManager();
        $this->passwordHasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $this->faker = Factory::create();

        $this->truncateEntities([
            User::class,
            Wishlist::class,
            UserWishlist::class
        ]);
    }

    public function testAddUserToWishlist(): void
    {
        $user = $this->createUser();
        $wishlist = $this->createWishlist($user);

        $data = [
            'user_id' => $user->getId(),
            'wishlist_id' => $wishlist->getId(),
        ];

        $this->client->request(
            'POST',
            '/user_wishlist/',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($data)
        );

        $this->assertEquals(Response::HTTP_CREATED, $this->client->getResponse()->getStatusCode());

        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('message', $responseData);
        $this->assertEquals('User added to wishlist successfully', $responseData['message']);

        $userWishlistRepository = $this->entityManager->getRepository(UserWishlist::class);
        $userWishlist = $userWishlistRepository->findOneBy(['user' => $user, 'wishlist' => $wishlist]);
        $this->assertNotNull($userWishlist);
    }

    public function createUser(): User
    {
        $user = new User();
        $user->setUsername($this->faker->userName());
        $user->setPassword($this->passwordHasher->hashPassword($user, 'password'));
        $user->setRole('ROLE_ADMIN');
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    private function createWishlist(User $user): Wishlist
    {
        $wishlist = new Wishlist();
        $wishlist->setName('Test Wishlist');
        $wishlist->setStatus('public');

        $userWishlist = new UserWishlist();
        $userWishlist->setUser($user);
        $userWishlist->setWishlist($wishlist);
        $userWishlist->setOwner(true);
        $userWishlist->setCanEdit(true);

        $this->entityManager->persist($wishlist);
        $this->entityManager->persist($userWishlist);
        $this->entityManager->flush();

        return $wishlist;
    }

    private function truncateEntities(array $entities)
    {
        $connection = $this->entityManager->getConnection();
        $databasePlatform = $connection->getDatabasePlatform();
        $this->entityManager->getConnection()->executeQuery('SET FOREIGN_KEY_CHECKS=0');

        foreach ($entities as $entity) {
            $query = $databasePlatform->getTruncateTableSQL(
                $this->entityManager->getClassMetadata($entity)->getTableName()
            );
            $connection->executeStatement($query);
        }
        $this->entityManager->getConnection()->executeQuery('SET FOREIGN_KEY_CHECKS=1');

    }
}
