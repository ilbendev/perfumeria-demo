// Maneja Edge o Chrome sin ventana mediante su protocolo de depuración.
import { spawn } from 'node:child_process';
import { existsSync, mkdtempSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const espera = (ms) => new Promise((r) => setTimeout(r, ms));

export async function abrirNavegador() {
	const ruta = [
		process.env.NAVEGADOR,
		'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',
		'C:/Program Files/Google/Chrome/Application/chrome.exe',
		'/usr/bin/google-chrome',
	].find((r) => r && existsSync(r));
	const perfil = mkdtempSync(join(tmpdir(), 'navegador-'));
	const proceso = spawn(ruta, ['--headless=new', '--remote-debugging-port=9333', `--user-data-dir=${perfil}`, '--hide-scrollbars', 'about:blank']);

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

	return {
		tamano: (width, height) => cdp('Emulation.setDeviceMetricsOverride', { width, height, deviceScaleFactor: 1, mobile: width < 600 }),
		js: (expression) => cdp('Runtime.evaluate', { expression, awaitPromise: true }),
		transparente: () => cdp('Emulation.setDefaultBackgroundColorOverride', { color: { r: 0, g: 0, b: 0, a: 0 } }),
		// Sin animaciones, para que las capturas no salgan a medias.
		sinMovimiento: () => cdp('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-reduced-motion', value: 'reduce' }] }),
		cargar: async (url, ms = 800) => {
			await cdp('Page.navigate', { url });
			await espera(ms);
		},
		foto: async (formato = 'png') => {
			await espera(700);
			const opciones = formato === 'png' ? { format: 'png' } : { format: formato, quality: 90 };
			return Buffer.from((await cdp('Page.captureScreenshot', opciones)).data, 'base64');
		},
		cerrar: async () => {
			ws.close();
			proceso.kill();
			await espera(1500);
			rmSync(perfil, { recursive: true, force: true, maxRetries: 5, retryDelay: 500 });
		},
	};
}
