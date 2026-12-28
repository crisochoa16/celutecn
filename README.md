# CELUTECN - Sistema de cartera

Sistema web para administrar clientes, créditos, cuotas y pagos de celulares vendidos a crédito.

## Descargar el proyecto

Abrir PowerShell y ejecutar:

```powershell

git clone https://github.com/crisochoa16/celutecn.git

cd celutecn

```

## Requisitos

- PHP 8.3 o superior.
- Composer.
- Node.js y npm.
- MySQL 8.0 o superior.

## Instalación

### 1. Base de datos

Crear en MySQL una base de datos llamada:

```sql
CREATE DATABASE celutecn_cartera;
```

### 2. Backend

Abrir una terminal y entrar a la carpeta `backend`:

```powershell
cd backend
```

Instalar dependencias:

```powershell
composer install
```

Crear el archivo de configuración:

```powershell
Copy-Item .env.example .env
```

Generar la clave de Laravel:

```powershell
php artisan key:generate
```

Configurar en el archivo `.env` los datos de conexión a MySQL, incluyendo la contraseña local.

Ejecutar las migraciones:

```powershell
php artisan migrate --seed
```

Cargar los datos de demostración:

```powershell
php artisan db:seed
```

Iniciar el servidor:

```powershell
php artisan serve
```

El backend estará disponible en `http://127.0.0.1:8000`.

### 3. Frontend

Abrir otra terminal y entrar a la carpeta `frontend`:

```powershell
cd frontend
```

Instalar dependencias:

```powershell
npm install
```

Iniciar el frontend:

```powershell
npm run dev
```

Abrir en el navegador la dirección que indique Vite, normalmente `http://localhost:5173`.

## Ejecución de pruebas

Desde la carpeta `backend` ejecutar:

```powershell
php artisan test
```

## Construcción del frontend

Desde la carpeta `frontend` ejecutar:

```powershell
npm run build
```
## B1. Datos de demostración

El proyecto incluye un seeder que permite crear 10 créditos de demostración con diferentes estados y registros de pagos.

Para cargar los datos:

```powershell
php artisan db:seed
```

## B2. Consultas SQL

Las tres consultas SQL solicitadas se encuentran en:

`backend/database/queries.sql`

Para ejecutarlas:

1. Abrir MySQL Workbench.
2. Conectarse al servidor MySQL.
3. Abrir el archivo `backend/database/queries.sql`.
4. Seleccionar y ejecutar cada consulta con el botón de rayo.

Las consultas permiten obtener:

- Saldo pendiente total agrupado por estado del crédito.
- Clientes con cuotas vencidas hace más de 30 días, días de atraso y valor vencido.
- Recaudo total agrupado por año y mes.

## B3. Copia de seguridad y restauración de la base de datos

La base de datos del proyecto se llama `celutecn_cartera` y utiliza MySQL.

### Copia de seguridad

1. Abrir el símbolo del sistema de Windows (CMD).
2. Ir a la carpeta principal del proyecto:

```cmd
cd /d "C:\Users\PC\Documents\VS CODE\celutecn"
```

3. Ejecutar el siguiente comando:

```cmd
mysqldump -u root -p --single-transaction celutecn_cartera > backup_celutecn.sql
```

4. Ingresar la contraseña de MySQL cuando sea solicitada.

Se generará el archivo `backup_celutecn.sql` con la estructura y los datos de la base de datos.

### Restauración de la base de datos

1. Abrir el símbolo del sistema de Windows (CMD).
2. Ir a la carpeta donde se encuentra el respaldo:

```cmd
cd /d "C:\Users\PC\Documents\VS CODE\celutecn"
```

3. Si la base de datos no existe, crearla previamente desde MySQL Workbench:

```sql
CREATE DATABASE celutecn_cartera;
```

4. Ejecutar el siguiente comando:

```cmd
mysql -u root -p celutecn_cartera < backup_celutecn.sql
```

5. Ingresar la contraseña de MySQL cuando sea solicitada.

La restauración recuperará las tablas y los datos guardados en el respaldo.

**Importante:** guardar el archivo de respaldo en un lugar seguro. No compartir la contraseña de MySQL ni incluirla en el repositorio del proyecto.

## B4. Caso de pago duplicado

Si una cajera informa que un pago aparece dos veces, primero se debe revisar la referencia del pago en el sistema.

Si se encuentran dos registros con la misma referencia, se debe comprobar cuál es el correcto y verificar que el saldo de la deuda no se haya descontado dos veces.

No se debe borrar ni modificar ningún registro hasta confirmar qué ocurrió.