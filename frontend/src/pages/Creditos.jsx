import { useEffect, useState } from 'react';
import api from '../services/api';

function Creditos() {
  const [creditos, setCreditos] = useState([]);
  const [cedula, setCedula] = useState('');
  const [mostrarFormulario, setMostrarFormulario] = useState(false);
  const [cargando, setCargando] = useState(false);
  const [mensaje, setMensaje] = useState('');
  const [error, setError] = useState('');
  const [detalle, setDetalle] = useState(null);

  const [formulario, setFormulario] = useState({
    cedula: '',
    nombres: '',
    apellidos: '',
    valor_equipo: '',
    cuota_inicial: '',
    numero_cuotas: '6',
    fecha_credito: '',
  });

  async function cargarCreditos() {
    try {
      const respuesta = await api.get('/creditos', {
        params: cedula ? { cedula } : {},
      });
      setCreditos(respuesta.data);
      setError('');
    } catch {
      setError('No fue posible cargar los créditos.');
    }
  }

  useEffect(() => {
    cargarCreditos();
  }, [cedula]);

  async function verDetalle(id) {
    setError('');
    setDetalle(null);

    try {
      const respuesta = await api.get(`/creditos/${id}`);
      setDetalle(respuesta.data);
    } catch {
      setError('No fue posible consultar el detalle del crédito.');
    }
  }

  function cambiarCampo(e) {
    setFormulario({
      ...formulario,
      [e.target.name]: e.target.value,
    });
  }

  async function crearCredito(e) {
    e.preventDefault();
    setCargando(true);
    setMensaje('');
    setError('');

    try {
      const datos = {
        cliente: {
          cedula: formulario.cedula,
          nombres: formulario.nombres,
          apellidos: formulario.apellidos,
        },
        credito: {
          valor_equipo: Number(formulario.valor_equipo),
          cuota_inicial: Number(formulario.cuota_inicial),
          numero_cuotas: Number(formulario.numero_cuotas),
          fecha_credito: formulario.fecha_credito,
        },
      };

      const respuesta = await api.post('/creditos', datos);

      setMensaje(respuesta.data.mensaje);
      setFormulario({
        cedula: '',
        nombres: '',
        apellidos: '',
        valor_equipo: '',
        cuota_inicial: '',
        numero_cuotas: '6',
        fecha_credito: '',
      });

      setMostrarFormulario(false);
      await cargarCreditos();
    } catch (err) {
      setError(
        err.response?.data?.message ||
        err.response?.data?.mensaje ||
        'No fue posible crear el crédito.'
      );
    } finally {
      setCargando(false);
    }
  }

  return (
    <section className="page-container">
      <div className="page-heading">
        <h2>Créditos</h2>
        <p>Registra créditos y consulta los saldos pendientes.</p>
      </div>

      <div className="credit-actions">
        <button
          type="button"
          className="primary-button"
          onClick={() => setMostrarFormulario(!mostrarFormulario)}
        >
          {mostrarFormulario ? 'Cancelar' : 'Crear crédito'}
        </button>

        <input
          type="text"
          placeholder="Buscar por cédula"
          value={cedula}
          onChange={(e) => setCedula(e.target.value)}
        />
      </div>

      {mensaje && <p className="success-message">{mensaje}</p>}
      {error && <p className="error-message">{error}</p>}

      {mostrarFormulario && (
        <form className="credit-form" onSubmit={crearCredito}>
          <h3>Nuevo crédito</h3>

          <label>Cédula</label>
          <input
            name="cedula"
            value={formulario.cedula}
            onChange={cambiarCampo}
            minLength="6"
            maxLength="10"
            pattern="[0-9]{6,10}"
            required
          />

          <label>Nombres</label>
          <input name="nombres" value={formulario.nombres}
            onChange={cambiarCampo} required />

          <label>Apellidos</label>
          <input name="apellidos" value={formulario.apellidos}
            onChange={cambiarCampo} required />

          <label>Valor del equipo (pesos)</label>
          <input name="valor_equipo" type="number" min="1"
            value={formulario.valor_equipo} onChange={cambiarCampo} required />

          <label>Cuota inicial (pesos)</label>
          <input name="cuota_inicial" type="number" min="1"
            value={formulario.cuota_inicial} onChange={cambiarCampo} required />

          <label>Número de cuotas</label>
          <select name="numero_cuotas" value={formulario.numero_cuotas}
            onChange={cambiarCampo}>
            {Array.from({ length: 12 }, (_, i) => i + 1).map((numero) => (
              <option key={numero} value={numero}>{numero}</option>
            ))}
          </select>

          <label>Fecha de inicio</label>
          <input name="fecha_credito" type="date"
            value={formulario.fecha_credito} onChange={cambiarCampo} required />

          <button type="submit" className="primary-button" disabled={cargando}>
            {cargando ? 'Guardando...' : 'Guardar crédito'}
          </button>
        </form>
      )}

      <div className="credit-table-container">
        <h3>Créditos registrados</h3>

        <table className="credit-table">
          <thead>
            <tr>
              <th>Cédula</th>
              <th>Cliente</th>
              <th>Saldo pendiente</th>
              <th>Estado</th>
              <th>Detalle</th>
            </tr>
          </thead>

          <tbody>
            {creditos.map((credito) => (
              <tr key={credito.id}>
                <td>{credito.cedula}</td>
                <td>{credito.cliente}</td>
                <td>
                  ${Number(credito.saldo_pendiente).toLocaleString('es-CO')}
                </td>
                <td>{credito.estado}</td>
                <td>
                  <button
                    className="primary-button"
                    type="button"
                    onClick={() => verDetalle(credito.id)}
                  >
                    Ver
                  </button>
                </td>
              </tr>
            ))}

            {creditos.length === 0 && (
              <tr>
                <td colSpan="5">No hay créditos registrados.</td>
              </tr>
            )}
          </tbody>
        </table>
      </div>

      {detalle && (
        <div className="credit-table-container">
          <div className="credit-actions">
            <h3>Detalle del crédito #{detalle.id}</h3>
            <button
              className="primary-button"
              onClick={() => setDetalle(null)}
            >
              Cerrar detalle
            </button>
          </div>

          <p>
            Cliente: {detalle.cliente.nombres} {detalle.cliente.apellidos}
          </p>
          <p>Cédula: {detalle.cliente.cedula}</p>
          <p>
            Saldo pendiente: $
            {Number(detalle.saldo_pendiente).toLocaleString('es-CO')}
          </p>
          <p>Estado: {detalle.estado}</p>

          <h3>Plan de cuotas</h3>
          <table className="credit-table">
            <thead>
              <tr>
                <th>Cuota</th>
                <th>Vencimiento</th>
                <th>Valor</th>
                <th>Pagado</th>
                <th>Estado</th>
              </tr>
            </thead>
            <tbody>
              {detalle.cuotas.map((cuota) => (
                <tr key={cuota.numero}>
                  <td>{cuota.numero}</td>
                  <td>{cuota.fecha_vencimiento}</td>
                  <td>${Number(cuota.valor).toLocaleString('es-CO')}</td>
                  <td>${Number(cuota.valor_pagado).toLocaleString('es-CO')}</td>
                  <td>{cuota.estado}</td>
                </tr>
              ))}
            </tbody>
          </table>

          <h3>Historial de pagos</h3>
          <table className="credit-table">
            <thead>
              <tr>
                <th>Referencia</th>
                <th>Fecha</th>
                <th>Monto</th>
                <th>Tipo</th>
              </tr>
            </thead>
            <tbody>
              {detalle.pagos.map((pago) => (
                <tr key={pago.id}>
                  <td>{pago.referencia}</td>
                  <td>{pago.fecha_pago}</td>
                  <td>${Number(pago.monto).toLocaleString('es-CO')}</td>
                  <td>{pago.tipo}</td>
                </tr>
              ))}
              {detalle.pagos.length === 0 && (
                <tr><td colSpan="4">No hay pagos registrados.</td></tr>
              )}
            </tbody>
          </table>
        </div>
      )}
    </section>
  );
}

export default Creditos;
