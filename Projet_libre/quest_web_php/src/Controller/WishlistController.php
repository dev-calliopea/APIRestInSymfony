<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\Wishlist;
use App\Entity\UserWishlist;
use App\Repository\WishlistRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/wishlist')]
class WishlistController extends AbstractController
{
    #[Route('/', name: 'get_all_wishlists', methods: ['GET'])]
    public function getAllWishlists(Request $request, WishlistRepository $wishlistRepository): Response
    {
        if (!$this->_isRequestValid($request)) {
            return $this->_sendHttp401();
        }
        /** @var User $user */
        $user = $this->getUser();
        if (!$user) {
            return $this->_sendHttp401();
        }
        $wishlists = [];
        if (in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            $wishlists = $wishlistRepository->findAll();
        } else {
            $publicWishlists = $wishlistRepository->findBy(['status' => 'public']);
            $userWishlists = $user->getUserWishlists();

            $wishlists = array_merge($publicWishlists, array_map(function ($userWishlist) {
                return $userWishlist->getWishlist();
            }, $userWishlists->toArray()));
        }
        $formattedWishlists = array_map(function ($wishlist) {
            return $this->_formatWishlist($wishlist);
        }, $wishlists);
        return $this->json($formattedWishlists, 200);
    }

    #[Route('/user/{userId}', name: 'get_user_wishlists', methods: ['GET'])]
    public function getUserWishlists(int $userId, Request $request, EntityManagerInterface $entityManager): Response
    {
        if (!$this->_isRequestValid($request)) {
            return $this->_sendHttp401();
        }

        $user = $entityManager->getRepository(User::class)->find($userId);
        if (!$user) {
            return $this->json(['message' => 'User not found'], 404);
        }

        $userWishlists = $user->getUserWishlists();
        $formattedWishlists = array_map(function ($userWishlist) {
            return $this->_formatWishlist($userWishlist->getWishlist());
        }, $userWishlists->toArray());

        return $this->json($formattedWishlists, 200);
    }

    #[Route('/{id}', name: 'get_wishlist_by_id', methods: ['GET'])]
    public function getWishlistById(int $id, Request $request, WishlistRepository $wishlistRepository): Response
    {
        if (!$this->_isRequestValid($request)) {
            return $this->_sendHttp401();
        }

        /** @var User $user */
        $user = $this->getUser();
        if (!$user) {
            return $this->_sendHttp401();
        }

        $wishlist = $wishlistRepository->find($id);
        if (!$wishlist) {
            return $this->json(['message' => 'Not Found'], 404);
        }

        if (!$this->_canAccessData($wishlist)) {
            return $this->json(['message' => 'Forbidden'], 403);
        }

        $formattedWishlist = $this->_formatWishlist($wishlist);

        return $this->json($formattedWishlist, 200);
    }

    #[Route('/name/{name}', name: 'get_wishlist_by_name', methods: ['GET'])]
    public function getWishlistByName(string $name, Request $request, WishlistRepository $wishlistRepository): Response
    {
        if (!$this->_isRequestValid($request)) {
            return $this->_sendHttp401();
        }

        /** @var User $user */
        $user = $this->getUser();
        if (!$user) {
            return $this->_sendHttp401();
        }

        $wishlist = $wishlistRepository->findOneBy(['name' => $name]);
        if (!$wishlist) {
            return $this->json(['message' => 'Not Found'], 404);
        }

        if (!$this->_canAccessData($wishlist)) {
            return $this->json(['message' => 'Forbidden'], 403);
        }

        $formattedWishlist = $this->_formatWishlist($wishlist);

        return $this->json($formattedWishlist, 200);
    }

    #[Route('/', name: 'create_wishlist', methods: ['POST'])]
    public function createWishlist(Request $request, EntityManagerInterface $entityManager): Response
    {
        if (!$this->_isRequestValid($request)) {
            return $this->_sendHttp401();
        }

        /** @var User $user */
        $user = $this->getUser();
        if (!$user) {
            return $this->_sendHttp401();
        }

        $data = json_decode($request->getContent(), true);
        $wishlist = new Wishlist();
        $wishlist->setName($data['name']);
        $wishlist->setStatus($data['status']);

        $userWishlist = new UserWishlist();
        $userWishlist->setUser($user);
        $userWishlist->setWishlist($wishlist);
        $userWishlist->setOwner(true);
        $userWishlist->setCanEdit(true);

        $entityManager->persist($wishlist);
        $entityManager->persist($userWishlist);
        $entityManager->flush();

        return $this->json($this->_formatWishlist($wishlist), 201);
    }

