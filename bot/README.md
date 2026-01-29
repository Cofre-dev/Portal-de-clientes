# Bot de Estadísticas - Ara y Bustamante

Bot automatizado para generar reportes de estadísticas del sistema.

## 📋 Requisitos Previos

- Node.js (versión 16 o superior)
- npm (viene con Node.js)

## 🚀 Instalación

1. Abrir terminal en la carpeta `bot`:
```bash
cd C:\xampp\htdocs\bot
```

2. Instalar las dependencias:
```bash
npm install
```

Esto instalará:
- puppeteer (automatización del navegador)
- express (servidor web)
- socket.io (comunicación en tiempo real)

## 💡 Uso

### Desde el Dashboard del Admin

1. Inicia sesión como administrador
2. En el panel de administración, verás el botón **"Hacer Reporte"** junto a las estadísticas
3. Haz clic en el botón
4. Se abrirá automáticamente una nueva pestaña con la interfaz del bot
5. El bot ejecutará automáticamente:
   - Login al sistema
   - Recolección de estadísticas
   - Generación de reporte
   - Guardado de datos históricos

### Ejecución Manual (Opcional)

Si necesitas ejecutar el bot manualmente desde terminal:

```bash
cd C:\xampp\htdocs\bot
npm start
```

Luego abre el navegador en: http://localhost:3000

## 📁 Estructura de Archivos

```
bot/
├── stats-bot.js          # Script principal del bot
├── package.json          # Dependencias del proyecto
├── public/
│   └── index.html       # Interfaz web del bot
├── data/                # Datos históricos de estadísticas
│   └── stats_history.json
└── reportes/            # Reportes generados
    ├── reporte_YYYY-MM-DD.txt
    └── reporte_YYYY-MM-DD.html
```

## 🔒 Seguridad

- ✅ Solo los administradores pueden ejecutar el bot
- ✅ Autenticación requerida en el endpoint
- ✅ El bot solo puede ser iniciado desde el dashboard admin

## ⚙️ Configuración

La configuración del bot está en `stats-bot.js`:

```javascript
const CONFIG = {
    login: {
        url: 'http://localhost/admin/login/',
        username: 'admin',
        password: 'admin123'
    },
    server: {
        port: 3000
    }
};
```

**Importante:** Actualiza las credenciales según tu configuración.

## 📊 Reportes Generados

El bot genera dos tipos de reportes:

1. **Texto plano (.txt)** - Para email o consola
2. **HTML (.html)** - Para visualización web

Los reportes incluyen:
- Estadísticas actuales del sistema
- Comparación con reportes anteriores
- Análisis histórico (semanal y mensual)
- Tendencias y cambios

## 🛠️ Solución de Problemas

### El bot no se inicia

1. Verifica que Node.js esté instalado:
```bash
node --version
```

2. Verifica que las dependencias estén instaladas:
```bash
cd C:\xampp\htdocs\bot
npm install
```

### El servidor ya está corriendo

Si ves el mensaje "El bot ya está en ejecución", simplemente abre:
http://localhost:3000

Para detener el bot:
1. Abre el Administrador de Tareas (Ctrl+Shift+Esc)
2. Busca "Node.js"
3. Finalizar tarea

### Puerto 3000 en uso

Si el puerto 3000 ya está ocupado, edita `stats-bot.js` y cambia:
```javascript
port: 3000  // Cambiar a otro puerto como 3001, 3002, etc.
```

## 📝 Notas

- Los reportes se guardan automáticamente en la carpeta `reportes/`
- El historial de estadísticas se almacena en `data/stats_history.json`
- El navegador de Puppeteer se abre visible durante la ejecución para debugging

## 🆘 Soporte

Si encuentras algún problema, verifica:
1. Los logs en la consola del navegador (F12)
2. Los logs del servidor Node.js (si lo ejecutaste manualmente)
3. Los permisos de escritura en las carpetas `data/` y `reportes/`
