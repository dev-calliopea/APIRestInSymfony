<?php

namespace App\Controller;

use App\Entity\UserWishlist;
use App\Repository\UserRepository;
use App\Repository\WishlistRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/user_wishlist')]
class UserWishlistController extends AbstractController
{
    #[Route('/', name: 'app_user_wishlist', methods: ['POST'])]
    public function addUserToWishlist(Request $request, WishlistRepository $wishlistRepository, UserRepository $userRepository, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->json(['message' => 'Unauthorized'], Response::HTTP_UNAUTHORIZED);
        }

        $data = json_decode($request->getContent(), true);
        $requestedUserId = $data['user_id'];

        $userToAdd = $userRepository->find($requestedUserId);
        $wishlist = $wishlistRepository->find($data['wishlist_id']);
        $userWishlistRepository = $entityManager->getRepository(UserWishlist::class);
        $userConnectedWishlist = $userWishlistRepository->findOneBy([
            'user' => $user,
            'wishlist' => $wishlist,
        ]);

        if ($userConnectedWishlist->getUser() !== $user && $userConnectedWishlist->getWishlist() !== $wishlist) {
            return $this->json(['message' => 'User UNAUTHORIZED'], Response::HTTP_UNAUTHORIZED);
        }

        if (!$userToAdd || !$wishlist) {
            return $this->json(['message' => 'User or Wishlist not found'], Response::HTTP_NOT_FOUND);
        }

        $userWishlist = new UserWishlist();
        $userWishlist->setUser($userToAdd);
        $userWishlist->setWishlist($wishlist);
        $userWishlist->setOwner(false);
        $userWishlist->setCanEdit(true);

        $entityManager->persist($userWishlist);
        $entityManager->flush();

        return $this->json(['message' => 'User added to wishlist successfully'], Response::HTTP_CREATED);
    }

    #[Route('/get_user_id/{wishlistId}', name: 'app_get_user_id', methods: ['GET'])]
    public function getUserIdByWishlistId(int $wishlistId, EntityManagerInterface $entityManager): Response
    {
        $userWishlistRepository = $entityManager->getRepository(UserWishlist::class);
        $userWishlist = $userWishlistRepository->findOneBy(['wishlist' => $wishlistId]);

        if (!$userWishlist) {
            return $this->json(['message' => 'User not found for this wishlist'], Response::HTTP_NOT_FOUND);
        }

        $userId = $userWishlist->getUser()->getId();

        return $this->json(['user_id' => $userId], Response::HTTP_OK);
    }

    #[Route('/get_all_users_with_wishlist_status/{wishlistId}', name: 'app_get_all_users_with_wishlist_status', methods: ['GET'])]
    public function getAllUsersWithWishlistStatus(int $wishlistId, UserRepository $userRepository, WishlistRepository $wishlistRepository): Response
    {
        $wishlist = $wishlistRepository->find($wishlistId);
        if (!$wishlist) {
            return $this->json(['message' => 'Wishlist not found'], Response::HTTP_NOT_FOUND);
        }

        $allUsers = $userRepository->findAll();
        $usersWithStatus = [];

        foreach ($allUsers as $user) {
            $isLinked = $user->getUserWishlists()->exists(function ($key, $userWishlist) use ($wishlistId) {
                return $userWishlist->getWishlist()->getId() === $wishlistId;
            });

            $usersWithStatus[] = [
                'id' => $user->getId(),
                'username' => $user->getUsername(),
                'isLinked' => $isLinked,
            ];
        }

        return $this->json($usersWithStatus, Response::HTTP_OK);
    }

    #[Route('/remove', name: 'app_remove_user_wishlist', methods: ['DELETE'])]
    public function removeUserFromWishlist(Request $request, WishlistRepository $wishlistRepository, UserRepository $userRepository, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->json(['message' => 'Unauthorized'], Response::HTTP_UNAUTHORIZED);
        }

        $data = json_decode($request->getContent(), true);
        $requestedUserId = $data['user_id'];
        $wishlistId = $data['wishlist_id'];

        $userToRemove = $userRepository->find($requestedUserId);
        $wishlist = $wishlistRepository->find($wishlistId);

        $userWishlistRepository = $entityManager->getRepository(UserWishlist::class);
        $userConnectedWishlist = $userWishlistRepository->findOneBy([
            'user' => $user,
            'wishlist' => $wishlist,
        ]);

        if ($userConnectedWishlist->getUser() !== $user && $userConnectedWishlist->getWishlist() !== $wishlist) {
            return $this->json(['message' => 'User UNAUTHORIZED'], Response::HTTP_UNAUTHORIZED);
        }

        if (!$userToRemove || !$wishlist) {
            return $this->json(['message' => 'User or Wishlist not found'], Response::HTTP_NOT_FOUND);
        }

        $userWishlist = $userWishlistRepository->findOneBy([
            'user' => $userToRemove,
            'wishlist' => $wishlist,
        ]);

        if (!$userWishlist) {
            return $this->json(['message' => 'User is not linked to this wishlist'], Response::HTTP_NOT_FOUND);
        }

        $entityManager->remove($userWishlist);
        $entityManager->flush();

        return $this->json(['message' => 'User removed from wishlist successfully'], Response::HTTP_OK);
    }
}
