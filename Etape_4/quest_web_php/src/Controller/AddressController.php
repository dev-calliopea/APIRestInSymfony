<?php

namespace App\Controller;

use App\Entity\User;
use App\Enum\UserRole;
use App\Entity\Address;
use App\Repository\AddressRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/address')]
class AddressController extends AbstractController
{

    #[Route(name: 'get_all_addresses', methods: ['GET'])]
    public function getAllAddresses(Request $request, AddressRepository $addressRepository): Response
    { 
        if (!$this->_isRequestValid($request)) {
            return $this->_sendHttp401();
        }

        /** @var User $user */
        $user = $this->getUser();

        // If USER, only send its own addresses
        if ($user->getRole() === UserRole::ROLE_USER)
        {
            $addresses = $user->getAddresses();
        }
        else {
            $addresses = $addressRepository->findAll();
        }

        $formattedAddresses = [];
        foreach ($addresses as $address) {
            $formattedAddresses[] = [
                'id' => $address->getId(),
                'user_id' => $address->getUser()->getId(),
                'street' => $address->getStreet(),
                'postalCode' => $address->getPostalCode(),
                'city' => $address->getCity(),
                'country' => $address->getCountry(),
                'creationDate' => $address->getCreationDate(),
                'updateDate' => $address->getUpdatedDate()
            ];
        }

        return $this->json($formattedAddresses, 200);
    }


    #[Route('/{id}', name: 'get_address_by_id', methods: ['GET'])]
    public function getAddressById(Request $request, int $id, AddressRepository $addressRepository): Response
    {
        if (!$this->_isRequestValid($request)) {
            return $this->_sendHttp401();
        }

        $address = $addressRepository->findOneBy(["id" => $id]);

        if (!$address) {
            return $this->_sendHttp404();
        }
                
        if (!$this->_canAccessData($address)) {
            return $this->_sendHttp403();
        }

        $address = [
            'id' => $address->getId(),
            'user_id' => $address->getUser()->getId(),
            "street" => $address->getStreet(),
            "postalCode" => $address->getPostalCode(),
            "city" => $address->getCity(),
            "country" => $address->getCountry(),
            'creationDate' => $address->getCreationDate(),
            'updateDate' => $address->getUpdatedDate()
        ];

        return $this->json($address, 200);
    }


    #[Route(name: 'create_address', methods: ['POST'])]
    public function createAddress(Request $request, EntityManagerInterface $entityManager): Response
    {
        if (!$this->_isRequestValid($request)) {
            return $this->_sendHttp401();
        }

        // Validate data
        $requestData = json_decode($request->getContent(), true);
        $validationErrors = $this->_validateAddressData($requestData);
        if ($validationErrors) {
            $res = ["error" => $validationErrors];
            return $this->json($res, 400);
        }

        /** @var User $user */
        $user = $this->getUser();
        $address = $this->_createAddressProperties($user, $requestData);
        $entityManager->persist($address);
        $entityManager->flush();

        $address = [
            'id' => $address->getId(),
            'user_id' => $address->getUser()->getId(),
            'street' => $address->getStreet(),
            'postalCode' => $address->getPostalCode(),
            'city' => $address->getCity(),
            'country' => $address->getCountry(),
            'creationDate' => $address->getCreationDate(),
            'updateDate' => $address->getUpdatedDate()
        ];

        return $this->json($address, 201);
    }


    #[Route('/{id}', name: 'update_address', methods: ['PUT'])]
    public function updateAddressById(int $id, Request $request, EntityManagerInterface $entityManager, AddressRepository $addressRepository): Response
    {
        if (!$this->_isRequestValid($request)) {
            return $this->_sendHttp401();
        }

        $requestData = json_decode($request->getContent(), true);
        $address = $addressRepository->findOneBy(["id" => $id]);

        if (!$address) {
            return $this->_sendHttp404();
        }

        if (!$this->_canAccessData($address)) {
            return $this->_sendHttp403();
        }

        $address = $this->_updateAddressProperties($address, $requestData);
        $entityManager->flush();

        $address = [
            'id' => $address->getId(),
            'user_id' => $address->getUser()->getId(),
            'street' => $address->getStreet(),
            'postalCode' => $address->getPostalCode(),
            'city' => $address->getCity(),
            'country' => $address->getCountry(),
            'creationDate' => $address->getCreationDate(),
            'updateDate' => $address->getUpdatedDate()
        ];

        return $this->json($address, 200);
    }


    #[Route('/{id}', name: 'app_address_delete', methods: ['DELETE'])]
    public function delete(int $id, Request $request, EntityManagerInterface $entityManager, AddressRepository $addressRepository): Response
    {
        if (!$this->_isRequestValid($request)) {
            return $this->_sendHttp401();
        }

        $address = $addressRepository->findOneBy(["id" => $id]);
        if (empty($address)) {
            return $this->_sendHttp404();
        }

        if (!$this->_canAccessData($address)) {
            return $this->_sendHttp403();
        }

        try {
            $entityManager->remove($address);
            $entityManager->flush();
            $hasBeenDeleted = true;
    
        } catch (\Exception $e) {
            $hasBeenDeleted = false;
        }

        $res = ["success" => $hasBeenDeleted];
        return $this->json($res, 200);
    }


    private function _canAccessData(Address $address): bool
    {
        /** @var User $user */
        $user = $this->getUser();
        $userId = $user->getId();
        $addressUserId = $address->getUser()->getId();
        
        return $addressUserId === $userId || in_array(UserRole::ROLE_ADMIN, $user->getRoles(), true);
    }


    private function _updateAddressProperties(Address $address, array $requestData): object
    {
        if (isset($requestData['street']) && $requestData['street'] !== $address->getStreet()) {
            $address->setStreet($requestData['street']);
        }
        if (isset($requestData['postalCode']) && $requestData['postalCode'] !== $address->getPostalCode()) {
            $address->setPostalCode($requestData['postalCode']);
        }
        if (isset($requestData['city']) && $requestData['city'] !== $address->getCity()) {
            $address->setCity($requestData['city']);
        }
        if (isset($requestData['country']) && $requestData['country'] !== $address->getCountry()) {
            $address->setCountry($requestData['country']);
        }

        return $address;
    }


    private function _validateAddressData(array $requestData): array
    {
        $errors = [];

        if (empty($requestData['street'])) {
            $errors[] = 'The street field is required.';
        }

        if (empty($requestData['postalCode'])) {
            $errors[] = 'The postal code field is required.';
        }

        if (empty($requestData['city'])) {
            $errors[] = 'The city field is required.';
        }

        if (empty($requestData['country'])) {
            $errors[] = 'The country field is required.';
        }
        return $errors;
    }

    private function _createAddressProperties(User $user, array $requestData): Address
    {
        $address = new Address();
        $address->setUser($user);
        $address->setStreet($requestData['street']);
        $address->setPostalCode($requestData['postalCode']);
        $address->setCity($requestData['city']);
        $address->setCountry($requestData['country']);

        return $address;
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
        $res = ['error' => 'The address doesn\'t exist'];
        return $this->json($res, 404);
    }
}
