<?php

namespace App\Controller;

use App\Entity\User;
use App\Enum\UserRole;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class AuthenticationController extends AbstractController
{


    #[Route('/register', methods: ['POST'])]
    public function register(Request $request, EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordEncoder, JWTTokenManagerInterface $jwtManager): JsonResponse
    {
        $requestData = json_decode($request->getContent(), true);

        $username = strtolower($requestData['username'] ?? "");
        $password = $requestData['password'] ?? "";

        if (!$username || !$password) {
            $res = ['error' => 'Missing username or password'];
            return $this->json($res, 400);
        }

        $existingUser = $entityManager->getRepository(User::class)->findOneBy(['username' => $username]);
        if ($existingUser) {
            $res = ['error' => 'Username already exists'];
            return $this->json($res, 409);
        }

        $user = new User();
        $user->setUsername($username);
        $user->setPassword($passwordEncoder->hashPassword($user,$password));
        $user->setRole(UserRole::ROLE_USER);

        $entityManager->persist($user);
        $entityManager->flush();
        $token = $jwtManager->create($user);
        $res = [
            'id' => $user->getId(),
            'username' => $user->getUsername(),
            'role' => $user->getRole(),
            'creationDate' => $user->getCreationDate(),
            'updateDate' => $user->getUpdatedDate(),
            'token' => $token
        ];

        return $this->json($res, 201);
    }


    #[Route('/authenticate', methods: ['POST'])]
    public function authenticate(Request $request, UserPasswordHasherInterface $passwordEncoder, JWTTokenManagerInterface $jwtManager, EntityManagerInterface $entityManager): JsonResponse
    {
        $requestData = json_decode($request->getContent(), true);
        $username = $requestData['username'] ?? null;
        $password = $requestData['password'] ?? null;

        if (!$username || !$password) {
            $res = ['error' => 'Missing username or password'];
            return $this->json($res, 400);
        }

        $user = $entityManager->getRepository(User::class)->findOneBy(['username' => $username]);

        if (!$user) {
            return $this->_sendHttp401();
        }

        if (!$passwordEncoder->isPasswordValid($user, $password)) {
            return $this->_sendHttp401();
        }

        $token = $jwtManager->create($user);

        $res = [
            'token' => $token,
        ];
                
        return $this->json($res, 200);
    }


    #[Route('/me', methods: ['GET'])]
    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $this->getUser();
        
        if (!$user) {
            $res = ['error' => 'Unauthorized'];
            return $this->json($res, 401);
        }

        $res = [
            'id' => $user->getId(),
            'username' => $user->getUsername(),
            'role' => $user->getRole()
        ];

        return $this->json($res, 200);
    }  
    

    private function _sendHttp401() : Response
    {
        $res = ["error" => "Invalid credentials"];
        return $this->json($res, 401);
    }
}
