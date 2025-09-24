import React, { useEffect, useState } from 'react';
import axios from 'axios';
import { useParams } from 'react-router-dom';
import Cookies from 'js-cookie';
import { useNavigate } from "react-router-dom";
import { User } from '../../Interface/UserInterface';
import { Address } from '../../Interface/AddressInterface';
import { api_url } from "../../Utils/url";
import NavBar from '../NavBar';
import { Box, Text, Input, Button, Modal, ModalOverlay, ModalContent, ModalHeader, ModalFooter, ModalBody, ModalCloseButton, FormLabel, FormControl, Flex, Card, CardBody, CardHeader, Heading, CardFooter, Divider, Grid ,Center} from '@chakra-ui/react';
import { AddIcon } from '@chakra-ui/icons';

function UserDetail() {
    const TOKEN_COOKIE_NAME = 'token';
    const AUTHORIZATION_HEADER_KEY = 'Authorization';

    const [user, setUser] = useState<User | null>(null);
    const { userId } = useParams<{ userId: string }>();

    const getToken = () => Cookies.get(TOKEN_COOKIE_NAME);

    const [newAddress, setNewAddress] = useState<Address | null>({ id: 0, street: '', postalCode: '', city: '', country: '' });
    const [showModal, setShowModal] = useState<boolean>(false);

    const navigate = useNavigate();

    useEffect(() => {
        const fetchUserData = async () => {
            try {
                const token = Cookies.get('token');
                const url = `${api_url}user/${userId}`;
                const response = await axios.get<User>(url, {
                    headers: {
                        Authorization: `Bearer ${token}`,
                    },
                });
                setUser(response.data);

            } catch (error) {
                console.error('Erreur lors de la récupération des informations de l\'utilisateur et ses adresses:', error);
            }
        };

        fetchUserData();
    }, [userId]);

    const logout = () => {
        console.log("Deconnected user");
        Cookies.remove('token');
        Cookies.remove('userId');
        Cookies.remove('admin');

        navigate("/login");
    }

    const handleUserChange = (e: React.ChangeEvent<HTMLInputElement>) => {
        const { name, value } = e.target;
        if (user) {
            setUser(prevUser => ({
                ...prevUser!,
                [name]: value,
            }));
        }
    };

    const handleAddressChange = (index: number, e: React.ChangeEvent<HTMLInputElement>) => {
        const { name, value } = e.target;
        if (user && user.addresses) {
            const updatedAddresses = [...user.addresses];
            updatedAddresses[index] = { ...updatedAddresses[index], [name]: value };
            setUser(prevUser => ({
                ...prevUser!,
                addresses: updatedAddresses,
            }));
        }
    };

    const handleSave = async () => {
        try {
            const userUrl = `${api_url}user/${userId}`;
            const token = getToken();

            // Update user infos
            const updateUserRes = await axios.put(userUrl, user, {
                headers: {
                    [AUTHORIZATION_HEADER_KEY]: `Bearer ${token}`,
                },
            });

            // Update token cookie 
            if (updateUserRes.data.token) {
                Cookies.set(TOKEN_COOKIE_NAME, updateUserRes.data.token);
            }

            // Update user's address infos
            if (user?.addresses) {
                for (const address of user.addresses) {
                    const addressUrl = `${api_url}address/${address.id}`;
                    await axios.put(addressUrl, address, {
                        headers: {
                            [AUTHORIZATION_HEADER_KEY]: `Bearer ${token}`,
                        },
                    });
                }
            }

            // Fetch new user infos
            const getUserRes = await axios.get<User>(userUrl, {
                headers: {
                    [AUTHORIZATION_HEADER_KEY]: `Bearer ${token}`,
                },
            });

            // Update user infos
            setUser(getUserRes.data);

            console.log('Informations sauvegardées avec succès');

        } catch (error) {
            console.error('Erreur lors de la sauvegarde des informations de l\'utilisateur:', error);
        }
    };

    const handleNewAddressChange = (e: React.ChangeEvent<HTMLInputElement>) => {
        const { name, value } = e.target;
        setNewAddress(prevAddress => {
            if (prevAddress !== null) {
                return {
                    ...prevAddress,
                    [name]: value,
                };
            } else {
                return null;
            }
        });
    };

    const handleAddAddress = async () => {
        try {
            const token = getToken();
            const addressUrl = `${api_url}address`;

            await axios.post(addressUrl, newAddress, {
                headers: {
                    [AUTHORIZATION_HEADER_KEY]: `Bearer ${token}`,
                },
            });

            setShowModal(false);

            // Refetch user data to update addresses
            const userUrl = `${api_url}user/${userId}`;
            const response = await axios.get<User>(userUrl, {
                headers: {
                    [AUTHORIZATION_HEADER_KEY]: `Bearer ${token}`,
                },
            });
            setUser(response.data);

        } catch (error) {
            console.error('Erreur lors de l\'ajout de l\'adresse:', error);
        }
    };

    const handleDeleteAddress = async (addressId: number) => {
        try {
            const token = getToken();
            const addressUrl = `${api_url}address/${addressId}`;
            await axios.delete(addressUrl, {
                headers: {
                    [AUTHORIZATION_HEADER_KEY]: `Bearer ${token}`,
                },
            });

            // Fetch new user infos
            const userUrl = `${api_url}user/${userId}`;
            const response = await axios.get<User>(userUrl, {
                headers: {
                    [AUTHORIZATION_HEADER_KEY]: `Bearer ${token}`,
                },
            });
            setUser(response.data);

            console.log('Adresse supprimée avec succès');
        } catch (error) {
            console.error('Erreur lors de la suppression de l\'adresse:', error);
        }
    };

    const handleUserDeletion = async () => {
        try {
            const token = getToken();
            const userUrl = `${api_url}user/${userId}`;
            const deleteUserRes = await axios.delete<User>(userUrl, {
                headers: {
                    [AUTHORIZATION_HEADER_KEY]: `Bearer ${token}`,
                },
            });

            // Si l'utilisateur a bien été supprimé
            if (deleteUserRes.data) {
                console.log('Utilisateur supprimé avec succès');

                // Handle redirection 
                if (Cookies.get('admin') === "ROLE_USER") {
                    logout();
                } else {
                    navigate('/userlist');
                }
            } else {
                console.log('Erreur dans la suppression de l`utilisateur');
            }

        } catch (error) {
            console.error('Erreur lors de la suppression du compte:', error);
        }
    };

    const isOwner = user?.id === parseInt(Cookies.get('userId') || '');
    const isLoggedUserAdmin = Cookies.get('admin') === 'ROLE_ADMIN';
    const isEditable = isOwner || isLoggedUserAdmin;

    return (
        <div style={{ overflowX: 'hidden' }}>
            <>
                <NavBar />

                {/* USER INFOS CARD */}
                <Center>    
                    <Card w='800px' margin={10} boxShadow={'md'}>
                        <CardBody>
                            <Text fontSize="xl" fontWeight="bold" m={5}>Informations utilisateurs</Text>
                            {isEditable ? (
                                <>
                                    <FormControl>
                                        <FormLabel ml={5}>Nom d'utilisateur</FormLabel>
                                        <Input name="username" defaultValue={user?.username} onChange={handleUserChange} mb={2} ml={5} w='500px' />
                                    </FormControl>
                                </>
                            ) : (
                                <>
                                    <Text ml={5}>{user?.username}</Text>
                                </>
                            )}
                        </CardBody>
                        <CardFooter>
                            {/* SAVE INFOS BTN */}
                            {isEditable && (
                            <Center w='100%'>
                                <Button size='md' variant={'outline'} m={5} colorScheme="teal" onClick={handleSave}>Sauvegarder les modifications</Button>
                                <Button size='md' variant={'outline'} m={5} colorScheme="red" onClick={handleUserDeletion}>Supprimer le compte</Button>
                            </Center>)}
                        </CardFooter>
                    </Card>
                </Center>


                {/* ADD ADDRESS BTN */}
                <Flex align="center" justify="space-between" m={5}>
                    {user?.addresses && user.addresses.length > 0 ? (
                        <Text fontSize="xl" fontWeight="bold" color='gray' ml={5} mt={10} mb={25}>Adresses enregistrées</Text>
                    ) : (
                        <Text ml={10} mt={10} mb={25}>Aucune adresse enregistrée</Text>
                    )}
                    {isEditable && (
                        <Button rightIcon={<AddIcon/>} mt={10} size='sm' variant={'outline'} colorScheme="blue" onClick={() => setShowModal(true)}>Ajouter une adresse</Button>
                    )}
                </Flex>

                {user?.addresses && user.addresses.length > 0 ? (
                    <Grid gap={2} autoFlow="row dense" templateColumns="repeat(auto-fill, minmax(400px, 1fr))">
                        {/* USER ADDRESSES CARD */}
                        {user?.addresses.map((address: Address, index: number) => (
                            <Box key={address.id} mb={4}>
                                {isEditable ? (
                                    <Card maxW='500px' boxShadow={'md'} ml={10} mr={10} key={address.id}>
                                        <CardHeader>
                                            <Heading fontWeight="bold" size='md'>Adresse {index + 1}</Heading>
                                        </CardHeader>
                                        <CardBody>
                                            <FormControl>
                                                <FormLabel ml={5}>Rue</FormLabel>
                                                <Input name="street" defaultValue={address.street} onChange={(e) => handleAddressChange(index, e)} mb={2} w='300px' />

                                                <FormLabel ml={5}>Ville</FormLabel>
                                                <Input name="city" defaultValue={address.city} onChange={(e) => handleAddressChange(index, e)} mb={2} w='300px' />

                                                <FormLabel ml={5}>Code postal</FormLabel>
                                                <Input name="postalCode" defaultValue={address.postalCode} onChange={(e) => handleAddressChange(index, e)} mb={2} w='300px' />

                                                <FormLabel ml={5}>Pays</FormLabel>
                                                <Input name="country" defaultValue={address.country} onChange={(e) => handleAddressChange(index, e)} mb={2} w='300px' />
                                            </FormControl>
                                            <Divider />
                                            <CardFooter justifyContent="flex-end">
                                                <Button colorScheme="red" onClick={() => handleDeleteAddress(address.id)}>Supprimer</Button>
                                            </CardFooter>
                                        </CardBody>
                                    </Card>
                                ) : (
                                    <Card maxW='600px' boxShadow={'md'} ml={10} mr={10} key={address.id}>
                                        <CardHeader>
                                            <Heading fontWeight="bold" size='md'>Adresse {index + 1}</Heading>
                                        </CardHeader>
                                        <CardBody>
                                            <Text>{address.street}</Text>
                                            <Text>{address.city}</Text>
                                            <Text>{address.postalCode}</Text>
                                            <Text>{address.country}</Text>
                                        </CardBody>
                                    </Card>
                                )}
                            </Box>
                        ))}
                    </Grid>
                ) : null}


                {/* ADD ADDRESS MODAL */}
                <Modal isOpen={showModal} onClose={() => setShowModal(false)}>
                    <ModalOverlay />
                    <ModalContent>
                        <ModalHeader>Ajouter une adresse</ModalHeader>
                        <ModalCloseButton />
                        <ModalBody>
                            <Input name="street" placeholder="Rue" value={newAddress?.street} onChange={handleNewAddressChange} mb={2} />
                            <Input name="city" placeholder="Ville" value={newAddress?.city} onChange={handleNewAddressChange} mb={2} />
                            <Input name="postalCode" placeholder="Code postal" value={newAddress?.postalCode} onChange={handleNewAddressChange} mb={2} />
                            <Input name="country" placeholder="Pays" value={newAddress?.country} onChange={handleNewAddressChange} mb={2} />
                        </ModalBody>
                        <ModalFooter>
                            <Button colorScheme="blue" mr={3} onClick={handleAddAddress}>Sauvegarder</Button>
                            <Button onClick={() => setShowModal(false)}>Annuler</Button>
                        </ModalFooter>
                    </ModalContent>
                </Modal>
            </>
        </div>
    );
}

export default UserDetail;
