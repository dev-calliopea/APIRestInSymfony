import React, { useState } from 'react';
import axios from 'axios';
import { Button, Modal, ModalOverlay, ModalContent, ModalHeader, ModalCloseButton, ModalBody, ModalFooter, Input, Textarea } from '@chakra-ui/react';
import { WishInterface } from '../../Interface/WishInterface';
import Cookies from 'js-cookie';
import { api_url } from '../../Utils/url';

interface EditWishModalProps {
    isOpen: boolean;
    onClose: () => void;
    wish: WishInterface;
}

const EditWishModal: React.FC<EditWishModalProps> = ({ isOpen, onClose, wish }) => {
    const [title, setTitle] = useState(wish.title);
    const [description, setDescription] = useState(wish.description);
    const [link, setLink] = useState(wish.link);
    const [priority, setPriority] = useState(wish.priority);
    const [note, setNote] = useState(wish.note);
    // const [image, setImage] = useState(wish.image);
    const token = Cookies.get('token');
    const url = `${api_url}wish/${wish.id}`;

    const handleUpdate = async () => {
        const updatedWish = {
            title,
            description,
            link,
            priority,
            note,
        };

        try {
            const response = await axios.put(url, updatedWish, {
                headers: {
                    'Content-Type': 'application/json',
                    Authorization: `Bearer ${token}`,
                },
            });
            console.log('Wish updated:', response.data);
            onClose();
            window.location.reload();
        } catch (error) {
            console.error('Error updating wish:', error);
        }
    };

    const handleDelete = async () => {
        
        try {
            const response = await axios.delete(url, {
                headers: {
                    'Content-Type': 'application/json',
                    Authorization: `Bearer ${token}`,
                },
            });
            console.log('Wish deleted', response.data);
            onClose();
            window.location.reload();
        } catch (error) {
            console.error('Error updating wish:', error);
        }
    };

    return (
        <Modal isOpen={isOpen} onClose={onClose}>
            <ModalOverlay />
            <ModalContent>
                <ModalHeader>Edit Wish</ModalHeader>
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
                        value={image}
                        onChange={(e) => setImage(e.target.value)}
                        placeholder="Nom de l'image"
                        mb={4}
                    /> */}
                </ModalBody>
                <ModalFooter>
                <Button colorScheme="red" mr={3} onClick={handleDelete}>
                        Supprimer
                    </Button>
                    <Button colorScheme="blue" mr={3} onClick={handleUpdate}>
                        Modifier
                    </Button>
                </ModalFooter>
            </ModalContent>
        </Modal>
    );
};

export default EditWishModal;
