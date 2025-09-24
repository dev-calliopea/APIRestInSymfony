<?php

namespace App\Controller;

use App\Entity\User;
use App\Enum\UserRole;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class AuthenticationController extends AbstractController
{

    #[Route('/register', methods: ['POST'])]
public function register(Request $request, EntityManagerInterface $entityManager): JsonResponse
{
    $requestData = json_decode($request->getContent(), true);

    $username = strtolower($requestData['username'] ?? null);
    $password = $requestData['password'] ?? null;

    if (!$username || !$password) {
        return new JsonResponse(['error' => 'Missing username or password'], JsonResponse::HTTP_BAD_REQUEST);
    }

    $existingUser = $entityManager->getRepository(User::class)->findOneBy(['username' => $username]);
    if ($existingUser) {
        return new JsonResponse(['error' => 'Username already exists'], JsonResponse::HTTP_CONFLICT);
    }

    $user = new User();
    $user->setUsername($username);
    $user->setPassword($password);
    $user->setRole(UserRole::ROLE_USER);

    $entityManager->persist($user);
    $entityManager->flush();

    return new JsonResponse([
        'id' => $user->getId(),
        'username' => $user->getUsername(),
        'role' => $user->getRole()
    ], JsonResponse::HTTP_CREATED);
}
}
