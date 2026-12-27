
import { useLocation } from 'react-router-dom';

function Header({ tema, cambiarTema }) {
  const location = useLocation();

  const titulos = {
    '/': 'Panel principal',
    '/clientes': 'Clientes',
    '/creditos': 'Créditos',
    '/cuotas': 'Cuotas',
    '/pagos': 'Pagos',
  };

  const titulo = titulos[location.pathname] || 'Sistema de cartera';

  return (
    <header className="main-header">
      <div>
        <h1>{titulo}</h1>
        <p className="header-description">
          Administración del sistema de cartera
        </p>
      </div>

      <button
        className="theme-button"
        onClick={cambiarTema}
        type="button"
      >
        {tema === 'light' ? '🌙 Tema oscuro' : '☀️ Tema claro'}
      </button>
    </header>
  );
}

export default Header;
