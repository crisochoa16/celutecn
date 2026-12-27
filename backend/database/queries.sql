
-- =====================================================
-- B2. CONSULTAS SQL - CELUTECN
-- Base de datos: celutecn_cartera
-- =====================================================


-- 1. Saldo pendiente total agrupado por estado del crédito.

SELECT
    estado,
    SUM(saldo_pendiente) AS saldo_pendiente_total
FROM (
    SELECT
        cr.id,
        SUM(cu.saldo_pendiente) AS saldo_pendiente,
        CASE
            WHEN SUM(cu.saldo_pendiente) = 0
                THEN 'terminado'
            WHEN SUM(
                CASE
                    WHEN cu.saldo_pendiente > 0
                     AND cu.fecha_vencimiento < DATE_SUB(
                         CURDATE(), INTERVAL 3 DAY
                     )
                    THEN 1
                    ELSE 0
                END
            ) > 0
                THEN 'en mora'
            ELSE 'al día'
        END AS estado
    FROM creditos cr
    INNER JOIN cuotas cu ON cu.credito_id = cr.id
    GROUP BY cr.id
) AS estados_creditos
GROUP BY estado;


-- 2. Clientes con cuotas vencidas hace más de 30 días.
-- Muestra los días de atraso y el valor vencido.

SELECT
    cl.cedula,
    cl.nombres,
    cl.apellidos,
    MAX(DATEDIFF(CURDATE(), cu.fecha_vencimiento)) AS dias_atraso,
    SUM(cu.saldo_pendiente) AS valor_vencido
FROM clientes cl
INNER JOIN creditos cr ON cr.cliente_id = cl.id
INNER JOIN cuotas cu ON cu.credito_id = cr.id
WHERE cu.saldo_pendiente > 0
  AND cu.fecha_vencimiento < DATE_SUB(CURDATE(), INTERVAL 30 DAY)
GROUP BY cl.id, cl.cedula, cl.nombres, cl.apellidos
ORDER BY dias_atraso DESC;


-- 3. Recaudo total agrupado por mes.
-- Incluye cuotas iniciales y abonos registrados.

SELECT
    YEAR(fecha_pago) AS anio,
    MONTH(fecha_pago) AS mes,
    SUM(monto) AS recaudo_total
FROM pagos
GROUP BY YEAR(fecha_pago), MONTH(fecha_pago)
ORDER BY anio, mes;
