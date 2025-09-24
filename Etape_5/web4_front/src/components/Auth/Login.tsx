/* eslint-disable react-hooks/rules-of-hooks */
import {
  FormControl,
  Input,
  VStack,
  Center,
  InputGroup,
  Button,
  InputRightElement,
  InputLeftElement,
  Box,
  Alert,
  AlertIcon,
  Text,
} from '@chakra-ui/react'
import { Link as ReactRouterLink } from 'react-router-dom'
import { Link as ChakraLink } from '@chakra-ui/react'
import Cookies from '../../../node_modules/@types/js-cookie';
import { Form, Formik } from 'formik';
import axios from "axios";
import {api_url} from "../../Utils/url"
import { useState } from 'react';
import { useNavigate } from "react-router-dom";
import { BiLogIn } from "react-icons/bi";
import { EmailIcon, LockIcon } from "@chakra-ui/icons";
import { LiaEyeSolid,LiaEyeSlashSolid } from "react-icons/lia";


function login () {
  const [show, setShow] = useState(false)
  const handleClick = () => setShow(!show)
  const [showAlert, setShowAlert] = useState(false);
  const navigate = useNavigate();
  
  const handleSubmit = (values: { username: string; mdp: string; } ) => {
    onLoginSubmit(values);
  };
  
  const onLoginSubmit = async (values: { username: string; mdp: string }) => {
    const requestData = {
      username: values.username,
      password: values.mdp
    };
    
    try {
      const url = `${api_url}authenticate`;
      const response = await axios.post(url, requestData, {
        headers: {
          "Content-Type": "application/json",
        },
      });
      
      if (response.status === 200 ) {
        const token = response.data.token; 
      
        // Get infos from logged user
        try { 
          const url = `${api_url}me`;
          const res = await axios.get(url, {
            headers: {
              "Content-Type": "application/json",
              Authorization: `Bearer ${token}`,
            },
          });
          
          const userId = res.data.id;
          const userRole = res.data.role; 
          Cookies.set('userId', userId);
          Cookies.set('role',userRole);

        } catch (error) {
          console.log("erreur", error);
        }
        
        Cookies.set('token', token);

        // Redirect to homepage
        navigate("/home");
      } else {
        console.log("Identifiants incorrects");
        setShowAlert(true);
      }
    } catch (error) {
      console.log("erreur", error);
      setShowAlert(true);
    }
  };
  
  return(
    <>
    {/* ALERTE IDENTIFIANTS INCORRECTS */}
    {showAlert && (
      <Box top="235" width={"100%"}>
      <Alert status="error">
      <AlertIcon /> Identifiants de connexion incorrects !{" "}</Alert>
      </Box>
    )}
    
    <VStack height="100vh">
    <Text fontSize='5xl' color='teal' py={10}>Connexion</Text>
    <Center>
    <Formik
    initialValues={{ username: "", mdp: "" }}
    onSubmit={(values) => handleSubmit(values)}
    >
    {({ values,handleChange }) => (
      <Form>
      <VStack height="100%" spacing={10} py={8}>
      <FormControl>
      <InputGroup>
      <InputLeftElement
      pointerEvents="none"
      children={<EmailIcon color="grey.500" />}
      />
      <Input
      size="lg"
      variant="filled"
      placeholder="Username"
      name="username"
      id="username"
      onChange={handleChange}
      value={values.username}
      type="text"
      boxShadow="sm"
      width="100%"
      />
      </InputGroup>
      </FormControl>
      
      <FormControl>
      <InputGroup>
      <InputLeftElement
      pointerEvents="none"
      children={<LockIcon color="grey.500" />}
      />
      <Input
      size="lg"
      variant="filled"
      placeholder="Mot de passe"
      name="mdp"
      id="mdp"
      onChange={handleChange}
      value={values.mdp}
      type={show ? 'text' : 'password'}
      boxShadow="sm"
      width="100%"
      />
      <InputRightElement width='4.5rem'>
      <Button h='1.75rem' size='sm' onClick={handleClick}>
      {show ? <LiaEyeSlashSolid/> : <LiaEyeSolid/>}
      </Button>
      </InputRightElement>
      </InputGroup>
      </FormControl>
      
      <Button
      leftIcon={<BiLogIn />}
      color="green.600"
      colorScheme="gray"
      size="lg"
      type="submit"
      boxShadow="sm"
      >
      Se Connecter
      </Button>
      </VStack>
      </Form>
    )}
    </Formik>
    </Center>
    <Text>
    Vous n'êtes pas encore enregistré ? {" "}
    <ChakraLink color='teal.500' as={ReactRouterLink} to='/register'>
    Cliquez ici!
    </ChakraLink>
    </Text>
    </VStack>
    </>
  );
}

export default login;
