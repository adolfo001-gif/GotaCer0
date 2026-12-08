# Publicar Gota Cero en Render (con MySQL externo gratuito)

Render ejecuta PHP con Docker (ya incluido: `Dockerfile` y `render.yaml`).
La base de datos va fuera de Render, en un MySQL gratuito.

## 1. Crear la base de datos (TiDB Cloud Starter, compatible con MySQL)
1. Crea una cuenta en https://tidbcloud.com y un clúster **Starter** (plan gratuito).
2. Pulsa **Connect** y elige conexión pública. Copia: host, puerto, usuario, contraseña y nombre de la base.
   (Normalmente el puerto es 4000 y el usuario lleva un prefijo; usa los valores que te muestre el panel.)
3. Si no existe una base llamada `simcra` (nombre interno por defecto, se puede cambiar con `DB_NAME`), usa la que trae el clúster (suele llamarse `test`) o crea una desde el editor SQL.

> Otros MySQL gratuitos sirven igual: solo cambian los datos de conexión.
> Muchos exigen conexión cifrada, por eso `DB_SSL=1` ya viene activado.

## 2. Subir el proyecto a GitHub
Dentro de la carpeta `gota-cero` (el `Dockerfile` debe quedar en la raíz del repositorio):

    git init
    git add .
    git commit -m "Gota Cero"
    git branch -M main
    git remote add origin https://github.com/TU_USUARIO/gota-cero.git
    git push -u origin main

El `.gitignore` evita subir fotos de fugas y archivos locales. Nunca subas contraseñas.

## 3. Crear el servicio en Render
1. En Render: **New → Blueprint** y elige tu repositorio (lee `render.yaml`).
   Alternativa manual: **New → Web Service**, runtime **Docker**, plan **Free**, y health check `/login.php`.
2. Escribe las variables que te pida:

| Variable | Valor |
|---|---|
| `DB_HOST` | host de tu MySQL |
| `DB_PORT` | puerto (3306 por defecto; TiDB suele usar 4000) |
| `DB_NAME` | nombre de la base |
| `DB_USER` | usuario |
| `DB_PASS` | contraseña |
| `DB_SSL` | `1` |

3. Espera a que el despliegue termine (primera vez: varios minutos).

## 4. Instalar las tablas
1. Abre `https://TU-APP.onrender.com/install.php` y pulsa **Instalar ahora**.
2. **Guarda las contraseñas que se muestran** (aparecen una sola vez).
3. Entra en `/login.php`. Después borra `install.php` del repositorio y haz push.

## Limitaciones del plan gratuito
- El servicio **se duerme tras 15 min sin visitas**; la primera visita tarda en despertar.
- Las **fotos de fugas se pierden** al reiniciar o redesplegar (el disco es temporal). Para conservarlas hace falta un disco de pago o almacenamiento externo.
- Las sesiones se cierran cuando el servicio se reinicia.

## Si algo falla
- Pantalla "Error interno de base de datos": revisa los **Logs** de Render (ahí aparece el motivo real).
- Error de certificado SSL: pega el certificado CA de tu proveedor en la variable `DB_SSL_CA_PEM`.
- Si tu proveedor no cifra la conexión: pon `DB_SSL=0`.
