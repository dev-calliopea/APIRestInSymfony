import React, { useState } from 'react';
import { Card, CardBody, Heading, Image, IconButton, Flex, Text, Box } from '@chakra-ui/react';
import { FaStar, FaEdit } from 'react-icons/fa';
import { WishInterface } from '../../Interface/WishInterface';
import Default from '/images/default.jpg';
import EditWishModal from './EditWishModal';

interface WishProps {
    wish: WishInterface;
}

const Wish: React.FC<WishProps> = ({ wish }) => {
    const [isHovered, setIsHovered] = useState(false);
    const [isEditModalOpen, setIsEditModalOpen] = useState(false);

    return (
        <Card
            borderRadius="lg"
            width="200px"
            height="400px"
            position="relative"
            boxShadow="lg"
            m="10px"
            display="flex"
            flexDirection="column"
            justifyContent="flex-end"
            alignItems="center"
            onMouseEnter={() => setIsHovered(true)}
            onMouseLeave={() => setIsHovered(false)}
        >
            <Image src={Default} alt="WishImg" borderTopRadius="lg" width="150px" height="150px" />
            <CardBody>
                <Heading as="h3" size="md" mb="2" color="gray">
                    {wish.title}
                </Heading>
                <Text mb="2">{wish.description}</Text>
                <Text as='i' color={'teal'}>
                    <a href={wish.link} target="_blank" rel="noopener noreferrer">
                        {wish.link}
                    </a>
                </Text>
            </CardBody>
            <Flex justify="center" p="2">
                {[...Array(5)].map((_, index) => (
                    <IconButton
                        key={index}
                        aria-label={`Priority ${index + 1}`}
                        icon={<FaStar color={index < wish.priority ? 'teal' : 'gray'} />}
                        variant="ghost"
                        size="sm"
                    />
                ))}
            </Flex>
            {isHovered && (
                <Box position="absolute" bottom="2" right="2">
                    <IconButton
                        borderRadius={'full'}
                        aria-label="Edit Wish"
                        icon={<FaEdit />}
                        size="sm"
                        onClick={() => setIsEditModalOpen(true)}
                    />
                </Box>
            )}
            <EditWishModal
                isOpen={isEditModalOpen}
                onClose={() => setIsEditModalOpen(false)}
                wish={wish}
            />
        </Card>
    );
};

export default Wish;
