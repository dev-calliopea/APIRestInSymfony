<?php
namespace App\DataFixtures;

use App\Entity\UserWishlist;
use App\Entity\Wishlist;
use App\Entity\Wish;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;


class AppFixtures extends Fixture
{
    private $passwordHasher;

    public function __construct(UserPasswordHasherInterface $passwordHasher)
    {
        $this->passwordHasher = $passwordHasher;
    }

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create();
        $wishlistStatus = ["public", "private"];
        $userRoles = ["ROLE_USER", "ROLE_ADMIN"];
        $users = [];

        // Create 5 users
        for ($i = 0; $i < 5; $i++) {
            $user = new User();
            $user->setUsername($faker->userName());

            // Set hashed password
            $plaintextPassword = 'password';
            $hashedPassword = $this->passwordHasher->hashPassword($user, $plaintextPassword);
            $user->setPassword($hashedPassword);
    
            // Alternating between admin and user 
            $role = $userRoles[$i % 2];
            $user->setRole($role);
    
            $manager->persist($user);
            $users[] = $user;
        }
    
        // Create 5 wishlists
        for ($i = 0; $i < 5; $i++) {
            $wishlist = new Wishlist();
            $wishlist->setName($faker->name());
    
            // Alternating between "public" and "private"
            $status = $wishlistStatus[$i % 2];
            $wishlist->setStatus($status);
    
            $manager->persist($wishlist);
    
            // Create 10 wishes related to this wishlist
            for ($j = 0; $j < 10; $j++) {
                $wish = new Wish();
                $wish->setTitle($faker->sentence());
                $wish->setPriority(rand(0, 5));
                $wish->setWishlist($wishlist);
    
                $manager->persist($wish);
            }
    
            // Create UserWishlist relationships
            foreach ($users as $index => $user) {
                $userWishlist = new UserWishlist();
                $userWishlist->setUser($user);

                $isOwner = ($i % 2 === 0); // Alternating owner and non-owners
                $userWishlist->setOwner($isOwner);

                if ($isOwner) {
                    $userWishlist->setCanEdit(true); // Owner can always edit
                } else {
                    $canEdit = ($index % 2 === 0); // Alternating canEdit for non-owners
                    $userWishlist->setCanEdit($canEdit);
                }

                $userWishlist->setWishlist($wishlist);
    
                $manager->persist($userWishlist);
            }
        }
    
        $manager->flush();
    }
}