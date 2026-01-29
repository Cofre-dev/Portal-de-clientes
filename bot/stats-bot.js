/**
 * Stats Bot - Bot consolidado para automatización de estadísticas y reportes
 * Incluye: Login, Recolección de estadísticas, Almacenamiento, Generación de reportes y Servidor
 */

const puppeteer = require('puppeteer');
const fs = require('fs').promises;
const path = require('path');
const express = require('express');
const http = require('http');
const socketIO = require('socket.io');

// ============================================================================
// CONFIGURACIÓN
// ============================================================================

const CONFIG = {
    login: {
        url: 'http://localhost/admin/login/',
        username: 'admin',
        password: 'admin123'
    },
    server: {
        port: 3000
    },
    storage: {
        dataDir: path.join(__dirname, 'data'),
        reportsDir: path.join(__dirname, 'reportes')
    }
};

// ============================================================================
// MÓDULO DE ALMACENAMIENTO DE DATOS
// ============================================================================

class DataStorage {
    constructor(dataDir) {
        this.dataDir = dataDir || CONFIG.storage.dataDir;
        this.historyFile = path.join(this.dataDir, 'stats_history.json');
    }

    async ensureDataDirectory() {
        try {
            await fs.access(this.dataDir);
        } catch {
            await fs.mkdir(this.dataDir, { recursive: true });
            console.log('Directorio de datos creado:', this.dataDir);
        }
    }

    async saveStats(stats) {
        await this.ensureDataDirectory();

        let history = [];
        try {
            const data = await fs.readFile(this.historyFile, 'utf8');
            history = JSON.parse(data);
        } catch (error) {
            console.log('Creando nuevo archivo de historial...');
        }

        history.push(stats);

        await fs.writeFile(this.historyFile, JSON.stringify(history, null, 2), 'utf8');
        console.log('Estadísticas guardadas en:', this.historyFile);

        const dailyFile = path.join(this.dataDir, `stats_${new Date().toISOString().split('T')[0]}.json`);
        await fs.writeFile(dailyFile, JSON.stringify(stats, null, 2), 'utf8');
        console.log('Estadísticas guardadas en archivo diario:', dailyFile);

        return history;
    }

    async getHistoricalStats() {
        try {
            const data = await fs.readFile(this.historyFile, 'utf8');
            return JSON.parse(data);
        } catch (error) {
            console.log('No hay datos históricos disponibles');
            return [];
        }
    }

    async getStatsComparison(currentStats) {
        const history = await this.getHistoricalStats();

        if (history.length === 0) {
            return {
                current: currentStats,
                comparison: 'No hay datos previos para comparar'
            };
        }

        const lastStats = history[history.length - 1];

        const weekAgo = new Date();
        weekAgo.setDate(weekAgo.getDate() - 7);

        const monthAgo = new Date();
        monthAgo.setMonth(monthAgo.getMonth() - 1);

        const weekStats = history.filter(s => new Date(s.timestamp) >= weekAgo);
        const monthStats = history.filter(s => new Date(s.timestamp) >= monthAgo);

        const comparison = {
            current: currentStats,
            previous: lastStats,
            changes: {
                usuarios: currentStats.totalUsuarios - lastStats.totalUsuarios,
                clientes: currentStats.totalClientes - lastStats.totalClientes,
                documentos: currentStats.totalDocumentos - lastStats.totalDocumentos,
                categorias: currentStats.totalCategorias - lastStats.totalCategorias
            },
            weeklyStats: {
                count: weekStats.length,
                avgUsuarios: weekStats.length > 0 ? Math.round(weekStats.reduce((acc, s) => acc + s.totalUsuarios, 0) / weekStats.length) : 0,
                avgClientes: weekStats.length > 0 ? Math.round(weekStats.reduce((acc, s) => acc + s.totalClientes, 0) / weekStats.length) : 0
            },
            monthlyStats: {
                count: monthStats.length,
                avgUsuarios: monthStats.length > 0 ? Math.round(monthStats.reduce((acc, s) => acc + s.totalUsuarios, 0) / monthStats.length) : 0,
                avgClientes: monthStats.length > 0 ? Math.round(monthStats.reduce((acc, s) => acc + s.totalClientes, 0) / monthStats.length) : 0
            },
            totalRecords: history.length
        };

        return comparison;
    }
}

