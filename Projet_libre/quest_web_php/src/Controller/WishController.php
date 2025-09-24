<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\Wish;
use App\Entity\Wishlist;
use App\Enum\UserRole;
use App\Repository\UserWishlistRepository;
use App\Repository\WishlistRepository;
use App\Repository\WishRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;


#[Route('/wish')]
class WishController extends AbstractController
{
    const DEFAULT_PRIORITY = 0; 
    
    #[Route('/byWishlist/{id}', name: 'get_wishes_by_wishlist', methods: ['GET'])]
    public function getWishesByWishlist(Request $request, int $id, WishRepository $wishRepository, WishlistRepository $wishlistRepository, UserWishlistRepository $userWishlistRepository): Response
    { 
        if (!$this->_isRequestValid($request)) {
            return $this->_sendHttp401();
        }
        
        // Is the user linked to the related wishlist ?
        /** @var User $user */
        $user = $this->getUser();
        $id_user = $user->getId();
        $userWishlist = $userWishlistRepository->findOneBy(["user" => $id_user, "wishlist" => $id]);
        
        // Get related wishlist status
        $wishlist = $wishlistRepository->findOneBy(["id" => $id]);
        $isWishlistPrivate = $wishlist->getStatus() === "private";
        
        // If the related wishlist is private, the User must be linked to it (owner or editor) to access to wishes
        if ($user->getRole() === UserRole::ROLE_USER && $isWishlistPrivate && !$userWishlist) { 
            return $this->_sendHttp403();
        }
        
        $wishes = $wishRepository->findBy(["wishlist" => $id]);
        $formattedWishes = [];
        foreach ($wishes as $wish) {
            $formattedWishes[] = [
                'id' => $wish->getId(),
                'wishlist_id' => $wish->getWishlist()->getId(),
                'image' => $wish->getImage(),
                'title' => $wish->getTitle(),
                'description' => $wish->getDescription(),
                'link' => $wish->getLink(),
                'priority' => $wish->getPriority(),
                'note' => $wish->getNote()
            ];
        }
        
        return $this->json($formattedWishes, 200);
    }
    
    
    #[Route('/{id}', name: 'get_wish_by_id', methods: ['GET'])]
    public function getWishById(Request $request, int $id, WishRepository $wishRepository, UserWishlistRepository $userWishlistRepository): Response
    { 
        if (!$this->_isRequestValid($request)) {
            return $this->_sendHttp401();
        }
        
        // Get wish and related wishlist
        $wish = $wishRepository->findOneBy(["id" => $id]);
        if (empty($wish)){
            return $this->_sendHttp404();
        }

        $relatedWishlist = $wish->getWishlist();
        $isWishlistPrivate = $relatedWishlist->getStatus() === "private";
        
        // Is the user linked to the related wishlist ? 
        /** @var User $user */
        $user = $this->getUser();
        $id_user = $user->getId();
        $userWishlist = $userWishlistRepository->findOneBy(["user" => $id_user, "wishlist" => $relatedWishlist->getId()]);
        
        $canAccessData = false; 
        if (!empty($userWishlist) && ($userWishlist->isOwner() || $userWishlist->isCanEdit())) {
            $canAccessData = true;
        } 

        // If the related wishlist is private, the User must be linked to it (owner or editor) to access to the wish
        if ($user->getRole() === UserRole::ROLE_USER && $isWishlistPrivate && !$canAccessData) { 
            return $this->_sendHttp403();
        }
        
        $wish = [
            'id' => $wish->getId(),
            'wishlist_id' => $wish->getWishlist()->getId(),
            'image' => $wish->getImage(),
            'title' => $wish->getTitle(),
            'description' => $wish->getDescription(),
            'link' => $wish->getLink(),
            'priority' => $wish->getPriority(),
            'note' => $wish->getNote()
        ];
        
        return $this->json($wish, 200);
    }
    
    
    #[Route(name: 'create_wish', methods: ['POST'])]
    public function createWish(Request $request, EntityManagerInterface $entityManager, WishlistRepository $wishlistRepository, UserWishlistRepository $userWishlistRepository): Response
    {
        if (!$this->_isRequestValid($request)) {
            return $this->_sendHttp401();
        }
        
        // Get data
        $requestData = json_decode($request->getContent(), true);
        if (empty($requestData)) {
            return $this->_sendHttp204();
        }
        $relatedWishlist = $wishlistRepository->findOneBy(["id" => $requestData["wishlist_id"]]);

        // If user has no relation with the related wishlist, prevent him to create a wish
        /** @var User $user */
        $user = $this->getUser();
        $userWishlist = $userWishlistRepository->findOneBy(["user" => $user->getId(), "wishlist" => $relatedWishlist->getId()]);
        if (empty($userWishlist)) {
            return $this->_sendHttp403();
        }
        
        // Validate data
        $validationErrors = $this->_validateWishData($requestData);
        if ($validationErrors) {
            $res = ["error" => $validationErrors];
            return $this->json($res, 400);
        }
        
        // Create wish
        $wish = $this->_createWish($relatedWishlist, $requestData);
        $entityManager->persist($wish);
        $entityManager->flush();
        
        $wish = [
            'id' => $wish->getId(),
            'wishlist_id' => $wish->getWishlist()->getId(),
            'image' => $wish->getImage(),
            'title' => $wish->getTitle(),
            'description' => $wish->getDescription(),
            'link' => $wish->getLink(),
            'priority' => $wish->getPriority(),
            'note' => $wish->getNote()
        ];
        
        return $this->json($wish, 201);
    }
    
    
    #[Route('/{id}', name: 'update_wish_by_id', methods: ['PUT'])]
    public function updateWishById(Request $request, int $id, WishRepository $wishRepository, EntityManagerInterface $entityManager, WishlistRepository $wishlistRepository, UserWishlistRepository $userWishlistRepository)
    {
        if (!$this->_isRequestValid($request)) {
            return $this->_sendHttp401();
        }
        
        // Get data
        $requestData = json_decode($request->getContent(), true);
        if (empty($requestData)) {
            return $this->_sendHttp204();
        }
        
        // Get wish and related wishlist
        $wish = $wishRepository->findOneBy(["id" => $id]);
        if (empty($wish)) {
            return $this->_sendHttp204();
        }
        $relatedWishlist = $wish->getWishlist();

        // If user has no relation with the related wishlist, prevent him to update a wish
        /** @var User $user */
        $user = $this->getUser();
        $userWishlist = $userWishlistRepository->findOneBy(["user" => $user->getId(), "wishlist" => $relatedWishlist->getId()]);
        if (empty($userWishlist)) {
            return $this->_sendHttp403();
        }
                
        $wish = $this->_updateWish($wish, $requestData);
        $entityManager->flush();
        
        $wish = [
            'id' => $wish->getId(),
            'wishlist_id' => $wish->getWishlist()->getId(),
            'image' => $wish->getImage(),
            'title' => $wish->getTitle(),
            'description' => $wish->getDescription(),
            'link' => $wish->getLink(),
            'priority' => $wish->getPriority(),
            'note' => $wish->getNote()
        ];
        
        return $this->json($wish, 201);  
    }
    
    
    #[Route('/{id}', name: 'delete_wish_by_id', methods: ['DELETE'])]
    public function deleteWishById(Request $request, int $id, WishRepository $wishRepository, UserWishlistRepository $userWishlistRepository, EntityManagerInterface $entityManager): Response
    {
        if (!$this->_isRequestValid($request)) {
            return $this->_sendHttp401();
        }
        
        // Get wish & related wishlist
        $wish = $wishRepository->findOneBy(["id" => $id]);
        if (empty($wish)) {
            return $this->_sendHttp404();
        }
        $relatedWishlist = $wish->getWishlist();

        // If user has no relation with the related wishlist, prevent him to delete the wish
        /** @var User $user */
        $user = $this->getUser();
        $userWishlist = $userWishlistRepository->findOneBy(["user" => $user->getId(), "wishlist" => $relatedWishlist->getId()]);
        if (empty($userWishlist)) {
            return $this->_sendHttp403();
        }
        
        // Delete the wish
        try {
            $entityManager->remove($wish);
            $entityManager->flush();
            $hasBeenDeleted = true;
            
        } catch (\Exception $e) {
            $hasBeenDeleted = false;
        }
        
        $res = ["success" => $hasBeenDeleted];
        return $this->json($res, 200);
    }
    
    
    private function _validateWishData(array $requestData): array
    {
        $errors = [];
        
        if (empty($requestData['title'])) {
            $errors[] = 'The title field is required.';
        }
        return $errors;
    }
    
    
    private function _createWish(Wishlist $relatedWishlist, array $requestData): Wish
    {
        $wish = new Wish();
        $wish->setWishlist($relatedWishlist);
        
        if (isset($requestData['image'])) {
            $wish->setImage($requestData['image']);
        }
        
        if (isset($requestData['title'])) {
            $wish->setTitle($requestData['title']);
        }
        
        if (isset($requestData['description'])) {
            $wish->setDescription($requestData['description']);
        }
        
        if (isset($requestData['link'])) {
            $wish->setLink($requestData['link']);
        }
        
        if (isset($requestData['priority'])) {
            $wish->setPriority($requestData['priority']);
        } else {
            $wish->setPriority(self::DEFAULT_PRIORITY);
        }
        
        if (isset($requestData['note'])) {
            $wish->setNote($requestData['note']);
        }
        
        return $wish;
    }
    
    
    private function _updateWish(Wish $wish, array $requestData): object
    {
        
        if (isset($requestData['image'])) {
            $wish->setImage($requestData['image']);
        }
        
        if (isset($requestData['title'])) {
            $wish->setTitle($requestData['title']);
        }
        
        if (isset($requestData['description'])) {
            $wish->setDescription($requestData['description']);
        }
        
        if (isset($requestData['link'])) {
            $wish->setLink($requestData['link']);
        }
        
        if (isset($requestData['priority'])) {
            $wish->setPriority($requestData['priority']);
        }
        
        if (isset($requestData['note'])) {
            $wish->setNote($requestData['note']);
        }
        
        return $wish;
    }
    
    
    private function _isRequestValid($request) : bool
    {
        return $this->_hasToken($request);
    }
    
    
    private function _hasToken($request) : bool
    {
        $token = $request->headers->get('Authorization');
        
        return $token ? true : false;
    }
    
    
    private function _sendHttp401() : Response
    {
        $res = ["error" => "Invalid credentials"];
        return $this->json($res, 401);
    }
    

    private function _sendHttp403() : Response
    {
        $res = ["error" => "Unauthorized action"];
        return $this->json($res, 403);
    }
    

    private function _sendHttp404() : Response 
    {
        $res = ['error' => 'The wish doesn\'t exist'];
        return $this->json($res, 404);
    }


    private function _sendHttp204() : Response 
    {
        $res = ['error' => 'No content sent'];
        return $this->json($res, 204);
    }
}