import { useState } from 'react';
import api from '../services/api';

function Pagos() {
  const [formulario, setFormulario] = useState({
    credito_id: '',
    referencia: '',
    monto: '',
    fecha_pago: '',
  });

  const [resultado, setResultado] = useState(null);
  const [error, setError] = useState('');
  const [cargando, setCargando] = useState(false);

  function cambiarCampo(e) {
    setFormulario({
      ...formulario,
      [e.target.name]: e.target.value,
    });
  }

  async function registrarPago(e) {
    e.preventDefault();
    setCargando(true);
    setError('');
    setResultado(null);

    try {
      const respuesta = await api.post('/pagos/abonos', {
        credito_id: Number(formulario.credito_id),
        referencia: formulario.referencia,
        monto: Number(formulario.monto),
        fecha_pago: formulario.fecha_pago,
      });

      setResultado(respuesta.data);

      if (!respuesta.data.duplicado) {
        setFormulario({
          credito_id: formulario.credito_id,
          referencia: '',
          monto: '',
          fecha_pago: '',
        });
      }
    } catch (err) {
      setError(
        err.response?.data?.message ||
        err.response?.data?.mensaje ||
        'No fue posible registrar el pago.'
      );
    } finally {
      setCargando(false);
    }
  }

  return (
    <section className="page-container">
      <div className="page-heading">
        <h2>Pagos</h2>
        <p>Registra abonos y consulta cómo se aplican a las cuotas.</p>
      </div>

      <form className="credit-form payment-form" onSubmit={registrarPago}>
        <h3>Registrar abono</h3>

        <label>ID del crédito</label>
        <input
          name="credito_id"
          type="number"
          min="1"
          value={formulario.credito_id}
          onChange={cambiarCampo}
          required
        />

        <label>Referencia del pago</label>
        <input
          name="referencia"
          maxLength="100"
          value={formulario.referencia}
          onChange={cambiarCampo}
          required
        />

        <label>Monto (pesos)</label>
        <input
          name="monto"
          type="number"
          min="1"
          value={formulario.monto}
          onChange={cambiarCampo}
          required
        />

        <label>Fecha del pago</label>
        <input
          name="fecha_pago"
          type="date"
          value={formulario.fecha_pago}
          onChange={cambiarCampo}
          required
        />

        <button
          type="submit"
          className="primary-button"
          disabled={cargando}
        >
          {cargando ? 'Registrando...' : 'Registrar pago'}
        </button>
      </form>

      {error && <p className="error-message">{error}</p>}

      {resultado && (
        <div className="credit-table-container">
          <h3>{resultado.mensaje}</h3>

          <p>
            Referencia: {resultado.pago.referencia}
          </p>

          <p>
            Monto: ${Number(resultado.pago.monto).toLocaleString('es-CO')}
          </p>

          <h3>Aplicación a cuotas</h3>

          {resultado.pago.aplicaciones?.length > 0 ? (
            <table className="credit-table">
              <thead>
                <tr>
                  <th>Cuota</th>
                  <th>Valor aplicado</th>
                </tr>
              </thead>
              <tbody>
                {resultado.pago.aplicaciones.map((aplicacion) => (
                  <tr key={aplicacion.id}>
                    <td>
                      {aplicacion.cuota?.numero_cuota ?? aplicacion.cuota_id}
                    </td>
                    <td>
                      ${Number(aplicacion.monto_aplicado).toLocaleString('es-CO')}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          ) : (
            <p>Este pago no tiene aplicaciones a cuotas mensuales.</p>
          )}
        </div>
      )}
    </section>
  );
}

export default Pagos;
