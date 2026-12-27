
import { useEffect, useState } from 'react';
import {
  BrowserRouter,
  Routes,
  Route,
} from 'react-router-dom';

import api from './services/api';
import Sidebar from './components/Sidebar';
import Header from './components/Header';

import Inicio from './pages/Inicio';
import Clientes from './pages/Clientes';
import Creditos from './pages/Creditos';
import Cuotas from './pages/Cuotas';
import Pagos from './pages/Pagos';

import './App.css';

function Contenido() {
  const [tema, setTema] = useState('light');
  const [estadoAPI, setEstadoAPI] = useState('cargando');

  useEffect(() => {
    api.get('/prueba')
      .then(() => setEstadoAPI('conectado'))
      .catch(() => setEstadoAPI('error'));
  }, []);

  useEffect(() => {
    document.documentElement.setAttribute('data-theme', tema);
  }, [tema]);

  const cambiarTema = () => {
    setTema((actual) => actual === 'light' ? 'dark' : 'light');
  };

  return (
    <div className="app-container">
      <Sidebar />

      <main className="main-content">
        <Header
          tema={tema}
          cambiarTema={cambiarTema}
        />

        <div className="api-status">
          {estadoAPI === 'conectado' && 'Conexión con Laravel activa'}
          {estadoAPI === 'error' && 'No se pudo conectar con Laravel'}
          {estadoAPI === 'cargando' && 'Conectando con Laravel...'}
        </div>

        <Routes>
          <Route path="/" element={<Inicio />} />
          <Route path="/clientes" element={<Clientes />} />
          <Route path="/creditos" element={<Creditos />} />
          <Route path="/cuotas" element={<Cuotas />} />
          <Route path="/pagos" element={<Pagos />} />
        </Routes>
      </main>
    </div>
  );
}

function App() {
  return (
    <BrowserRouter>
      <Contenido />
    </BrowserRouter>
  );
}

export default App;
