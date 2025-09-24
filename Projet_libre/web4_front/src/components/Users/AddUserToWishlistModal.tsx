/* eslint-disable react-hooks/exhaustive-deps */
import React, { useState, useEffect } from 'react';
import axios from 'axios';
import { Button, Modal, ModalOverlay, ModalContent, ModalHeader, ModalCloseButton, ModalBody, ModalFooter, List, ListItem, ListIcon, Text, Center, IconButton, Avatar, AvatarGroup, HStack } from '@chakra-ui/react';
import { FaPlus, FaUserPlus, FaUserMinus } from 'react-icons/fa';
import { api_url } from '../../Utils/url';
import Cookies from 'js-cookie';
import { User } from '../../Interface/UserInterface';
import { Link as ReactRouterLink } from 'react-router-dom';

interface UserWithStatus extends User {
    isLinked: boolean;
}

interface AddUserModalProps {
    wishlistId: number;
    onUserAdded: () => void; 
}

const AddUserToWishlistModal: React.FC<AddUserModalProps> = ({ wishlistId, onUserAdded }) => {
    const [users, setUsers] = useState<UserWithStatus[]>([]);
    const [isOpen, setIsOpen] = useState(false);
    const token = Cookies.get('token');
    const url = `${api_url}`;
    const userId = Cookies.get('userId');

    useEffect(() => {
        const fetchUsersWithStatus = async () => {
            try {
                const response = await axios.get(`${url}user_wishlist/get_all_users_with_wishlist_status/${wishlistId}`, {
                    headers: {
                        Authorization: `Bearer ${token}`,
                    },
                });
                const filteredUsers: UserWithStatus[] = response.data.filter((user: User) => user.id !== Number(userId));
                setUsers(filteredUsers);
            } catch (error) {
                console.error('Erreur lors de la récupération des utilisateurs:', error);
            }
        };

            fetchUsersWithStatus();
        
    }, [isOpen, token, wishlistId, userId]);

    const handleAddUser = async (userId: number) => {
        try {
            const response = await axios.post(`${url}user_wishlist/`, {
                user_id: userId,
                wishlist_id: wishlistId,
            }, {
                headers: {
                    Authorization: `Bearer ${token}`,
                },
            });
            console.log('Utilisateur ajouté à la wishlist:', response.data);
            onUserAdded(); 
            setIsOpen(false);
            window.location.reload();
        } catch (error) {
            console.error('Erreur lors de l\'ajout de l\'utilisateur à la wishlist:', error);
        }
    };

    const handleRemoveUser = async (userId: number) => {
        try {
            const response = await axios.delete(`${url}user_wishlist/remove`, {
                headers: {
                    Authorization: `Bearer ${token}`,
                },
                data: {
                    user_id: userId,
                    wishlist_id: wishlistId,
                },
            });
            console.log('Utilisateur retiré de la wishlist:', response.data);
            onUserAdded();
            setIsOpen(false);
            window.location.reload();
        } catch (error) {
            console.error('Erreur lors du retrait de l\'utilisateur de la wishlist:', error);
        }
    };

    const onOpen = () => setIsOpen(true);
    const onClose = () => setIsOpen(false);

    return (
        <>
            <Center w="100%">
                <HStack>
                    <Center mb={4}>
                        <AvatarGroup size="sm" max={4}>
                            {users.filter(user => user.isLinked).map((user) => (
                                <React.Fragment key={user.id}>
                                    <Avatar size={'sm'} name={user.username} as={ReactRouterLink} to={`/userdetail/${user.id}`} />
                                </React.Fragment>
                            ))}
                        </AvatarGroup>
                    </Center>
                    <IconButton
                        aria-label="Ajouter un utilisateur"
                        onClick={onOpen}
                        size="xs"
                        borderRadius="full"
                        boxShadow="md"
                        cursor="pointer"
                        variant="outline"
                        colorScheme="gray"
                        icon={<FaPlus />}
                    />
                </HStack>
            </Center>
            <Modal isOpen={isOpen} onClose={onClose}>
                <ModalOverlay />
                <ModalContent>
                    <ModalHeader>Ajouter un utilisateur à la Wishlist</ModalHeader>
                    <ModalCloseButton />
                    <ModalBody>
                        <List spacing={3}>
                            {users.map((user) => (
                                <ListItem key={user.id} display="flex" justifyContent="space-between" alignItems="center">
                                    <Text>{user.username}</Text>
                                    {user.isLinked ? (
                                        <Button colorScheme="red" size="sm" onClick={() => handleRemoveUser(user.id)}>
                                            <ListIcon as={FaUserMinus} />
                                        </Button>
                                    ) : (
                                        <Button isDisabled={user.isLinked} colorScheme="blue" size="sm" onClick={() => handleAddUser(user.id)}>
                                            <ListIcon as={FaUserPlus} />
                                        </Button>
                                    )}
                                </ListItem>
                            ))}
                        </List>
                    </ModalBody>
                    <ModalFooter>
                        <Button onClick={onClose}>Fermer</Button>
                    </ModalFooter>
                </ModalContent>
            </Modal>
        </>
    );
};

export default AddUserToWishlistModal;
