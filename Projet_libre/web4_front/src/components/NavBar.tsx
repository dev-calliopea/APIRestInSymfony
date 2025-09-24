import { useState } from 'react';
import { Box, Flex, Spacer, Heading, HStack, Button, Menu, MenuButton, MenuList, MenuItem } from '@chakra-ui/react';
import { Link as ReactRouterLink } from 'react-router-dom';
import { Link as ChakraLink } from '@chakra-ui/react';
import Cookies from 'js-cookie';
import { MdAdminPanelSettings } from "react-icons/md";
import AccountButton from './AccountButton'; 
import SearchBar from './SearchBar';
import Wishlist from './Wishlist/Wishlist'; // Importez le composant Wishlist
import { WishlistInterface } from '../Interface/WishlistInterface';

function NavBar() {
    const [isAdmin] = useState(Cookies.get('admin') === 'ROLE_ADMIN');
    const [wishlist, setWishlist] = useState<WishlistInterface | null>();

    return (
        <Box>
            <Box 
                p='4' 
                bg='white' 
                border='1px' 
                borderColor='gray.200'
                marginBottom={4}
                borderRadius='15'
            >
                <Flex alignItems="center">
                    <Heading size="md" color="teal">MyWishList</Heading>
                    <HStack spacing="4" marginStart={10}>
                        <ChakraLink as={ReactRouterLink} to='/home'>Accueil</ChakraLink>
                        <ChakraLink as={ReactRouterLink} to={`/meswishlist/`}>Mes Wishlist</ChakraLink>
                    </HStack>
                    <Spacer /> 
                    <SearchBar setWishlist={setWishlist} /> 
                    <Spacer /> 
                    <HStack spacing="4">
                        {isAdmin && (
                            <Menu>
                                <MenuButton 
                                    as={Button}
                                    leftIcon={<MdAdminPanelSettings />}
                                    color="gray.600"
                                    colorScheme="gray"
                                    size="sm"
                                    boxShadow="sm"
                                >
                                    Admin
                                </MenuButton>
                                <MenuList>
                                    <MenuItem as={ReactRouterLink} to='/userlist'>
                                        Liste d'utilisateurs
                                    </MenuItem>
                                </MenuList>
                            </Menu>
                        )}
                        <AccountButton />
                    </HStack>
                </Flex>
            </Box>
            <Box mt={4} p={4}>
                {wishlist && <Wishlist wishlist={wishlist} />}
            </Box>
        </Box>
    );
}

export default NavBar;
