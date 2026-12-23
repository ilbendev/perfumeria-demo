// Dibuja los productos inventados y la portada en scripts/imagenes. Uso: node scripts/generar-imagenes.mjs
import { writeFileSync } from 'node:fs';
import { abrirNavegador } from './navegador.mjs';

const serif = "'Palatino Linotype', Palatino, Georgia, serif";

// Degradado que da volumen cilíndrico: bordes oscuros y un reflejo lateral.
const volumen = (id, claro, medio, oscuro) => `<linearGradient id="${id}" x1="0" x2="1">
	<stop offset="0" stop-color="${oscuro}"/><stop offset=".18" stop-color="${claro}"/><stop offset=".45" stop-color="${medio}"/>
	<stop offset=".82" stop-color="${medio}"/><stop offset="1" stop-color="${oscuro}"/></linearGradient>`;

const oro = volumen('oro', '#fff0c4', '#c79a4b', '#7a5720');
const negro = volumen('negro', '#6a5f70', '#2a2030', '#0d0a11');

const tapa = (x, y, w, h, tipo = 'oro') =>
	`<rect x="${x}" y="${y}" width="${w}" height="${h}" rx="10" fill="url(#${tipo})"/>
	<rect x="${x + 6}" y="${y + 6}" width="${w - 12}" height="5" rx="2" fill="#fff" opacity=".35"/>`;
const cuello = (x, y, w) => `<rect x="${x}" y="${y}" width="${w}" height="46" fill="url(#oro)"/>
	<rect x="${x - 8}" y="${y + 34}" width="${w + 16}" height="16" rx="6" fill="url(#oro)"/>`;

const etiqueta = (cx, cy, nombre, tipo) => {
	const lineas = nombre.split('|');
	const alto = 96 + lineas.length * 46;
	const y = cy - alto / 2;
	return `<rect x="${cx - 135}" y="${y}" width="270" height="${alto}" rx="4" fill="#fdf9f2" opacity=".96"/>
	<rect x="${cx - 123}" y="${y + 12}" width="246" height="${alto - 24}" fill="none" stroke="#c79a4b" stroke-width="1.5"/>
	${lineas.map((l, i) => `<text x="${cx}" y="${y + 58 + i * 44}" font-family="${serif}" font-size="38" text-anchor="middle" fill="#2b1f33">${l}</text>`).join('')}
	<text x="${cx}" y="${y + alto - 34}" font-family="Segoe UI, sans-serif" font-size="15" letter-spacing="3" text-anchor="middle" fill="#7b6a58">${tipo}</text>`;
};

// Cuerpo de cristal con líquido de color, brillos y borde.
const cristal = (forma, c) => `<g>
	<clipPath id="c">${forma}</clipPath>
	<g fill="url(#liquido)">${forma}</g>
	<g clip-path="url(#c)">
		<rect x="0" y="0" width="1000" height="430" fill="#fff" opacity=".42"/>
		<rect x="0" y="426" width="1000" height="7" fill="#fff" opacity=".55"/>
		<rect x="${c}" y="300" width="34" height="640" rx="17" fill="#fff" opacity=".38"/>
		<rect x="${c + 48}" y="300" width="9" height="640" rx="4" fill="#fff" opacity=".3"/>
		<rect x="0" y="815" width="1000" height="140" fill="#000" opacity=".12"/>
	</g>
	<g fill="none" stroke="#fff" stroke-opacity=".75" stroke-width="5">${forma}</g>
</g>`;

