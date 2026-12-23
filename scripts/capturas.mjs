// Genera las capturas de docs/capturas con Edge o Chrome. Uso: node scripts/capturas.mjs
import { readFileSync, writeFileSync } from 'node:fs';
import { abrirNavegador } from './navegador.mjs';

const env = Object.fromEntries(
	readFileSync('.env', 'utf8').split('\n').filter((l) => /^[A-Z]/.test(l)).map((l) => l.trim().split('='))
);
const base = `http://localhost:${env.WP_PORT}`;
const nav = await abrirNavegador();
const { js, tamano } = nav;
const espera = (ms) => new Promise((r) => setTimeout(r, ms));
const ir = (ruta) => nav.cargar(base + ruta, 3000);
const foto = async (nombre, ancho = 1280, alto = 900) => {
	await tamano(ancho, alto);
	await espera(800);
	writeFileSync(`docs/capturas/${nombre}.png`, await nav.foto());
	console.log('Captura', nombre);
};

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

await nav.cerrar();
