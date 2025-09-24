import { Box, Flex, Spacer, Heading, HStack, Button } from '@chakra-ui/react';
import { Link as ReactRouterLink, useNavigate } from 'react-router-dom'
import { Link as ChakraLink } from '@chakra-ui/react'
import Cookies from '../../node_modules/@types/js-cookie';
import { MdAdminPanelSettings } from "react-icons/md";
import { useState } from 'react';

function NavBar(){
  const [isAdmin] = useState(Cookies.get('role') == 'ROLE_ADMIN');
  
  const handleClick = () => logout();
  const navigate = useNavigate();
  const adminPanel = ()=>{
    navigate("/admin")
  }
  
  const logout = () => {
    console.log("Deconnected user");
    Cookies.remove('token');
    Cookies.remove('userId');
    Cookies.remove('role');
    
    navigate("/login");
  }
  
  return(
    <Box 
    p='4' 
    bg='white' 
    border='1px' 
    borderColor='gray.200'>
    
    <Flex alignItems="center">
    <Heading size="md">Logo</Heading>
    <Spacer/>
    <HStack spacing="4">
    <ChakraLink as={ReactRouterLink} to='/userlist'>Liste d'utilisateurs</ChakraLink>
    <ChakraLink href={`/userdetail/${Cookies.get('userId')}`}>Mon Compte</ChakraLink>
    <Spacer />

    {isAdmin ? (
      <Button
      leftIcon={<MdAdminPanelSettings />}
      color="gray.600"
      colorScheme="gray"
      size="sm"
      boxShadow="sm"
      onClick={adminPanel}
      >
      Admin
      </Button>
    ) : null}

    <Spacer/>
    <Button colorScheme='red' size='sm' variant="outline" onClick={handleClick}>Déconnexion</Button>
    </HStack>
    </Flex>
    </Box>
  )
}

export default NavBar;
