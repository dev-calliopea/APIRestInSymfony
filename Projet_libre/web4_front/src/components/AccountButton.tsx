// AccountButton.tsx
import { Menu, MenuButton, MenuList, MenuItem, IconButton, Button } from '@chakra-ui/react';
import { Link as ReactRouterLink, useNavigate } from 'react-router-dom';
import { MdAccountCircle } from "react-icons/md";
import Cookies from 'js-cookie';

const AccountButton = () => {
  const navigate = useNavigate();

  const handleLogout = () => {
    console.log("Deconnected user");
    Cookies.remove('token');
    Cookies.remove('userId');
    Cookies.remove('admin');
    navigate("/login");
  };

  return (
    <Menu>
      <MenuButton 
        as={IconButton}
        icon={<MdAccountCircle />}
        variant="outline"
        colorScheme="teal"
        borderRadius="full"
      />
      <MenuList>
        <MenuItem as={ReactRouterLink} to={`/userdetail/${Cookies.get('userId')}`}>
          Mon Compte
        </MenuItem>
        <MenuItem onClick={handleLogout}>
          <Button colorScheme='red' size='sm' variant="outline" width="100%">
            Déconnexion
          </Button>
        </MenuItem>
      </MenuList>
    </Menu>
  );
};

export default AccountButton;
