<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Entity\UserWishlist;
use App\Entity\Wishlist;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use Faker\Factory;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;

class WishlistControllerTest extends WebTestCase
{
    private $client;
    private $entityManager;
    private $faker;
    private $passwordHasher;
    private $jwtManager;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->entityManager = static::getContainer()->get('doctrine')->getManager();
        $this->passwordHasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $this->jwtManager = static::getContainer()->get(JWTTokenManagerInterface::class);
        $this->faker = Factory::create();

        $this->truncateEntities([
            User::class,
            Wishlist::class,
            UserWishlist::class
        ]);
    }

    private function createToken(User $user): string
    {
        return $this->jwtManager->create($user);
    }

    private function getAuthHeaders(User $user): array
    {
        $token = $this->createToken($user);
        return ['HTTP_AUTHORIZATION' => 'Bearer ' . $token];
    }

    public function testGetAllWishlists(): void
    {
        $user = $this->createUser();
        $this->client->request('GET', '/wishlist/', [], [], $this->getAuthHeaders($user));

        $this->assertEquals(Response::HTTP_OK, $this->client->getResponse()->getStatusCode());
    }

    public function testGetWishlistById(): void
    {
        $user = $this->createUser();
        $wishlist = $this->createWishlist($user);

        $this->client->request('GET', '/wishlist/' . $wishlist->getId(), [], [], $this->getAuthHeaders($user));

        $this->assertEquals(Response::HTTP_OK, $this->client->getResponse()->getStatusCode());
    }

    public function testCreateWishlist(): void
    {
        $user = $this->createUser();

        $this->client->request('POST', '/wishlist/', [], [], array_merge(['CONTENT_TYPE' => 'application/json'], $this->getAuthHeaders($user)), json_encode([
            'name' => 'Test Wishlist',
            'status' => 'public'
        ]));

        $this->assertEquals(Response::HTTP_CREATED, $this->client->getResponse()->getStatusCode());
    }

    public function testUpdateWishlist(): void
    {
        $user = $this->createUser();
        $wishlist = $this->createWishlist($user);

        $this->client->request('PUT', '/wishlist/' . $wishlist->getId(), [], [], array_merge(['CONTENT_TYPE' => 'application/json'], $this->getAuthHeaders($user)), json_encode([
            'name' => 'Updated Wishlist',
            'status' => 'private'
        ]));

        $this->assertEquals(Response::HTTP_OK, $this->client->getResponse()->getStatusCode());
    }

    public function testDeleteWishlist(): void
    {
        $this->entityManager->getConnection()->executeQuery('SET FOREIGN_KEY_CHECKS=0');
        $user = $this->createUser();
        $wishlist = $this->createWishlist($user);

        $this->client->request('DELETE', '/wishlist/' . $wishlist->getId(), [], [], $this->getAuthHeaders($user));
        $this->assertEquals(Response::HTTP_OK, $this->client->getResponse()->getStatusCode());
        $this->entityManager->getConnection()->executeQuery('SET FOREIGN_KEY_CHECKS=1');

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
