import { Routes, Route } from "react-router-dom";
import Login from "./components/Auth/Login";
import Register from "./components/Auth/Register";
import PrivateRoutes from "./components/Auth/Guard/PrivateRoutes";
import Home from "./components/Home";
import UsersList from "./components/Users/UsersList";
import UsersDetails from "./components/Users/UserDetails";
import AdminRoutes from "./components/Auth/Guard/AdminRoutes";
import UserWishlist from "./components/Wishlist/UserWishlist";
import Cookies from 'js-cookie';
import WishlistDetail from "./components/Wishlist/WishlistDetail";


function App() {
  const userId = Cookies.get('userId');
  return (
    <>
     <Routes>
        <Route path="/" element={<Login/>} />
        <Route path="/login" element={<Login />} />
        <Route path="/register" element={<Register />} />
          {/* Routes for users  */}
          <Route element={<PrivateRoutes />}>
            <Route element={<Home />} path="/home" />
            <Route element={<UsersDetails />} path="/userdetail/:userId" />
            <Route element={<UserWishlist userId={Number(userId)} />} path="/meswishlist" />
            <Route element={<WishlistDetail />} path="/wishlistDetail/:wishlistId" />
              {/* Routes for admins ONLY */}
              <Route element={<AdminRoutes />}>
                <Route element={<UsersList />} path="/userlist" />
              </Route>
          </Route>
    </Routes>
    </>
  )
}

export default App;
