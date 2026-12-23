// Genera las capturas de docs/capturas con Edge o Chrome. Uso: node scripts/capturas.mjs
import { spawn } from 'node:child_process';
import { existsSync, mkdtempSync, readFileSync, writeFileSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const env = Object.fromEntries(
	readFileSync('.env', 'utf8').split('\n').filter((l) => /^[A-Z]/.test(l)).map((l) => l.trim().split('='))
);
const base = `http://localhost:${env.WP_PORT}`;
const navegador = [
	process.env.NAVEGADOR,
	'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',
	'C:/Program Files/Google/Chrome/Application/chrome.exe',
	'/usr/bin/google-chrome',
].find((ruta) => ruta && existsSync(ruta));
const perfil = mkdtempSync(join(tmpdir(), 'capturas-'));
const proceso = spawn(navegador, ['--headless=new', '--remote-debugging-port=9333', `--user-data-dir=${perfil}`, '--hide-scrollbars', 'about:blank']);
const espera = (ms) => new Promise((r) => setTimeout(r, ms));

let pestana;
for (let i = 0; i < 50 && !pestana; i++) {
	await espera(300);
	try {
		pestana = (await (await fetch('http://127.0.0.1:9333/json')).json()).find((t) => t.type === 'page');
	} catch {}
}
const ws = new WebSocket(pestana.webSocketDebuggerUrl);
await new Promise((r) => ws.addEventListener('open', r));
const pendientes = new Map();
let n = 0;
ws.addEventListener('message', (e) => {
	const m = JSON.parse(e.data);
	pendientes.get(m.id)?.(m.result);
});
const cdp = (method, params = {}) =>
	new Promise((r) => {
		pendientes.set(++n, r);
		ws.send(JSON.stringify({ id: n, method, params }));
	});
const js = (expression) => cdp('Runtime.evaluate', { expression, awaitPromise: true });
const ir = async (ruta) => {
	await cdp('Page.navigate', { url: base + ruta });
	await espera(3000);
};
const foto = async (nombre, ancho = 1280, alto = 900) => {
	await cdp('Emulation.setDeviceMetricsOverride', { width: ancho, height: alto, deviceScaleFactor: 1, mobile: ancho < 600 });
	await espera(1500);
	const { data } = await cdp('Page.captureScreenshot', { format: 'png' });
	writeFileSync(`docs/capturas/${nombre}.png`, Buffer.from(data, 'base64'));
	console.log('Captura', nombre);
};
const tamano = (ancho, alto) => cdp('Emulation.setDeviceMetricsOverride', { width: ancho, height: alto, deviceScaleFactor: 1, mobile: ancho < 600 });

await tamano(1280, 900);
await ir('/');
await foto('portada', 1280, 1100);
await ir('/tienda/');
await foto('tienda', 1280, 1100);
await tamano(390, 844);
await ir('/');
await foto('movil', 390, 844);
await tamano(1280, 900);
await ir('/pedido/');
await js(`(() => {
	const f = document.querySelector('.pw-formulario');
	f.elements.nombre.value = 'Lucía Ejemplo';
	f.elements.telefono.value = '600000000';
	f.elements.producto_id.selectedIndex = 1;
	f.elements.privacidad.checked = true;
	f.requestSubmit();
})()`);
await espera(3000);
await js(`window.scrollTo(0, document.querySelector('.pw-pedido').offsetTop)`);
await foto('pedido');

await ir('/wp-login.php');
await js(`(() => {
	document.querySelector('#user_login').value = ${JSON.stringify(env.WP_ADMIN_USER)};
	document.querySelector('#user_pass').value = ${JSON.stringify(env.WP_ADMIN_PASSWORD)};
	document.querySelector('#loginform').submit();
})()`);
await espera(4000);
await ir('/wp-admin/admin.php?page=pw-pedidos');
await foto('panel', 1280, 720);

ws.close();
proceso.kill();
await espera(1500);
rmSync(perfil, { recursive: true, force: true, maxRetries: 5, retryDelay: 500 });