const formas = {
	cuadrado: (n, t) => tapa(415, 180, 170, 140) + cuello(455, 320, 90) + cristal('<rect x="290" y="365" width="420" height="495" rx="34"/>', 320) + etiqueta(500, 630, n, t),
	esfera: (n, t) => `<circle cx="500" cy="232" r="74" fill="url(#oro)"/><circle cx="476" cy="206" r="20" fill="#fff" opacity=".5"/>` + cuello(455, 305, 90) + cristal('<circle cx="500" cy="605" r="260"/>', 295) + etiqueta(500, 625, n, t),
	columna: (n, t) => tapa(425, 120, 150, 170, 'negro') + cuello(458, 288, 84) + cristal('<rect x="345" y="330" width="310" height="530" rx="70"/>', 375) + etiqueta(500, 610, n, t),
	faceta: (n, t) => tapa(420, 185, 160, 130, 'negro') + cuello(455, 315, 90) + cristal('<polygon points="380,360 620,360 735,480 735,750 620,860 380,860 265,750 265,480"/>', 300) + etiqueta(500, 615, n, t),
	arco: (n, t) => tapa(435, 140, 130, 150) + cuello(460, 288, 80) + cristal('<path d="M320 860V540a180 210 0 0 1 360 0v320z"/>', 350) + etiqueta(500, 650, n, t),
	disco: (n, t) => tapa(440, 205, 120, 110) + cuello(462, 315, 76) + cristal('<ellipse cx="500" cy="610" rx="300" ry="252"/>', 250) + etiqueta(500, 615, n, t),
	tubo: (n, t) => `<path d="M330 250h340l-45 500H375z" fill="url(#envase)"/><rect x="330" y="232" width="340" height="30" fill="url(#envase)"/>
		<path d="M330 240h340" stroke="#fff" stroke-width="3" opacity=".6"/>` + tapa(385, 748, 230, 112, 'negro') + etiqueta(500, 480, n, t),
	gotero: (n, t) => `<rect x="462" y="150" width="76" height="120" rx="36" fill="url(#negro)"/>` + tapa(430, 250, 140, 90, 'oro') + cristal('<rect x="350" y="340" width="300" height="520" rx="55"/>', 378) + etiqueta(500, 620, n, t),
	bomba: (n, t) => `<rect x="420" y="170" width="185" height="42" rx="14" fill="url(#negro)"/><rect x="482" y="205" width="36" height="90" fill="url(#oro)"/>` + tapa(440, 285, 120, 70, 'negro') + `<rect x="345" y="350" width="310" height="510" rx="60" fill="url(#envase)"/>` + etiqueta(500, 610, n, t),
	estuche: (n, t) => `<rect x="190" y="300" width="370" height="560" rx="14" fill="url(#envase)"/>
		<rect x="190" y="415" width="370" height="22" fill="url(#oro)"/>` + etiqueta(375, 610, n, t) +
		`<g transform="translate(372,244) scale(.72)">` + tapa(415, 180, 170, 140) + cuello(455, 320, 90) + cristal('<rect x="330" y="365" width="340" height="495" rx="80"/>', 360) + `</g>`,
	miniaturas: (n, t) => [190, 345, 500, 655].map((x, i) => `<g>${tapa(x + 42, 300 + (i % 2) * 40, 70, 80)}
		<rect x="${x}" y="${380 + (i % 2) * 40}" width="155" height="${420 - (i % 2) * 40}" rx="48" fill="url(#mini${i})" stroke="#fff" stroke-width="4" stroke-opacity=".7"/>
		<rect x="${x + 24}" y="${420 + (i % 2) * 40}" width="16" height="330" rx="8" fill="#fff" opacity=".4"/></g>`).join('') +
		`<rect x="160" y="690" width="680" height="170" rx="14" fill="url(#envase)"/><rect x="160" y="690" width="680" height="14" fill="url(#oro)"/>
		<text x="500" y="775" font-family="${serif}" font-size="48" text-anchor="middle" fill="#fdf9f2">${n.replace('|', ' ')}</text>
		<text x="500" y="822" font-family="Segoe UI, sans-serif" font-size="17" letter-spacing="4" text-anchor="middle" fill="#fdf9f2">${t}</text>`,
};

// SKU, forma, nombre (| parte la línea), tipo, fondo claro, fondo oscuro, color claro, color, color oscuro.
export const productos = [
	['BP-01', 'arco', 'Salitre|Dorado', 'EAU DE PARFUM', '#fdf0e2', '#e8c4a0', '#ffd9a0', '#e39a45', '#9a5416'],
	['BP-02', 'esfera', 'Marea|Lila', 'EAU DE PARFUM', '#f3edf8', '#c9b6dc', '#e2c8f2', '#9a6cbc', '#54307a'],
	['BP-03', 'disco', 'Coral de|Poniente', 'EAU DE PARFUM', '#fdecea', '#eab3ab', '#ffc2b8', '#dc6a66', '#8c2c3a'],
	['BP-04', 'cuadrado', 'Noche|de Cabo', 'EAU DE TOILETTE', '#e6eef4', '#9db8cb', '#8fc4dc', '#2a6488', '#0c2c48'],
	['BP-05', 'faceta', 'Ámbar|Errante', 'EAU DE PARFUM', '#f4ece3', '#c9ac8c', '#e2a96a', '#94572a', '#43220e'],
	['BP-06', 'columna', 'Bruma|Índigo', 'EAU DE TOILETTE', '#e9ebf6', '#aab2d8', '#aab6f0', '#4652a0', '#1d2258'],
	['BP-07', 'tubo', 'Aloe|Calma', 'CREMA CORPORAL', '#ebf4ec', '#b4d2b8', '#c4e6c8', '#6fa57a', '#35643f'],
	['BP-08', 'gotero', 'Luz de|Salina', 'SÉRUM VITAMINA C', '#fdf3df', '#efd08e', '#ffe29a', '#e8a524', '#99620a'],
	['BP-09', 'bomba', 'Sombra|Clara', 'PROTECTOR SPF 50', '#fbf4e6', '#e6d0a4', '#fff2d0', '#e3bd73', '#a07c36'],
	['BP-10', 'estuche', 'Cofre|Siroco', 'PERFUME Y CREMA', '#f8e9e6', '#d9a49c', '#e9a294', '#9c3f48', '#54182a'],
	['BP-11', 'miniaturas', 'Cuatro Mareas', 'COFRE DE MINIATURAS', '#e7f2f1', '#a5cdca', '#9fd8d2', '#2f7c7c', '#104247'],
	['BP-12', 'columna', 'Nácar|de Orilla', 'EAU DE PARFUM', '#fbf0f3', '#e3bcc8', '#ffe0e8', '#d98ca4', '#94485f'],
];

