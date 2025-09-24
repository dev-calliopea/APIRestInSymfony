<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Faker\Factory;
use App\Entity\Wish;
use App\Entity\Wishlist;
use App\Enum\UserRole;
use App\Entity\User;
use App\Entity\UserWishlist;

class WishControllerTest extends WebTestCase
{
    private $client;
    
    private $entityManager;
    
    private $faker;
    
    private $user_owner; 
    
    private $user_editor; 
    
    private $user_without_relation; 
    
    private $user_admin; 
    
    private $public_wishlist; 
    
    private $private_wishlist; 
    
    private $wishRelatedToPublicWishlist;
    
    private $wishRelatedToPrivateWishlist;
    
    private $ownerPublicWishlist;
    
    private $ownerPrivateWishlist;
    
    private $editorPublicWishlist;
    
    private $editorPrivateWishlist;

    private $adminToken;

    private $ownerToken;

    private $editorToken;

    private $noRelationtoken;


    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->entityManager = static::getContainer()->get('doctrine')->getManager();
        $this->faker = Factory::create();
        
        // Flush data from test db
        $this->truncateEntities([
            User::class,
            UserWishlist::class,
            Wishlist::class,
            Wish::class,
        ]);

        // Create users
        $this->user_owner= $this->_createUser(UserRole::ROLE_USER);
        $this->user_editor= $this->_createUser(UserRole::ROLE_USER);
        $this->user_without_relation= $this->_createUser(UserRole::ROLE_USER);
        $this->user_admin = $this->_createUser(UserRole::ROLE_ADMIN);
        
        // Create wishlists
        $this->public_wishlist = $this->_createWishlist('public');
        $this->private_wishlist = $this->_createWishlist('private');
        
        // Create wishes related to wishlists
        $this->wishRelatedToPublicWishlist = $this->_createWish($this->public_wishlist);
        $this->wishRelatedToPrivateWishlist = $this->_createWish($this->private_wishlist);
        
        // Create relation between wishlists and users
        $this->ownerPublicWishlist = $this->_createUserWishlist($this->user_owner, $this->public_wishlist, true, true);
        $this->ownerPrivateWishlist = $this->_createUserWishlist($this->user_owner, $this->private_wishlist, true, true);
        $this->editorPublicWishlist = $this->_createUserWishlist($this->user_editor, $this->public_wishlist, false, true);
        $this->editorPrivateWishlist = $this->_createUserWishlist($this->user_editor, $this->private_wishlist, false, true);

