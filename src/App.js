import React, { useState } from 'react';
import Login from './Componentes/Login/Login';
import Register from './Componentes/Register/Register';
import Peliculas from './Componentes/Peliculas/Peliculas';
import './App.css';

function App() {
  const [currentView, setCurrentView] = useState('login');
  const [user, setUser] = useState(null);

  const handleLogin = (userData) => {
    setUser(userData);
    setCurrentView('peliculas');
  };

  const handleLogout = () => {
    setUser(null);
    setCurrentView('login');
  };

  const switchToRegister = () => {
    setCurrentView('register');
  };

  const switchToLogin = () => {
    setCurrentView('login');
  };

  return (
    <div className="App">
      <div className="app-container">
        {currentView === 'login' && (
          <Login 
            onLogin={handleLogin} 
            onSwitchToRegister={switchToRegister}
          />
        )}
        
        {currentView === 'register' && (
          <Register 
            onSwitchToLogin={switchToLogin}
          />
        )}
        
        {currentView === 'peliculas' && user && (
          <Peliculas 
            user={user}
            onLogout={handleLogout}
          />
        )}
      </div>
    </div>
  );
}

export default App;