// ============================================================================
// MÓDULO DE GENERACIÓN DE REPORTES
// ============================================================================

class EmailService {
    constructor(reportsDir) {
        this.reportsDir = reportsDir || CONFIG.storage.reportsDir;
    }

    generateEmailText(comparison) {
        const { current, previous, changes, weeklyStats, monthlyStats, totalRecords } = comparison;

        const getChangeIndicator = (change) => {
            if (change > 0) return `↑ +${change}`;
            if (change < 0) return `↓ ${change}`;
            return `→ 0`;
        };

        const isFirstReport = !previous || totalRecords <= 1;

        let text = `
================================================================
           REPORTE DE ESTADÍSTICAS DEL SISTEMA
================================================================

Fecha: ${current.date}
Hora: ${current.time}

================================================================
ESTADÍSTICAS ACTUALES
================================================================

📊 Total Usuarios:     ${current.totalUsuarios}${!isFirstReport ? ' ' + getChangeIndicator(changes.usuarios) : ''}
🏢 Total Clientes:     ${current.totalClientes}${!isFirstReport ? ' ' + getChangeIndicator(changes.clientes) : ''}
📄 Documentos:         ${current.totalDocumentos}${!isFirstReport ? ' ' + getChangeIndicator(changes.documentos) : ''}
🏷️  Categorías:        ${current.totalCategorias}${!isFirstReport ? ' ' + getChangeIndicator(changes.categorias) : ''}

`;

        if (!isFirstReport) {
            text += `
================================================================
RESUMEN DE CAMBIOS
================================================================

Desde último reporte (${previous.date}):

• Usuarios:     ${changes.usuarios >= 0 ? '+' : ''}${changes.usuarios}
• Clientes:     ${changes.clientes >= 0 ? '+' : ''}${changes.clientes}
• Documentos:   ${changes.documentos >= 0 ? '+' : ''}${changes.documentos}
• Categorías:   ${changes.categorias >= 0 ? '+' : ''}${changes.categorias}

================================================================
ANÁLISIS HISTÓRICO
================================================================

Última Semana:
  - Registros:         ${weeklyStats.count}
  - Promedio Usuarios: ${weeklyStats.avgUsuarios}
  - Promedio Clientes: ${weeklyStats.avgClientes}

Último Mes:
  - Registros:         ${monthlyStats.count}
  - Promedio Usuarios: ${monthlyStats.avgUsuarios}
  - Promedio Clientes: ${monthlyStats.avgClientes}
`;
        } else {
            text += `
================================================================
PRIMER REPORTE
================================================================

Este es el primer reporte del sistema. Los datos históricos y
comparaciones estarán disponibles en los próximos reportes.
`;
        }

        text += `
================================================================
INFORMACIÓN ADICIONAL
================================================================

Total de registros históricos: ${totalRecords}

Este reporte fue generado automáticamente por el sistema de
monitoreo de estadísticas.

Sistema: Ara y Bustamante - Portal de Clientes
================================================================
`;

        return text;
    }

