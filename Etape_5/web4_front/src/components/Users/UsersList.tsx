import { useState, useEffect } from 'react';
import axios from 'axios';
import { OrderedList, ListItem, Text, Box } from '@chakra-ui/react';
import { User } from '../../Interface/UserInterface';
import { api_url } from "../../Utils/url";
import Cookies from '../../../node_modules/@types/js-cookie';
import NavBar from '../NavBar';
import { Link as ReactRouterLink } from 'react-router-dom'
import { Link as ChakraLink } from '@chakra-ui/react'


function UsersList() {
  const TOKEN_COOKIE_NAME = 'token';
  const AUTHORIZATION_HEADER_KEY = 'Authorization';

  const getToken = () => Cookies.get(TOKEN_COOKIE_NAME);

  const [users, setUsers] = useState<User[]>([]);
  
  useEffect(() => {
    const fetchUsers = async () => {
      try {
        const url = `${api_url}user`;
        const token = getToken();

        const getUserResponse = await axios.get<User[]>(url, {
          headers: {
            [AUTHORIZATION_HEADER_KEY]: `Bearer ${token}`,
          },
        });
        setUsers(getUserResponse.data);

      } catch (error) {
        console.error('Erreur lors de la récupération des utilisateurs:', error);
      }
    };
    
    fetchUsers();
  }, []);
  
  return (
    <>
    <NavBar />
    <Box>
    <Text fontSize="xl" fontWeight="bold" mb={10} mt={50} ml={10} >Liste des utilisateurs</Text>
    <OrderedList color='gray.50'>
    {users.map((user) => (
      <ListItem key={user.id} m={10} ml={50}>
      <ChakraLink color="teal" as={ReactRouterLink} to={`/userdetail/${user.id}`}>{user.username}</ChakraLink>
      </ListItem>
    ))}
    </OrderedList>
    </Box>
    </>
  );
}

export default UsersList;
