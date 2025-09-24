import { Routes, Route } from "react-router-dom";
import Login from "./components/Auth/Login";
import Register from "./components/Auth/Register";
import PrivateRoutes from "./components/Auth/Guard/PrivateRoutes";
import Home from "./components/Home";
import UsersList from "./components/Users/UsersList";
import UsersDetails from "./components/Users/UserDetails";
import AdminRoutes from "./components/Auth/Guard/AdminRoutes";

function App() {
  return (
    <>
     <Routes>
        <Route path="/" element={<Login/>} />
        <Route path="/login" element={<Login />} />
        <Route path="/register" element={<Register />} />
          {/* Routes for users  */}
          <Route element={<PrivateRoutes />}>
            <Route element={<Home />} path="/home" />
            <Route element={<UsersList />} path="/userlist" />
            <Route element={<UsersDetails />} path="/userdetail/:userId" />
              {/* Routes for admins ONLY */}
            <Route element={<AdminRoutes />}></Route>
          </Route>
    </Routes>
    </>
  )
}

export default App;
