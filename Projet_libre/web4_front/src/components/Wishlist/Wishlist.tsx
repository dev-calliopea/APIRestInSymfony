import React, { useEffect, useState } from 'react';
import axios from 'axios';
import { WishlistInterface } from '../../Interface/WishlistInterface';
import { Heading, Card, CardBody, IconButton, useDisclosure, Modal, ModalOverlay, ModalContent, ModalHeader, ModalFooter, ModalBody, ModalCloseButton, Button, Input } from '@chakra-ui/react';
import { FaLock, FaLockOpen, FaPen } from 'react-icons/fa';
import Cookies from 'js-cookie';
import { api_url } from '../../Utils/url';
import { Link as ReactRouterLink } from 'react-router-dom';
import { Link as ChakraLink } from '@chakra-ui/react';

interface WishlistProps {
    wishlist: WishlistInterface;
}

const Wishlist: React.FC<WishlistProps> = ({ wishlist }) => {
    const [isPublic, setIsPublic] = useState(wishlist.status === 'public');
    const { isOpen, onOpen, onClose } = useDisclosure();
    const [newName, setNewName] = useState(wishlist.name);
    const [userId, setUserId] = useState<number | null>(null);
    const isAdmin = Cookies.get('admin') === 'ROLE_ADMIN';
    

    useEffect(() => {
        const fetchUserId = async () => {
            try {
                const response = await axios.get(`${api_url}user_wishlist/get_user_id/${wishlist.id}`);
                setUserId(response.data.user_id);
            } catch (error) {
                console.error('Erreur lors de la récupération de l\'ID de l\'utilisateur:', error);
            }
        };

        fetchUserId();
    }, [wishlist.id]);

    const toggleWishlistStatus = async () => {
        try {
            const token = Cookies.get('token');
            const url = `${api_url}wishlist/${wishlist.id}`;
            const response = await axios.put(url, {
                name: wishlist.name,
                status: isPublic ? 'private' : 'public',
            }, {
                headers: {
                    Authorization: `Bearer ${token}`,
                },
            });
            setIsPublic(response.data.status === 'public');
        } catch (error) {
            console.error('Erreur lors de la mise à jour de la wishlist:', error);
        }
    };

    const handleUpdateWishlist = async () => {
        try {
            const token = Cookies.get('token');
            const url = `${api_url}wishlist/${wishlist.id}`;
            await axios.put(url, {
                name: newName,
                status : wishlist.status 
            }, {
                headers: {
                    Authorization: `Bearer ${token}`,
                },
            });
            onClose();
            window.location.reload()
        } catch (error) {
            console.error('Erreur lors de la mise à jour de la wishlist:', error);
        }
    };

    const handleDeleteWishlist = async () => {
        try {
            const token = Cookies.get('token');
            const url = `${api_url}wishlist/${wishlist.id}`;
            await axios.delete(url, {
                headers: {
                    Authorization: `Bearer ${token}`,
                },
            });
            onClose();
            window.location.reload()
                } catch (error) {
            console.error('Erreur lors de la suppression de la wishlist:', error);
        }
    };

    const isButtonDisabled = (): boolean => {
        if (isAdmin) {
            return false;
        }
        return userId !== null && userId.toString() !== Cookies.get('userId');
    };

    return (
        <Card
            borderRadius="lg"
            width="200px"
            height="200px"
            position="relative"
            boxShadow="lg"
            m="10px"
            display="flex"
            flexDirection="column"
            justifyContent="flex-end"
            alignItems="center"
        >
            <IconButton
                variant='outline'
                aria-label="Modifier le statut de la wishlist"
                icon={isPublic ? <FaLockOpen /> : <FaLock />}
                position="absolute"
                top="10px"
                left="10px"
                boxSize={6}
                colorScheme={isPublic ? 'teal' : 'red'}
                onClick={toggleWishlistStatus}
                isDisabled={isButtonDisabled()}

            />
            <CardBody display="flex" justifyContent="center" alignItems="center">
                <ChakraLink as={ReactRouterLink} to={`/wishlistDetail/${wishlist.id}`}>
                    <Heading as="h3" size="md" textAlign="center">
                        {wishlist.name}
                    </Heading>
                </ChakraLink>
            </CardBody>
            <IconButton
                aria-label="Modifier la wishlist"
                icon={<FaPen />}
                position="absolute"
                bottom="10px"
                right="10px"
                boxSize={6}
                onClick={onOpen}
                isDisabled={isButtonDisabled()}

            />
            <Modal isOpen={isOpen} onClose={onClose}>
                <ModalOverlay />
                <ModalContent>
                    <ModalHeader>Modifier la wishlist</ModalHeader>
                    <ModalCloseButton />
                    <ModalBody>
                        <Input
                            value={newName}
                            onChange={(e) => setNewName(e.target.value)}
                            placeholder="Nouveau nom de la wishlist"
                        />
                    </ModalBody>
                    <ModalFooter>
                        <Button colorScheme="blue" mr={3} onClick={handleUpdateWishlist}>
                            Modifier
                        </Button>
                        <Button colorScheme="red" onClick={handleDeleteWishlist}>
                            Supprimer la wishlist
                        </Button>
                    </ModalFooter>
                </ModalContent>
            </Modal>
        </Card>
    );
};

export default Wishlist;
