import { useState } from 'react';
import axios from 'axios';
import { Button, IconButton, useDisclosure, Modal, ModalOverlay, ModalContent, ModalHeader, ModalFooter, ModalBody, ModalCloseButton, Input, Switch } from '@chakra-ui/react';
import { FaPlus } from 'react-icons/fa';
import Cookies from 'js-cookie';
import { api_url } from '../../Utils/url';

const BoutonAddWishlist = () => {
    const { isOpen, onOpen, onClose } = useDisclosure();
    const [newName, setNewName] = useState('');
    const [isPrivate, setIsPrivate] = useState(true);

    const handleCreateWishlist = async () => {
        try {
            const token = Cookies.get('token');
            const url = `${api_url}wishlist/`;
            await axios.post(url, {
                name: newName,
                status: isPrivate ? 'private' : 'public',
            }, {
                headers: {
                    Authorization: `Bearer ${token}`,
                },
            });
            onClose();
            window.location.reload(); // Todo : Ajouter navigation vers écran de la wishlist
        } catch (error) {
            console.error('Erreur lors de la création de la wishlist:', error);
        }
    };

    return (
        <>
            <IconButton
                variant="outline"
                colorScheme="teal"
                aria-label="Ajouter une wishlist"
                icon={<FaPlus />}
                onClick={onOpen}
                borderRadius="full"
            />
            <Modal isOpen={isOpen} onClose={onClose}>
                <ModalOverlay />
                <ModalContent>
                    <ModalHeader>Ajouter une wishlist</ModalHeader>
                    <ModalCloseButton />
                    <ModalBody>
                        <Input
                            value={newName}
                            onChange={(e) => setNewName(e.target.value)}
                            placeholder="Titre de la wishlist"
                            mb={3}
                        />
                        <Switch
                            mt={4}
                            isChecked={isPrivate}
                            onChange={() => setIsPrivate(!isPrivate)}
                            colorScheme="teal"
                            size="md"
                        >
                            Garder la wishlist secrète
                        </Switch>
                    </ModalBody>
                    <ModalFooter>
                        <Button variant={'outline'} colorScheme="blue" mr={3} onClick={handleCreateWishlist}>
                            Créer
                        </Button>
                        <Button variant={'outline'} onClick={onClose}>Annuler</Button>
                    </ModalFooter>
                </ModalContent>
            </Modal>
        </>
    );
};

export default BoutonAddWishlist;
