/* eslint-disable react-hooks/rules-of-hooks */
import { Button, Center, FormControl, Input, InputGroup, InputLeftElement, InputRightElement, Text, VStack } from "@chakra-ui/react";
import { useState } from "react";
import { useNavigate } from "react-router-dom";
import { Link as ReactRouterLink } from 'react-router-dom'
import { Link as ChakraLink } from '@chakra-ui/react'
import Cookies from '../../../node_modules/@types/js-cookie';
import { SiReacthookform } from "react-icons/si";
import { EmailIcon, LockIcon } from "@chakra-ui/icons";
import { LiaEyeSlashSolid, LiaEyeSolid } from "react-icons/lia";
import { api_url } from "../../Utils/url";
import axios from "axios";
import { Form, Formik } from "formik";

function register (){
    const [show, setShow] = useState(false)
    const handleClick = () => setShow(!show)
    const navigate = useNavigate();

    const handleSubmit = (values: { username: string; mdp: string; } ) => {
      onRegisterSubmit(values);
      
    };

    const onRegisterSubmit = async (values: { username: string; mdp: string }) => {
      const requestData = {
        username: values.username,
        password: values.mdp
      };
    
      const url = `${api_url}register`;
    
      try {
        const response = await axios.post(url, requestData, {
          headers: {
            "Content-Type": "application/json",
          },
        });
    
        if (response.status === 201) {
          console.log("register Ok " + " " + response.data.token +" "+ response.data.id);
          const token = response.data.token; 
          const userId = response.data.id; 
          const userRole = response.data.role;
    
          Cookies.set('token', token);
          Cookies.set('userId', userId);
          Cookies.set('role',userRole)
          navigate("/home");
        } else {
          console.log("Register impossible");
        }
      } catch (error) {
        console.log("erreur", error);
      }
    };

return(
    <>
        <VStack height="100vh">
        <Text fontSize='5xl' color='teal' py={8}>Inscription</Text>
          <Center>
          <Formik
              initialValues={{ username: "", mdp: "" }}
              onSubmit={(values) => handleSubmit(values)}
            >
              {({ values,handleChange }) => (
                <Form>
                  <VStack height="100%" spacing={10} py={4}>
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
                      leftIcon={<SiReacthookform />
                    }
                      color="green.600"
                      colorScheme="gray"
                      size="lg"
                      type="submit"
                      boxShadow="sm"
                    >
                      S'enregistrer
                    </Button>
                  </VStack>
                </Form>
              )}
            </Formik>
          </Center>
            <Text>
              Vous êtes déjà enregistré ? {" "}
            <ChakraLink color='teal.500' as={ReactRouterLink} to='/'>
              Cliquez ici!
            </ChakraLink>
            </Text>
        </VStack>
    </>

);
}

export default register;
