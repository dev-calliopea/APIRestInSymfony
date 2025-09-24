import { Outlet, Navigate } from 'react-router-dom'
import Cookies from 'js-cookie';


const AdminRoutes = () => {
  const isAdmin = Cookies.get('admin') == 'ROLE_ADMIN';
  
    return isAdmin ? <Outlet /> : <Navigate to="/home" />;
  };

export default AdminRoutes;