    generateEmailHTML(comparison) {
        const { current, previous, changes, weeklyStats, monthlyStats, totalRecords } = comparison;

        const getChangeIndicator = (change) => {
            if (change > 0) return `<span style="color: #10b981;">↑ +${change}</span>`;
            if (change < 0) return `<span style="color: #ef4444;">↓ ${change}</span>`;
            return `<span style="color: #6b7280;">→ 0</span>`;
        };

        const isFirstReport = !previous || totalRecords <= 1;

        return `
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 800px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #6a81ffff 0%, #bdbfe4ff 100%); color: white; padding: 30px; border-radius: 10px; margin-bottom: 30px; }
        .stat-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; margin: 20px 0; }
        .stat-box { background: #f8fafc; border-left: 4px solid #6a81ffff; padding: 20px; border-radius: 8px; }
        .stat-value { font-size: 2rem; font-weight: bold; color: #1e293b; }
        .stat-label { color: #64748b; font-size: 0.9rem; margin-top: 5px; }
        .change { font-size: 1rem; margin-top: 10px; }
        .summary-box { background: #eff6ff; border: 1px solid #bfdbfe; padding: 20px; border-radius: 8px; margin: 20px 0; }
        .footer { margin-top: 30px; padding-top: 20px; border-top: 1px solid #e2e8f0; color: #64748b; font-size: 0.85rem; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e2e8f0; }
        th { background-color: #f1f5f9; font-weight: 600; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1 style="margin: 0;">Reporte de Estadísticas del Sistema</h1>
            <p style="margin: 10px 0 0 0; opacity: 0.9;">Fecha: ${current.date} - Hora: ${current.time}</p>
        </div>

        <h2>Estadísticas Actuales</h2>
        <div class="stat-grid">
            <div class="stat-box">
                <div class="stat-value">${current.totalUsuarios}</div>
                <div class="stat-label">Total Usuarios</div>
                ${!isFirstReport ? `<div class="change">${getChangeIndicator(changes.usuarios)}</div>` : ''}
            </div>
            <div class="stat-box">
                <div class="stat-value">${current.totalClientes}</div>
                <div class="stat-label">Total Clientes</div>
                ${!isFirstReport ? `<div class="change">${getChangeIndicator(changes.clientes)}</div>` : ''}
            </div>
            <div class="stat-box">
                <div class="stat-value">${current.totalDocumentos}</div>
                <div class="stat-label">Documentos</div>
                ${!isFirstReport ? `<div class="change">${getChangeIndicator(changes.documentos)}</div>` : ''}
            </div>
            <div class="stat-box">
                <div class="stat-value">${current.totalCategorias}</div>
                <div class="stat-label">Categorías</div>
                ${!isFirstReport ? `<div class="change">${getChangeIndicator(changes.categorias)}</div>` : ''}
            </div>
        </div>

        ${!isFirstReport ? `
        <div class="summary-box">
            <h3 style="margin-top: 0;">Resumen de Cambios</h3>
            <p><strong>Desde último reporte (${previous.date}):</strong></p>
            <ul>
                <li>Usuarios: ${changes.usuarios >= 0 ? '+' : ''}${changes.usuarios}</li>
                <li>Clientes: ${changes.clientes >= 0 ? '+' : ''}${changes.clientes}</li>
                <li>Documentos: ${changes.documentos >= 0 ? '+' : ''}${changes.documentos}</li>
                <li>Categorías: ${changes.categorias >= 0 ? '+' : ''}${changes.categorias}</li>
            </ul>
        </div>

        <h2>Análisis Histórico</h2>
        <table>
            <thead>
                <tr>
                    <th>Período</th>
                    <th>Registros</th>
                    <th>Promedio Usuarios</th>
                    <th>Promedio Clientes</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Última Semana</td>
                    <td>${weeklyStats.count}</td>
                    <td>${weeklyStats.avgUsuarios}</td>
                    <td>${weeklyStats.avgClientes}</td>
                </tr>
                <tr>
                    <td>Último Mes</td>
                    <td>${monthStats.count}</td>
                    <td>${monthlyStats.avgUsuarios}</td>
                    <td>${monthlyStats.avgClientes}</td>
                </tr>
            </tbody>
        </table>
        ` : `
        <div class="summary-box">
            <h3 style="margin-top: 0;">Primer Reporte</h3>
            <p>Este es el primer reporte del sistema. Los datos históricos y comparaciones estarán disponibles en los próximos reportes.</p>
        </div>
        `}

        <div class="footer">
            <p><strong>Total de registros históricos:</strong> ${totalRecords}</p>
            <p>Este reporte fue generado automáticamente por el sistema de monitoreo de estadísticas.</p>
            <p>Sistema: Ara y Bustamante - Portal de Clientes</p>
        </div>
    </div>
</body>
</html>
    `;
    }

