import { Box, SkeletonCircle, SkeletonText } from '@chakra-ui/react'
import NavBar from './NavBar';

function home (){

    return(
        <>
        <Box padding='6' boxShadow='lg' bg='white'>
            <NavBar/>
            <SkeletonCircle size='10' />
            <SkeletonText mt='4' noOfLines={4} spacing='4' skeletonHeight='2' />
        </Box>
        </>    
        )
}

export default home;