    #[Route('/{id}', name: 'update_wishlist', methods: ['PUT'])]
    public function updateWishlist(int $id, Request $request, WishlistRepository $wishlistRepository, EntityManagerInterface $entityManager): Response
    {
        if (!$this->_isRequestValid($request)) {
            return $this->_sendHttp401();
        }

        /** @var User $user */
        $user = $this->getUser();
        if (!$user) {
            return $this->_sendHttp401();
        }

        $wishlist = $wishlistRepository->find($id);
        if (!$wishlist) {
            return $this->json(['message' => 'Not Found'], 404);
        }

        if (!$this->_canEdit($wishlist)) {
            return $this->json(['message' => 'Forbidden'], 403);
        }

        $data = json_decode($request->getContent(), true);
        $wishlist->setName($data['name']);
        $wishlist->setStatus($data['status']);

        $entityManager->flush();

        return $this->json($this->_formatWishlist($wishlist), 200);
    }

    #[Route('/{id}', name: 'delete_wishlist', methods: ['DELETE'])]
    public function deleteWishlist(int $id, Request $request, WishlistRepository $wishlistRepository, EntityManagerInterface $entityManager): Response
    {
        if (!$this->_isRequestValid($request)) {
            return $this->_sendHttp401();
        }

        /** @var User $user */
        $user = $this->getUser();
        if (!$user) {
            return $this->_sendHttp401();
        }

        $wishlist = $wishlistRepository->find($id);
        if (!$wishlist) {
            return $this->json(['message' => 'Not Found'], 404);
        }

        if (!$this->_canDelete($wishlist)) {
            return $this->json(['message' => 'Forbidden'], 403);
        }

        $entityManager->remove($wishlist);
        $entityManager->flush();

        return $this->json(['success' => true], 200);
    }

    private function _isRequestValid(Request $request): bool
    {
        // Logic to validate the request, e.g., check for authentication token
        return true;
    }

    private function _canAccessData(Wishlist $wishlist): bool
    {
        /** @var User|null $user */
        $user = $this->getUser();
        if (!$user)
            /** @var User|null $user */
            $user = $this->getUser();
        if (!$user) {
            return false;
        }
        if (in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            return true;
        }

        $userWishlists = $wishlist->getUserWishlists();
        foreach ($userWishlists as $userWishlist) {
            if ($userWishlist->getUser() === $user) {
                return true;
            }
        }

        return $wishlist->getStatus() === 'public';
    }

    private function _canEdit(Wishlist $wishlist): bool
    {
        /** @var User|null $user */
        $user = $this->getUser();
        if (!$user) {
            return false;
        }
        if (in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            return true;
        }

        $userWishlists = $wishlist->getUserWishlists();
        foreach ($userWishlists as $userWishlist) {
            if ($userWishlist->getUser() === $user && $userWishlist->isCanEdit()) {
                return true;
            }
        }

        return false;
    }

    private function _canDelete(Wishlist $wishlist): bool
    {
        /** @var User|null $user */
        $user = $this->getUser();
        if (!$user) {
            return false;
        }
        if (in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            return true;
        }

        $userWishlists = $wishlist->getUserWishlists();
        foreach ($userWishlists as $userWishlist) {
            if ($userWishlist->getUser() === $user && $userWishlist->isOwner()) {
                return true;
            }
        }

        return false;
    }

    private function _formatWishlist(Wishlist $wishlist): array
    {
        $owner = null;
        $canEdit = null;
        $userWishlists = $wishlist->getUserWishlists();

        if (!$userWishlists->isEmpty()) {
            $firstUserWishlist = $userWishlists->first();
            $owner = $firstUserWishlist->isOwner();
            $canEdit = $firstUserWishlist->isCanEdit();
        }

        return [
            'id' => $wishlist->getId(),
            'name' => $wishlist->getName(),
            'status' => $wishlist->getStatus(),
            'owner' => $owner,
            'canEdit' => $canEdit,
        ];
    }

    private function _sendHttp401(): Response
    {
        return $this->json(['error' => 'Unauthorized'], 401);
    }
}
