import { Box, SkeletonText } from '@chakra-ui/react'
import NavBar from './NavBar';
import AllWishlist from './Wishlist/AllWishlist';
import { Suspense } from 'react';

function home (){

    return(
        <>
        <Box padding='6' boxShadow='lg' bg='white'>
            <NavBar/>
            <Suspense fallback={<SkeletonText mt='4' noOfLines={4} spacing='4' skeletonHeight='2' />}>
                    <AllWishlist />
            </Suspense>
        </Box>
        </>    
        )
}

export default home;