    async saveEmailReport(comparison) {
        const textContent = this.generateEmailText(comparison);
        const htmlContent = this.generateEmailHTML(comparison);

        const timestamp = new Date().toISOString().replace(/[:.]/g, '-').split('T')[0];

        try {
            await fs.access(this.reportsDir);
        } catch {
            await fs.mkdir(this.reportsDir, { recursive: true });
        }

        const textFilePath = path.join(this.reportsDir, `reporte_${timestamp}.txt`);
        const htmlFilePath = path.join(this.reportsDir, `reporte_${timestamp}.html`);

        await fs.writeFile(textFilePath, textContent, 'utf8');
        await fs.writeFile(htmlFilePath, htmlContent, 'utf8');

        console.log('Reportes guardados:');
        console.log('- TXT:', textFilePath);
        console.log('- HTML:', htmlFilePath);

        return {
            textContent,
            htmlContent,
            textFilePath,
            htmlFilePath
        };
    }
}

// ============================================================================
// MÓDULO DE RECOLECCIÓN DE ESTADÍSTICAS
// ============================================================================

class StatsCollector {
    async collectStats(page) {
        console.log('Recolectando estadísticas del sistema...');

        try {
            await page.waitForSelector('.stats-section', { timeout: 10000 });
            await page.waitForSelector('.stat-card', { timeout: 10000 });

            const stats = await page.evaluate(() => {
                const statsData = {
                    totalUsuarios: null,
                    totalClientes: null,
                    totalDocumentos: null,
                    totalCategorias: null
                };

                const totalUsuariosElement = document.querySelector('#totalUsuarios');
                if (totalUsuariosElement) {
                    statsData.totalUsuarios = parseInt(totalUsuariosElement.textContent.trim());
                }

                const totalClientesElement = document.querySelector('#totalClientes');
                if (totalClientesElement) {
                    statsData.totalClientes = parseInt(totalClientesElement.textContent.trim());
                }

                const totalDocumentosElement = document.querySelector('#totalDocumentos');
                if (totalDocumentosElement) {
                    statsData.totalDocumentos = parseInt(totalDocumentosElement.textContent.trim());
                }

                const totalCategoriasElement = document.querySelector('#totalCategorias');
                if (totalCategoriasElement) {
                    statsData.totalCategorias = parseInt(totalCategoriasElement.textContent.trim());
                }

                return statsData;
            });

            const timestamp = new Date().toISOString();
            const statsWithTimestamp = {
                timestamp,
                date: new Date().toLocaleDateString('es-CL'),
                time: new Date().toLocaleTimeString('es-CL'),
                ...stats
            };

            console.log('Estadísticas recolectadas:', statsWithTimestamp);
            return statsWithTimestamp;

        } catch (error) {
            console.error('Error al recolectar estadísticas:', error.message);
            throw error;
        }
    }
}

// ============================================================================
// MÓDULO DE AUTOMATIZACIÓN (LOGIN)
// ============================================================================

class BotAutomation {
    constructor(config) {
        this.config = config || CONFIG.login;
    }

    async login() {
        console.log('Iniciando bot...');

        const browser = await puppeteer.launch({
            headless: false,
            defaultViewport: null,
            args: ['--start-maximized']
        });

        const page = await browser.newPage();

        try {
            console.log('Navegando a la página de login...');
            await page.goto(this.config.url, {
                waitUntil: 'networkidle2',
                timeout: 60000
            });

            console.log('Esperando formulario de login...');
            await page.waitForSelector('input[name="username"], input[type="text"], #id_username', { timeout: 10000 });

            console.log('Ingresando credenciales...');
            const usernameSelector = await page.$('input[name="username"]') ||
                await page.$('input[type="text"]') ||
                await page.$('#id_username');

            const passwordSelector = await page.$('input[name="password"]') ||
                await page.$('input[type="password"]') ||
                await page.$('#id_password');

            if (usernameSelector && passwordSelector) {
                await page.type('input[name="username"], input[type="text"], #id_username', this.config.username, { delay: 100 });
                await page.type('input[name="password"], input[type="password"], #id_password', this.config.password, { delay: 100 });

                await page.waitForSelector('button[type="submit"], input[type="submit"], button', { timeout: 5000 });

                await page.click('button[type="submit"], input[type="submit"]');

                await page.waitForNavigation({ waitUntil: 'networkidle2', timeout: 30000 });

            } else {
                console.log('No se encontraron los campos de usuario y contraseña');
            }

            console.log('Login exitoso. El navegador permanecerá abierto.');
            return { browser, page };

        } catch (error) {
            console.error('Error durante el login:', error.message);
            throw error;
        }
    }
}

