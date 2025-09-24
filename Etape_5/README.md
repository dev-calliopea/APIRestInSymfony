À destination de Nathan Trenet : 
Pour lancer l'application et tester : 
- cd quest_web_php
- symfony server:start 
- cd web4_front 
- npm run dev 

Et voilà !


Pour lancer le projet front-end, dans le dossier web4_front :
1- npm install
2- npm run dev

REMINDER POUR L'INITIALISATION DU PROJET :
Initialiser le projet front-end Vite & chakraUi : 

1- Pour créer projet Vite : $ npm create vite@latest
2- suivre l'installeur : ici j'ai choisi React avec Ts
3- npm install
4- npm run dev
Votre projet et maintenant prêt

Ensuite l'installation de chakraUi : 

1- installer chakraUi : npm i @chakra-ui/react @emotion/react @emotion/styled framer-motion
2- Ensuite il faut ajouter le provider dans la fichier main.tsx/jsx : 
    <React.StrictMode>
        <ChakraProvider>
      <App />
        </ChakraProvider>
    </React.StrictMode>

3- Ce que je fait ensuite c'est que je supprime les fichier .css dans le source et que je test 
un composant chakra dans App, souvent un bouton : 
    <Button colorScheme='blue'>Button</Button>

4- Si le bouton s'affiche 'bingo' c'est que chakra est fonctionnel

Ensuite j'installe pour la navigation dans mon app react router dom
1- npm install react-router-dom
2- il faut ajouter le router dans le fichier main comme ceci : 
    <React.StrictMode>
    <BrowserRouter>
      <ChakraProvider>
        <App />
      </ChakraProvider>
    </BrowserRouter>
  </React.StrictMode>,
3- Aussi dans ma conception de l'application j'utilise App comme une page de routing.
Il faut donc utiliser "import { Routes, Route } from "react-router-dom";" comme router.
Je vais détailler comment j'utilise le routing plus en détail lors du développement mais 
voici un apercu :

    <Routes>
        <Route path="/" element={<Login />} />
        <Route path="/login" element={<Login />} />
        <Route path="/register" element={<Register />} />
    </Routes>
