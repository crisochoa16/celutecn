
import { NavLink } from 'react-router-dom';

function Sidebar() {
  const opciones = [
    { nombre: 'Panel principal', ruta: '/', icono: '⌂' },
    { nombre: 'Clientes', ruta: '/clientes', icono: '♙' },
    { nombre: 'Créditos', ruta: '/creditos', icono: '▤' },
    { nombre: 'Cuotas', ruta: '/cuotas', icono: '▦' },
    { nombre: 'Pagos', ruta: '/pagos', icono: '$' },
  ];

  return (
    <aside className="sidebar">
      <div className="sidebar-brand">
        <img
          src="https://pagos.celutecn.com/logo_color.png"
          alt="Logo Celutecn"
          className="sidebar-logo"
        />
      </div>

      <nav className="sidebar-menu">
        <p className="sidebar-section-title">MENÚ PRINCIPAL</p>

        {opciones.map((opcion) => (
          <NavLink
            key={opcion.ruta}
            to={opcion.ruta}
            end={opcion.ruta === '/'}
            className={({ isActive }) =>
              isActive ? 'sidebar-link active' : 'sidebar-link'
            }
          >
            <span className="sidebar-icon">{opcion.icono}</span>
            <span>{opcion.nombre}</span>
          </NavLink>
        ))}
      </nav>

      <div className="sidebar-footer">
        <span>Sistema de cartera</span>
      </div>
    </aside>
  );
}

export default Sidebar;