// ============================================================================
// MÓDULO DE SERVIDOR (Express + Socket.IO)
// ============================================================================

class BotServer {
    constructor(port, publicDir) {
        this.port = port || CONFIG.server.port;
        this.publicDir = publicDir || path.join(__dirname, 'public');
        this.app = express();
        this.server = http.createServer(this.app);
        this.io = socketIO(this.server);
        this.connectedClients = 0;

        this.setupExpress();
        this.setupSocketIO();
    }

    setupExpress() {
        this.app.use(express.static(this.publicDir));

        this.app.get('/', (req, res) => {
            res.sendFile(path.join(this.publicDir, 'index.html'));
        });
    }

    setupSocketIO() {
        this.io.on('connection', (socket) => {
            this.connectedClients++;
            console.log('Cliente conectado. Total:', this.connectedClients);

            socket.on('disconnect', () => {
                this.connectedClients--;
                console.log('Cliente desconectado. Total:', this.connectedClients);
            });
        });
    }

    emitProgress(step, message, percentage) {
        this.io.emit('progress', { step, message, percentage });
        console.log(`[${percentage}%] ${message}`);
    }

    emitComplete(report) {
        this.io.emit('complete', report);
        console.log('Proceso completado. Reporte enviado a la interfaz.');
    }

    emitError(error) {
        this.io.emit('error', { message: error.message, stack: error.stack });
        console.error('Error enviado a la interfaz:', error.message);
    }

    start() {
        return new Promise((resolve) => {
            this.server.listen(this.port, () => {
                console.log('\n' + '='.repeat(60));
                console.log('Servidor iniciado correctamente');
                console.log('='.repeat(60));
                console.log(`\nInterfaz disponible en: http://localhost:${this.port}`);
                console.log('\nAbre tu navegador y visita la URL para ver la interfaz.');
                console.log('='.repeat(60) + '\n');
                resolve();
            });
        });
    }

    stop() {
        return new Promise((resolve) => {
            this.server.close(() => {
                console.log('Servidor detenido');
                resolve();
            });
        });
    }
}

// ============================================================================
// PROCESO PRINCIPAL
// ============================================================================

async function runBot(server) {
    try {
        server.emitProgress('login', 'Iniciando sesión...', 10);

        const botAutomation = new BotAutomation();
        const { browser, page } = await botAutomation.login();

        server.emitProgress('collect', 'Recolectando estadísticas...', 40);

        const statsCollector = new StatsCollector();
        const stats = await statsCollector.collectStats(page);

        server.emitProgress('save', 'Guardando datos...', 60);

        const dataStorage = new DataStorage();
        await dataStorage.saveStats(stats);

        server.emitProgress('compare', 'Generando comparación...', 75);

        const comparison = await dataStorage.getStatsComparison(stats);

        server.emitProgress('report', 'Generando reporte...', 90);

        const emailService = new EmailService();
        const report = await emailService.saveEmailReport(comparison);

        server.emitProgress('complete', 'Proceso completado', 100);
        server.emitComplete({
            comparison,
            report,
            success: true
        });

        console.log('\n✅ Proceso completado exitosamente\n');

        setTimeout(async () => {
            await browser.close();
            console.log('Navegador cerrado');
        }, 5000);

    } catch (error) {
        console.error('Error en el proceso:', error);
        server.emitError(error);
    }
}

// ============================================================================
// INICIO DEL SERVIDOR Y EJECUCIÓN
// ============================================================================

async function main() {
    const server = new BotServer();
    await server.start();

    // Ejecutar el bot automáticamente al iniciar
    setTimeout(() => {
        console.log('Iniciando proceso de reporte...');
        runBot(server);
    }, 2000);
}

if (require.main === module) {
    main();
}

module.exports = {
    CONFIG,
    DataStorage,
    EmailService,
    StatsCollector,
    BotAutomation,
    BotServer,
    runBot
};
