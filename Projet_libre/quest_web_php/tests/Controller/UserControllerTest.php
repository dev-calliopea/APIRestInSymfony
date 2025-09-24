<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Enum\UserRole;
use App\Entity\Address;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Faker\Factory;

class UserControllerTest extends WebTestCase
{
    private $client;

    private $entityManager;

    private $faker;


    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->entityManager = static::getContainer()->get('doctrine')->getManager();
        $this->faker = Factory::create();
        $this->truncateEntities([
            User::class,
            Address::class,
        ]);
    }


    public function testAuthenticate() : void 
    {
        // 1er appel /register
        $this->client->request('POST', '/register', [], [], [], json_encode([
            'username' => 'test_user',
            'password' => 'test_password',
        ]));
        $this->assertEquals(201, $this->client->getResponse()->getStatusCode());

        // 2nd appel /register
        $this->client->request('POST', '/register', [], [], [], json_encode([
            'username' => 'test_user',
            'password' => 'test_password',
        ]));
        $this->assertEquals(409, $this->client->getResponse()->getStatusCode());

         
        $this->client->request('POST', '/authenticate', [], [], [], json_encode([
            'username' => 'test_user',
            'password' => 'test_password',
        ]));
        $this->assertEquals(200, $this->client->getResponse()->getStatusCode());
        $token = json_decode($this->client->getResponse()->getContent(), true)['token'];

        
        $this->client->request('GET', '/me', [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $token]);
        $this->assertEquals(200, $this->client->getResponse()->getStatusCode());
        $this->assertJson($this->client->getResponse()->getContent());
    }


    public function testUser(): void
    {
        // GET :  sans token 
        $this->client->request('GET', '/user');
        $this->assertEquals(401, $this->client->getResponse()->getStatusCode());

        // GET : avec token valide (utilisateur avec ROLE_USER)
        $userToken = $this->createToken(UserRole::ROLE_USER);
        $this->client->request('GET', '/user', [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $userToken]);
        $this->assertEquals(200, $this->client->getResponse()->getStatusCode());


        // DELETE : avec token (utilisateur avec ROLE_USER)
        $user = $this->createUser(UserRole::ROLE_USER);
        $this->client->request("DELETE", "/user/{$user->getId()}", [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $userToken]);
        $this->assertEquals(403, $this->client->getResponse()->getStatusCode());

        // DELETE : avec token (utilisateur avec ROLE_ADMIN)
        $adminToken = $this->createToken(UserRole::ROLE_ADMIN);
        $this->client->request("DELETE", "/user/{$user->getId()}", [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $adminToken]);
        $this->assertEquals(200, $this->client->getResponse()->getStatusCode());
    }



    public function testAddress(): void
    {
        // GET : avec token 
        $this->client->request('GET', '/address');
        $this->assertEquals(401, $this->client->getResponse()->getStatusCode());

        $userToken = $this->createToken(UserRole::ROLE_USER);

        // GET : avec token valide (utilisateur avec ROLE_USER)
        $this->client->request('GET', '/address', [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $userToken]);
        $this->assertEquals(200, $this->client->getResponse()->getStatusCode());

        // POST : avec token valide 
        $this->client->request('POST', '/address', [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $userToken], json_encode([
            'street' => '123 Rue de Test',
            'postalCode' => '75001',
            'city' => 'Paris',
            'country' => 'France',
        ]));
        $this->assertEquals(201, $this->client->getResponse()->getStatusCode());

        
        // DELETE : avec token valide (utilisateur avec ROLE_USER)
        $address = $this->createAddress(UserRole::ROLE_USER);
        $this->client->request('DELETE', "/address/{$address->getId()}", [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $userToken]);
        $this->assertEquals(403, $this->client->getResponse()->getStatusCode());

        // DELETE : avec token valide (utilisateur avec ROLE_ADMIN)
        $adminToken = $this->createToken(UserRole::ROLE_ADMIN);
        $this->client->request('DELETE', "/address/{$address->getId()}", [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $adminToken]);
        $this->assertEquals(200, $this->client->getResponse()->getStatusCode());
    }


    public function createToken(string $role): string
    {
        $jwtManager = static::getContainer()->get(JWTTokenManagerInterface::class);

        $user = $this->createUser($role);

        return $jwtManager->create($user);
    }


    public function createAddress(string $role) : object
    {
        $user = $this->createUser($role);

        $address = new Address();
        $address->setUser($user);
        $address->setStreet($this->faker->streetAddress());
        $address->setPostalCode($this->faker->postcode());
        $address->setCity($this->faker->city());
        $address->setCountry($this->faker->country());

        $this->entityManager->persist($address);
        $this->entityManager->flush();

        return $address;
    }


    public function createUser(string $role) : object 
    {
        $user = new User();
        $user->setUsername($this->faker->userName());
        $user->setPassword('password');
        $user->setRole($role);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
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
