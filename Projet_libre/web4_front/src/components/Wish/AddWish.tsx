import React, { useState } from 'react';
import axios from 'axios';
import { Button, Modal, ModalOverlay, ModalContent, ModalHeader, ModalCloseButton, ModalBody, ModalFooter, Input, Textarea, Box, Center, IconButton } from '@chakra-ui/react';
import { FaPlus } from 'react-icons/fa';
import Cookies from 'js-cookie';
import { api_url } from '../../Utils/url';

interface AddWishProps {
    wishlistId: number;
    isOpen: boolean;
    onClose: () => void;
    onOpen: () => void; 
}

const AddWish: React.FC<AddWishProps> = ({ wishlistId, isOpen, onClose, onOpen }) => {
    const [title, setTitle] = useState('');
    const [description, setDescription] = useState('');
    const [link, setLink] = useState('');
    const [priority, setPriority] = useState<number>(0);
    const [note, setNote] = useState('');
    // const [image, setImage] = useState<File | null>(null);
    const token = Cookies.get('token');
    const url = `${api_url}wish`;

    const handleSubmit = async () => {
        const wishData = {
            wishlist_id: wishlistId,
            title,
            description,
            link,
            priority,
            note,
        };

        try {
            const response = await axios.post(url, wishData, {
                headers: {
                    'Content-Type': 'application/json',
                    Authorization: `Bearer ${token}`, 
                },
            });
            console.log('Wish created:', response.data);
            onClose();
            window.location.reload();
        } catch (error) {
            console.error('Error creating wish:', error);
        }
    };

    return (
        <>
            <Center w="100%">
                <Box position="fixed" bottom={4}>
                    <IconButton
                     aria-label="Ajouter un wish"
                     onClick={onOpen}
                     size="lg"
                     borderRadius="full"
                     boxShadow="md"
                     zIndex="sticky"
                     cursor="pointer"
                     variant={"outline"}
                     colorScheme="teal"
                     icon={<FaPlus />}
                     />    
                </Box>
            </Center>
            <Modal isOpen={isOpen} onClose={onClose}>
                <ModalOverlay />
                <ModalContent>
                    <ModalHeader>Ajouter un souhait</ModalHeader>
                    <ModalCloseButton />
                    <ModalBody>
                        <Input
                            value={title}
                            onChange={(e) => setTitle(e.target.value)}
                            placeholder="Titre"
                            mb={4}
                        />
                        <Textarea
                            value={description}
                            onChange={(e) => setDescription(e.target.value)}
                            placeholder="Description"
                            mb={4}
                        />
                        <Input
                            value={link}
                            onChange={(e) => setLink(e.target.value)}
                            placeholder="Lien"
                            mb={4}
                        />
                        <Input
                            type="number"
                            value={priority}
                            onChange={(e) => setPriority(parseInt(e.target.value))}
                            placeholder="Priorité"
                            mb={4}
                        />
                        <Input
                            value={note}
                            onChange={(e) => setNote(e.target.value)}
                            placeholder="Note"
                            mb={4}
                        />
                        {/* <Input
                            type="file"
                            accept="image/*"
                            // onChange={(e) => setImage(e.target.files ? e.target.files[0] : null)}
                            mb={4}
                        /> */}
                    </ModalBody>
                    <ModalFooter>
                        <Button colorScheme="blue" mr={3} onClick={handleSubmit}>
                            Ajouter
                        </Button>
                        <Button onClick={onClose}>Annuler</Button>
                    </ModalFooter>
                </ModalContent>
            </Modal>
        </>
    );
};

export default AddWish;
