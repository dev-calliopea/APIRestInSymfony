import { useEffect, useState } from 'react';
import axios from 'axios';
import { useParams } from 'react-router-dom';
import { api_url } from '../../Utils/url';
import Cookies from 'js-cookie';
import NavBar from '../NavBar';
import { WishlistInterface } from '../../Interface/WishlistInterface';
import { WishInterface } from '../../Interface/WishInterface';
import Wish from '../Wish/Wish'; // Importez votre composant Wish ici
import { Center, HStack, Heading, IconButton, SimpleGrid, Text, VStack } from "@chakra-ui/react";
import { FaLock, FaLockOpen } from "react-icons/fa";
import AccountButton from "../AccountButton";
import AddWish from '../Wish/AddWish';
import AddUserToWishlistModal from '../Users/AddUserToWishlistModal';

function WishlistDetail() {
    const { wishlistId } = useParams<{ wishlistId: string }>();
    const [wishlist, setWishlist] = useState<WishlistInterface>();
    const [wishes, setWishes] = useState<WishInterface[]>([]);
    const [isPublic, setIsPublic] = useState(false); 
    const [isAddWishOpen, setIsAddWishOpen] = useState(false);
    const url = `${api_url}`;
    const token = Cookies.get('token');
    const userId = Cookies.get('userId')
    const isAdmin = Cookies.get('admin') === 'ROLE_ADMIN';

    useEffect(() => {
        const fetchWishlist = async () => {
            try {
                const response = await axios.get(`${url}wishlist/${wishlistId}`, {
                    headers: {
                        Authorization: `Bearer ${token}`,
                    },
                });
                setWishlist(response.data);
                setIsPublic(response.data?.status === 'public');
            } catch (error) {
                console.error('Erreur lors de la récupération de la wishlist:', error);
            }
        };

        const fetchWishes = async () => {
            try {
                const response = await axios.get(`${url}wish/byWishlist/${wishlistId}`, {
                    headers: {
                        Authorization: `Bearer ${token}`,
                    },
                });
                setWishes(response.data);
            } catch (error) {
                console.error('Erreur lors de la récupération des wishes:', error);
            }
        };

        fetchWishlist();
        fetchWishes();
    }, [wishlistId, token, url]);

    const toggleWishlistStatus = async () => {
        try {
            const response = await axios.put(`${url}wishlist/${wishlist?.id}`, {
                name: wishlist?.name,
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

    const isButtonDisabled = (): boolean => {
        if (isAdmin) {
            return false;
        }
        return userId !== null && userId?.toString() !== Cookies.get('userId');
    };

    return (
        <>
            <NavBar />
            <Center w="100%">
                <VStack>
                    <Heading mb={2} as="h3" size="md" textAlign="center">
                        {wishlist?.name}
                    </Heading>
                    <HStack justifyContent="center" w="100%">
                        <AccountButton />
                    </HStack>
                        <AddUserToWishlistModal
                            wishlistId={Number(wishlistId)}
                            onUserAdded={() => {
                                console.log('Utilisateur ajouté à la wishlist');
                            }}
                        />
                    <HStack mb={4}>
                        <IconButton
                            borderRadius={'full'}
                            variant='outline'
                            aria-label="Modifier le statut de la wishlist"
                            icon={isPublic ? <FaLockOpen /> : <FaLock />}
                            boxSize={6}
                            colorScheme={isPublic ? 'teal' : 'red'}
                            onClick={toggleWishlistStatus}
                            isDisabled={isButtonDisabled()}
                        />
                        <Text>Wishlist {isPublic ? "Publique" : 'Privée'}</Text>
                    </HStack>
                </VStack>
            </Center>
            <Center w="100%">
                {wishes.length > 0 ? (
                    <SimpleGrid columns={{ base: 1, sm: 2, md: 4 }} spacing={30} p={5} mx="auto">
                        {wishes.map((wish) => (
                            <Wish key={wish.id} wish={wish} />
                        ))}
                    </SimpleGrid>
                ) : (
                    <Text m={10} as='b' color={'gray'}>Vous n'avez pas encore de voeux ! </Text>
                )}
            </Center>
            <Center w="100%">
                <AddWish 
                    wishlistId={Number(wishlistId)} 
                    isOpen={isAddWishOpen} 
                    onClose={() => setIsAddWishOpen(false)} 
                    onOpen={() => setIsAddWishOpen(true)} 
                />
            </Center>
        </>
    );
}

export default WishlistDetail;
