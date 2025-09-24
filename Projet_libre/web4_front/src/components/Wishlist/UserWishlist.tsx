import React, { useEffect, useState } from 'react';
import axios from 'axios';
import { WishlistInterface } from '../../Interface/WishlistInterface';
import Wishlist from './Wishlist';
import Cookies from 'js-cookie';
import { Spinner, Alert, AlertIcon, SimpleGrid, Center, Heading, Flex } from '@chakra-ui/react';
import { api_url } from '../../Utils/url';
import BoutonAddWishlist from './BoutonAddWishlist';
import NavBar from '../NavBar';



function UserWishlist() {
    const [wishlists, setWishlists] = useState<WishlistInterface[]>([]);
    const [loading, setLoading] = useState<boolean>(true);
    const [error, setError] = useState<string | null>(null);
    const userId = Cookies.get('userId');

    useEffect(() => {
        const fetchUserWishlists = async () => {
            const url = `${api_url}wishlist/user/${userId}`;
            const token = Cookies.get('token');
            try {
                const response = await axios.get<WishlistInterface[]>(url, {
                    headers: {
                        Authorization: `Bearer ${token}`,
                    },
                });
                setWishlists(response.data);
            } catch (error) {
                setError('There was an error fetching the user wishlists.');
            } finally {
                setLoading(false);
            }
        };

        fetchUserWishlists();
    }, [userId]);

    
    if (loading) {
        return <Spinner size="xl" />;
    }

    if (error) {
        return (
            <Alert status="error">
                <AlertIcon />
                {error}
            </Alert>
        );
    }

    return (
        <>
        <NavBar/>
        <Flex justifyContent="space-between" alignItems="center" p={4}>
            <Heading as='h4' size='md' color='gray' marginLeft={10}>
                Mes Wishlists
            </Heading>
            <BoutonAddWishlist />
        </Flex>
        <Center w="100%">
        <SimpleGrid columns={{ base: 1, sm: 2, md: 4 }} spacing={30} p={5} mx="auto">
            {wishlists.map((wishlist) => (
                <Wishlist key={wishlist.id} wishlist={wishlist} />
            ))}
        </SimpleGrid>
        </Center>  
        </>
    );
}

export default UserWishlist;
