import { Outlet, Navigate } from 'react-router-dom'
import Cookies from 'js-cookie';


const PrivateRoutes = () => {
    const token = Cookies.get('token') !== undefined;
  
    return token ? <Outlet /> : <Navigate to="/login" />;
  };

export default PrivateRoutes
