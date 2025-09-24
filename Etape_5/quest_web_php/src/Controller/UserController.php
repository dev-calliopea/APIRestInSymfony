<?php

namespace App\Controller;

use App\Entity\User;
use App\Enum\UserRole;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/user')]
class UserController extends AbstractController
{
    #[Route(name: 'get_all_users', methods: ['GET'])]
    public function getUsers(Request $request, UserRepository $userRepository): Response
    {
        if (!$this->_isRequestValid($request)) {
            return $this->_sendHttp401();
        }

        $users = $userRepository->findAll();

        $formattedUsers = [];
        foreach ($users as $user) {
            $formattedUsers[] = [
                'id' => $user->getId(),
                'username' => $user->getUsername(),
                'role' => $user->getRole()
            ];
        }

        return $this->json($formattedUsers, 200);
    }


    #[Route('/{id}', name: 'get_user_by_id', methods: ['GET'])]
    public function getUserById(int $id, Request $request, UserRepository $userRepository): Response
    {
        if (!$this->_isRequestValid($request)) {
            return $this->_sendHttp401();
        }

        $user = $userRepository->findOneBy(["id" => $id]);

        if (!$user) {
            return $this->_sendHttp404();
        }

        $formattedAddresses = [];
        foreach ($user->getAddresses() as $address) {
            $formattedAddresses[] = [
                'id' => $address->getId(),
                'street' => $address->getStreet(),
                'city' => $address->getCity(),
                'postalCode' => $address->getPostalCode(),
                'country' => $address->getCountry(),
            ];
        }

        $formattedUser =  
        [
            'id' => $user->getId(),
            'username' => $user->getUsername(),
            'role' => $user->getRole(), 
            'addresses' => $formattedAddresses
        ];
        
        return $this->json($formattedUser, 200);
    }


    #[Route('/{id}', name: 'update_user_by_id', methods: ['PUT'])]
    public function updateUserById(int $id, Request $request, EntityManagerInterface $entityManager, UserRepository $userRepository, JWTTokenManagerInterface $jwtManager): Response
    {
        if (!$this->_isRequestValid($request)) {
            return $this->_sendHttp401();
        }

        /** @var User $user */
        $user = $this->getUser();
        if ($user->getRoles() === UserRole::ROLE_USER) {
            return $this->_sendHttp403();
        }

        $requestUser = $userRepository->findOneBy(["id" => $id]);
        $requestData = json_decode($request->getContent(), true);

        if (is_array($requestData)) {
            $user = $this->_updateUserProperties($requestUser, $requestData);
            $entityManager->flush();

            // Recreate token based on new infos
            $token = $jwtManager->create($user);
        }

        // return $this->json($user, 200);
        return $this->json([
            'id' => $user->getId(),
            'username' => $user->getUsername(),
            'role' => $user->getRole(),
            'token' => $token
        ], 200);

    }


    #[Route('/{id}', name: 'delete_user_by_id', methods: ['DELETE'])]
    public function deleteUserById(int $id, Request $request, EntityManagerInterface $entityManager, UserRepository $userRepository): Response
    {
        if (!$this->_isRequestValid($request)) {
            return $this->_sendHttp401();
        }

        /** @var User $user */
        $user = $this->getUser();
        $requestUser = $userRepository->findOneBy(["id" => $id]);

        // User not found 
        if (!$requestUser) {
            return $this->_sendHttp404();
        }

        // Prevent user to delete other user if not admin
        if ($user->getRole() !== UserRole::ROLE_ADMIN) {
            if ($user->getId() !== $id) {
                return $this->_sendHttp403();
            }
        }

        try {
            $entityManager->remove($requestUser);
            $entityManager->flush();
            $hasBeenDeleted = true;
            $error = "";
    
        } catch (\Exception $e) {
            $hasBeenDeleted = false;
            $error = $e->getMessage();
        }

        $res = ["success" => $hasBeenDeleted, "error" => $error];
        return $this->json($res, 200);
    }


    private function _updateUserProperties(User $user, array $requestData) : object
    {
        if (isset($requestData['username']) && $requestData['username'] !== $user->getUsername()) {
            $user->setUsername($requestData['username']);
        }

        if (isset($requestData['role']) && $requestData['role'] !== $user->getRole()) {
            $user->setRole($requestData['role']);
        }

        return $user;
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
        $res = ['error' => 'Invalid credentials'];
        return $this->json($res, 401);
    }


    private function _sendHttp403() : Response
    {
        $res = ['error' => 'Unauthorized action'];
        return $this->json($res, 403);
    }


    private function _sendHttp404() : Response
    {
        $res =['error' => 'User doesnt exists'];
        return $this->json($res, 404);
    }
}