        // Create tokens
        $this->adminToken = $this->_createToken($this->user_admin);
        $this->ownerToken = $this->_createToken($this->user_owner);
        $this->editorToken = $this->_createToken($this->user_editor);
        $this->noRelationtoken = $this->_createToken($this->user_without_relation);
    }
    
    
    public function testGetWishById() : void 
    {
        // GET wish by id : sans token 
        $this->client->request('GET', "/wish/{$this->wishRelatedToPublicWishlist->getId()}");
        $this->assertEquals(401, $this->client->getResponse()->getStatusCode());
        
        // GET wish by id : token valide + admin right + private wishlist 
        $this->client->request('GET', "/wish/{$this->wishRelatedToPrivateWishlist->getId()}", [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $this->adminToken]);
        $this->assertEquals(200, $this->client->getResponse()->getStatusCode());
        
        // GET wish by id : token valide + owner right + public wishlist 
        $this->client->request('GET', "/wish/{$this->wishRelatedToPublicWishlist->getId()}", [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $this->ownerToken]);
        $this->assertEquals(200, $this->client->getResponse()->getStatusCode());
        
        // GET wish by id : token valide + owner right + private wishlist 
        $this->client->request('GET', "/wish/{$this->wishRelatedToPrivateWishlist->getId()}", [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $this->ownerToken]);
        $this->assertEquals(200, $this->client->getResponse()->getStatusCode());
        
        // GET wish by id : token valide + editor right + public wishlist
        $this->client->request('GET', "/wish/{$this->wishRelatedToPublicWishlist->getId()}", [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $this->editorToken]);
        $this->assertEquals(200, $this->client->getResponse()->getStatusCode());
        
        // GET wish by id : token valide + editor right + private wishlist
        $this->client->request('GET', "/wish/{$this->wishRelatedToPrivateWishlist->getId()}", [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $this->editorToken]);
        $this->assertEquals(200, $this->client->getResponse()->getStatusCode());
        
        // Get wish by id : token valide + no relation to public wishlist
        $this->client->request('GET', "/wish/{$this->wishRelatedToPublicWishlist->getId()}", [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $this->noRelationtoken]);
        $this->assertEquals(200, $this->client->getResponse()->getStatusCode());
        
        // Get wish by id : token valide + no relation to private wishlist 
        $this->client->request('GET', "/wish/{$this->wishRelatedToPrivateWishlist->getId()}", [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $this->noRelationtoken]);
        $this->assertEquals(403, $this->client->getResponse()->getStatusCode()); 
    }

    public function testGetWishByWishlistId() : void 
    {
        // GET wish by wishlist id : sans token 
        $this->client->request('GET', "/wish/{$this->public_wishlist->getId()}");
        $this->assertEquals(401, $this->client->getResponse()->getStatusCode());
        
        // GET wish by wishlist id : token valide + admin right + private wishlist 
        $this->client->request('GET', "/wish/{$this->private_wishlist->getId()}", [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $this->adminToken]);
        $this->assertEquals(200, $this->client->getResponse()->getStatusCode());
        
        // GET wish by id : token valide + owner right + public wishlist 
        $this->client->request('GET', "/wish/{$this->public_wishlist->getId()}", [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $this->ownerToken]);
        $this->assertEquals(200, $this->client->getResponse()->getStatusCode());
        
        // GET wish by id : token valide + owner right + private wishlist 
        $this->client->request('GET', "/wish/{$this->wishRelatedToPrivateWishlist->getId()}", [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $this->ownerToken]);
        $this->assertEquals(200, $this->client->getResponse()->getStatusCode());
        
        // GET wish by id : token valide + editor right + public wishlist
        $this->client->request('GET', "/wish/{$this->public_wishlist->getId()}", [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $this->editorToken]);
        $this->assertEquals(200, $this->client->getResponse()->getStatusCode());
        
        // GET wish by id : token valide + editor right + private wishlist
        $this->client->request('GET', "/wish/{$this->wishRelatedToPrivateWishlist->getId()}", [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $this->editorToken]);
        $this->assertEquals(200, $this->client->getResponse()->getStatusCode());
        
        // Get wish by id : token valide + no relation to public wishlist
        $this->client->request('GET', "/wish/{$this->public_wishlist->getId()}", [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $this->noRelationtoken]);
        $this->assertEquals(200, $this->client->getResponse()->getStatusCode());
        
        // Get wish by id : token valide + no relation to private wishlist 
        $this->client->request('GET', "/wish/{$this->private_wishlist->getId()}", [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $this->noRelationtoken]);
        $this->assertEquals(403, $this->client->getResponse()->getStatusCode()); 
    }


    public function testCreateWish() : void
    {
        // POST : without token 
        $this->client->request('POST', "/wish");
        $this->assertEquals(401, $this->client->getResponse()->getStatusCode());

        // POST : token + owner of wishlist + no data sent
        $this->client->request('POST', "/wish", [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $this->ownerToken]);
        $this->assertEquals(204, $this->client->getResponse()->getStatusCode());

        // POST : token + owner of wishlist 
        $public_wishlist_id = $this->public_wishlist->getId();
        $this->client->request('POST', "/wish", [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $this->ownerToken], json_encode([
            'title' => 'my wish title',
            'wishlist_id' => $public_wishlist_id
        ]));
        $this->assertEquals(201, $this->client->getResponse()->getStatusCode());

        // POST : token + editor of wishlist 
        $this->client->request('POST', "/wish", [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $this->editorToken], json_encode([
            'title' => 'my wish title',
            'wishlist_id' => $public_wishlist_id
        ]));
        $this->assertEquals(201, $this->client->getResponse()->getStatusCode());

        // POST : token + no relation with wishlist 
        $this->client->request('POST', "/wish", [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $this->noRelationtoken], json_encode([
            'title' => 'my wish title',
            'wishlist_id' => $this->public_wishlist->getId()
        ]));
        $this->assertEquals(403, $this->client->getResponse()->getStatusCode());
    }

    public function testUpdateWishById() : void
    {
        // PUT : without token 
        $this->client->request('PUT', "/wish/{$this->wishRelatedToPrivateWishlist->getId()}");
        $this->assertEquals(401, $this->client->getResponse()->getStatusCode());

        // PUT : token + owner of wishlist + no data sent
        $this->client->request('PUT', "/wish/{$this->wishRelatedToPublicWishlist->getId()}", [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $this->ownerToken]);
        $this->assertEquals(204, $this->client->getResponse()->getStatusCode());

        // PUT : token + owner of wishlist 
        $this->client->request('PUT', "/wish/{$this->wishRelatedToPublicWishlist->getId()}", [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $this->ownerToken], json_encode([
            'title' => 'my new wish title',
        ]));
        $this->assertEquals(201, $this->client->getResponse()->getStatusCode());

        // PUT : token + editor of wishlist 
        $this->client->request('PUT', "/wish/{$this->wishRelatedToPublicWishlist->getId()}", [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $this->editorToken], json_encode([
            'title' => 'my new wish title',
        ]));
        $this->assertEquals(201, $this->client->getResponse()->getStatusCode());

        // PUT : token + no relation with wishlist 
        $this->client->request('PUT', "/wish/{$this->wishRelatedToPublicWishlist->getId()}", [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $this->noRelationtoken], json_encode([
            'title' => 'my new wish title',
        ]));
        $this->assertEquals(403, $this->client->getResponse()->getStatusCode());
    }


    public function testDeleteWishById(): void 
    {
        // DELETE : without token
        $this->client->request('DELETE', "/wish/{$this->wishRelatedToPublicWishlist->getId()}");
        $this->assertEquals(401, $this->client->getResponse()->getStatusCode());

        // DELETE : token + owner right + no wish found
        $randomId = random_int(10, 100);
        $this->client->request('DELETE', "/wish/{$randomId}", [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $this->ownerToken]);
        $this->assertEquals(404, $this->client->getResponse()->getStatusCode());

        // DELETE : token + owner right 
        $this->client->request('DELETE', "/wish/{$this->wishRelatedToPublicWishlist->getId()}", [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $this->ownerToken]);
        $this->assertEquals(200, $this->client->getResponse()->getStatusCode());

        // DELETE : token + no relation with the wish
        $this->client->request('DELETE', "/wish/{$this->wishRelatedToPrivateWishlist->getId()}", [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $this->noRelationtoken]);
        $this->assertEquals(403, $this->client->getResponse()->getStatusCode());
    }


    private function _createWish(object $wishlist) : object 
    {
        // Create wish
        $wish = new Wish();
        $wish->setTitle($this->faker->title());
        $wish->setPriority(1);
        
        // Link the wish to one wishlist
        $wish->setWishlist($wishlist);
        
        $this->entityManager->persist($wish);
        $this->entityManager->flush();
        
        return $wish;
    }
    
    private function _createWishlist(string $status) : object 
    {
        // Create wishlist
        $wishlist =  new Wishlist();
        $wishlist->setName($this->faker->title());
        $wishlist->setStatus($status);
        
        $this->entityManager->persist($wishlist);
        $this->entityManager->flush();
        
        return $wishlist;
    }
    
    
    private function _createUserWishlist(object $user, object $wishlist, bool $isOwner, bool $canEdit) : object
    {
        // Link user to wishlist 
        $userWishlist = new UserWishlist();
        $userWishlist->setUser($user);
        $userWishlist->setWishlist($wishlist);
        $userWishlist->setOwner($isOwner);
        $userWishlist->setCanEdit($canEdit);

        $this->entityManager->persist($userWishlist);
        $this->entityManager->flush();
        
        return $userWishlist;
    }
    
    
    private function _createToken(object $user): string
    {
        $jwtManager = static::getContainer()->get(JWTTokenManagerInterface::class);
        
        return $jwtManager->create($user);
    }
    
    
    public function _createUser(string $role) : object 
    {
        $user = new User();
        $user->setUsername($this->faker->userName());
        
        $plaintextPassword = 'password';
        $user->setPassword($plaintextPassword);
        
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