const defs = (claro, medio, oscuro) => `${oro}${negro}
	${volumen('envase', claro, medio, oscuro)}${volumen('liquido', claro, medio, oscuro)}
	${volumen('mini0', '#ffd9a0', '#e39a45', '#9a5416')}${volumen('mini1', '#e2c8f2', '#9a6cbc', '#54307a')}
	${volumen('mini2', '#8fc4dc', '#2a6488', '#0c2c48')}${volumen('mini3', '#ffc2b8', '#dc6a66', '#8c2c3a')}
	<filter id="difuso" x="-50%" y="-200%" width="200%" height="500%"><feGaussianBlur stdDeviation="16"/></filter>`;

const escena = ([, forma, nombre, tipo, f1, f2, claro, medio, oscuro]) => `<svg xmlns="http://www.w3.org/2000/svg" width="1000" height="1000" viewBox="0 0 1000 1000">
	<defs>${defs(claro, medio, oscuro)}
	<radialGradient id="fondo" cx=".35" cy=".3" r=".85"><stop offset="0" stop-color="${f1}"/><stop offset="1" stop-color="${f2}"/></radialGradient></defs>
	<rect width="1000" height="1000" fill="url(#fondo)"/>
	<path d="M-50 160L420 -50H600L-50 420Z" fill="#fff" opacity=".22"/>
	<rect y="862" width="1000" height="138" fill="${oscuro}" opacity=".13"/>
	<ellipse cx="520" cy="866" rx="290" ry="24" fill="#1a1020" opacity=".38" filter="url(#difuso)"/>
	${formas[forma](nombre, tipo)}
</svg>`;

// Portada: tres frascos sobre fondo oscuro, con hueco a la izquierda para el texto.
const portada = () => {
	const frasco = (sku, x, y, escala) => {
		const p = productos.find((d) => d[0] === sku);
		return `<svg x="${x}" y="${y}" width="${1000 * escala}" height="${1000 * escala}" viewBox="0 0 1000 1000" overflow="visible">
			<defs>${defs(p[6], p[7], p[8])}</defs>
			<ellipse cx="500" cy="866" rx="290" ry="26" fill="#000" opacity=".55" filter="url(#difuso)"/>${formas[p[1]](p[2], p[3])}</svg>`;
	};
	// Cada frasco va en su propio documento para que sus degradados no se mezclen.
	const capa = (sku, x, y, lado) => `<img style="position:absolute;left:${x}px;top:${y}px;width:${lado}px" src="data:image/svg+xml;base64,${Buffer.from(
		`<svg xmlns="http://www.w3.org/2000/svg" width="${lado}" height="${lado}">${frasco(sku, 0, 0, lado / 1000)}</svg>`
	).toString('base64')}">`;
	return `<div style="position:relative;width:1600px;height:700px;overflow:hidden;background:radial-gradient(circle at 72% 35%,#6d3f66,#2b1f33 55%,#150f1c)">
		${capa('BP-04', 640, 70, 560)}${capa('BP-02', 1090, 70, 560)}${capa('BP-01', 830, 20, 700)}</div>`;
};

const nav = await abrirNavegador();
const pintar = async (html, ancho, alto, archivo) => {
	await nav.tamano(ancho, alto);
	await nav.cargar('data:text/html;charset=utf-8;base64,' + Buffer.from(`<meta charset="utf-8"><body style="margin:0">${html}`).toString('base64'));
	writeFileSync(`${archivo === 'portada' ? 'wp-content/themes/perfumeria/img' : 'scripts/imagenes'}/${archivo}.jpg`, await nav.foto('jpeg'));
	console.log('Imagen', archivo);
};
for (const p of productos) {
	await pintar(escena(p), 1000, 1000, p[0].toLowerCase());
}
await pintar(portada(), 1600, 700, 'portada');
await nav.cerrar();
