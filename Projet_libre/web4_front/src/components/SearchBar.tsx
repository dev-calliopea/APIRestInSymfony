import React, { useState } from 'react';
import { Input, Box, InputRightElement, IconButton, HStack, InputGroup } from '@chakra-ui/react';
import axios from 'axios';
import { api_url } from '../Utils/url';
import { SearchIcon } from '@chakra-ui/icons';
import Cookies from "js-cookie";
import { WishlistInterface } from '../Interface/WishlistInterface';

interface SearchBarProps {
    setWishlist: (wishlist: WishlistInterface) => void;
}

const SearchBar: React.FC<SearchBarProps> = ({ setWishlist }) => {
    const [searchTerm, setSearchTerm] = useState('');
    const token = Cookies.get('token');

    const handleSearch = async () => {
        try {
            const url = `${api_url}wishlist/name/${searchTerm}`;
            const response = await axios.get(url, {
                headers: {
                    Authorization: `Bearer ${token}`,
                },
            });
            setWishlist(response.data);
        } catch (error) {
            console.error('Erreur lors de la recherche de la wishlist:', error);
        }
    };

    return (
        <Box w='50%'>
            <HStack>
                <InputGroup>
                    <Input 
                        value={searchTerm} 
                        onChange={(e) => setSearchTerm(e.target.value)} 
                        placeholder="Rechercher une wishlist par nom" 
                        borderRadius="full"
                    />
                    <InputRightElement>
                        <IconButton
                            aria-label="Search"
                            icon={<SearchIcon />}
                            onClick={handleSearch}
                            colorScheme="teal"
                            borderRadius="full"
                            variant={'outline'}
                        />
                    </InputRightElement>
                </InputGroup>
            </HStack>
        </Box>
    );
};

export default SearchBar;
