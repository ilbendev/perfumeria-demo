/* Carrito lateral y efectos de la tienda. */
(() => {
	const $ = (s, raiz = document) => raiz.querySelector(s);
	const $$ = (s, raiz = document) => [...raiz.querySelectorAll(s)];
	const calma = matchMedia('(prefers-reduced-motion: reduce)').matches;
	const raton = matchMedia('(pointer: fine)').matches;
	const crear = (etiqueta, props = {}, ...hijos) => {
		const el = Object.assign(document.createElement(etiqueta), props);
		el.append(...hijos);
		return el;
	};

	/* Carrito */
	const cajon = $('.cajon');
	let origen = null;

	const abrir = () => {
		origen = document.activeElement;
		document.body.classList.add('carrito-abierto');
		$('.cerrar', cajon).focus({ preventScroll: true });
	};
	const cerrar = () => {
		document.body.classList.remove('carrito-abierto');
		origen?.focus({ preventScroll: true });
	};

	let temporizador;
	const avisar = (texto) => {
		const aviso = $('.aviso');
		aviso.textContent = texto;
		aviso.classList.add('ver');
		clearTimeout(temporizador);
		temporizador = setTimeout(() => aviso.classList.remove('ver'), 3200);
	};

	const pintar = (datos) => {
		const contador = $('.contador');
		if (contador.textContent !== String(datos.unidades)) {
			contador.textContent = datos.unidades;
			contador.classList.remove('salto');
			void contador.offsetWidth;
			contador.classList.add('salto');
		}
		$('.total', cajon).textContent = datos.total;
		$('.finalizar', cajon).hidden = !datos.unidades;
		const lista = $('ul', cajon);
		lista.replaceChildren(...datos.articulos.map((a) => {
			const boton = (texto, cantidad, etiqueta, clase = '') =>
				crear('button', { type: 'button', textContent: texto, className: clase, ariaLabel: etiqueta, onclick: () => pedir('cantidad', { clave: a.clave, cantidad }) });
			return crear('li', {},
				crear('img', { src: a.imagen, alt: '' }),
				crear('div', {},
					crear('a', { href: a.url, textContent: a.nombre }),
					crear('span', { className: 'cantidad' }, boton('−', a.cantidad - 1, 'Quitar una unidad'), String(a.cantidad), boton('+', a.cantidad + 1, 'Añadir una unidad'))),
				crear('span', { className: 'subtotal' }, crear('strong', { textContent: a.subtotal }), boton('Quitar', 0, 'Quitar ' + a.nombre, 'quitar')));
		}));
		if (!datos.articulos.length) {
			lista.append(crear('li', { className: 'vacio', textContent: 'Tu carrito está vacío.' }));
		}
	};

	async function pedir(operacion, campos = {}) {
		try {
			const respuesta = await fetch(perfumeria.url, {
				method: 'POST',
				credentials: 'same-origin',
				body: new URLSearchParams({ action: 'pw_carrito', nonce: perfumeria.nonce, operacion, ...campos }),
			});
			const json = await respuesta.json();
			if (json.data.articulos) {
				pintar(json.data);
			}
			if (!json.success) {
				avisar(json.data.mensaje);
			}
			return json.success;
		} catch {
			avisar('No se ha podido actualizar el carrito.');
			return false;
		}
	}

	// La foto del producto vuela hasta el carrito.
	const volar = (imagen) => {
		if (calma || !imagen) return;
		const de = imagen.getBoundingClientRect();
		const a = $('.abrir-carrito').getBoundingClientRect();
		const copia = crear('img', { src: imagen.currentSrc || imagen.src, className: 'volando', alt: '' });
		Object.assign(copia.style, { left: de.left + 'px', top: de.top + 'px', width: de.width + 'px' });
		document.body.append(copia);
		copia.animate(
			[{ transform: 'none', opacity: 1 }, { transform: `translate(${a.left - de.left - de.width / 2}px, ${a.top - de.top - de.height / 2}px) scale(.06)`, opacity: 0.4 }],
			{ duration: 750, easing: 'cubic-bezier(.5,-0.2,.3,1)' }
		).onfinish = () => copia.remove();
	};

	const anadir = async (id, cantidad, imagen, boton) => {
		boton.style.pointerEvents = 'none';
		if (await pedir('anadir', { producto_id: id, cantidad })) {
			volar(imagen);
			setTimeout(abrir, calma ? 0 : 650);
		}
		boton.style.pointerEvents = '';
	};

	document.addEventListener('click', (e) => {
		const boton = e.target.closest('[data-anadir]');
		if (boton) {
			e.preventDefault();
			const caja = boton.closest('.tarjeta, .panel-esencia');
			anadir(boton.dataset.anadir, 1, caja && $('img', caja), boton);
		}
		// En el carrito y el pedido se sigue el enlace, para que el resumen no quede desfasado.
		if (e.target.closest('.abrir-carrito') && !$('.pw-columnas, .woocommerce-cart-form')) {
			e.preventDefault();
			pedir('ver');
			abrir();
		}
		if (e.target.closest('.cerrar, .velo')) cerrar();
	});
	$$('[data-compra]').forEach((f) => f.addEventListener('submit', (e) => {
		e.preventDefault();
		anadir(f.dataset.compra, f.elements.quantity.value, $('.ficha figure img'), $('button', f));
	}));
	document.addEventListener('keydown', (e) => e.key === 'Escape' && cerrar());
	document.addEventListener('pw:carrito-cambiado', () => pedir('ver'));
	pedir('ver');
	// La página del carrito cambia sin recargar, y al volver atrás el navegador reutiliza la anterior.
	window.jQuery?.(document.body).on('updated_wc_div wc_cart_emptied', () => pedir('ver'));
	addEventListener('pageshow', (e) => e.persisted && pedir('ver'));

	/* Cabecera y menú */
	const cabecera = $('.cabecera');
	const fijar = () => cabecera.classList.toggle('fija', scrollY > 20);
	addEventListener('scroll', fijar, { passive: true });
	fijar();
	$('.abrir-menu').addEventListener('click', (e) => {
		const abierto = $('.menu').classList.toggle('abierto');
		e.currentTarget.setAttribute('aria-expanded', abierto);
		cabecera.classList.toggle('fija', abierto || scrollY > 20);
	});

	/* Aparición al desplazarse */
	const vigia = new IntersectionObserver((entradas) => entradas.forEach((en) => {
		if (en.isIntersecting) {
			en.target.classList.add('visto');
			vigia.unobserve(en.target);
		}
	}), { threshold: 0.12 });
	$$('.aparece').forEach((el) => vigia.observe(el));

	/* Filtros de la tienda */
	$$('[data-filtro]').forEach((boton) => boton.addEventListener('click', () => {
		$$('[data-filtro]').forEach((b) => b.setAttribute('aria-pressed', b === boton));
		$$('.tarjeta[data-categoria]').forEach((t) => {
			t.hidden = Boolean(boton.dataset.filtro) && t.dataset.categoria !== boton.dataset.filtro;
			t.style.display = t.hidden ? 'none' : '';
			t.classList.add('visto');
		});
	}));

	/* Selector de esencia */
	const pestanas = $$('.pestanas [role="tab"]');
	pestanas.forEach((p) => p.addEventListener('click', () => {
		pestanas.forEach((o) => {
			o.setAttribute('aria-selected', o === p);
			$('#' + o.getAttribute('aria-controls')).hidden = o !== p;
		});
		$('.esencia').style.setProperty('--acento', p.dataset.acento);
	}));
	if (pestanas[0]) $('.esencia').style.setProperty('--acento', pestanas[0].dataset.acento);

	if (calma) return;

	/* Inclinación y luz de las tarjetas */
	if (raton) {
		$$('.tarjeta').forEach((t) => {
			t.addEventListener('pointermove', (e) => {
				const r = t.getBoundingClientRect();
				const x = (e.clientX - r.left) / r.width;
				const y = (e.clientY - r.top) / r.height;
				t.style.setProperty('--rx', (0.5 - y) * 7 + 'deg');
				t.style.setProperty('--ry', (x - 0.5) * 7 + 'deg');
				t.style.setProperty('--mx', x * 100 + '%');
				t.style.setProperty('--my', y * 100 + '%');
			});
			t.addEventListener('pointerleave', () => {
				t.style.setProperty('--rx', '0deg');
				t.style.setProperty('--ry', '0deg');
			});
		});
	}

	/* Portada: profundidad con el ratón y polvo dorado */
	const hero = $('.hero');
	if (!hero) return;
	hero.addEventListener('pointermove', (e) => {
		const x = e.clientX / innerWidth - 0.5;
		const y = e.clientY / innerHeight - 0.5;
		$$('[data-fondo]', hero).forEach((f) => { f.style.translate = `${x * f.dataset.fondo}px ${y * f.dataset.fondo}px`; });
	});

	const lienzo = $('canvas', hero);
	const ctx = lienzo.getContext('2d');
	let motas = [];
	const medir = () => {
		lienzo.width = hero.clientWidth;
		lienzo.height = hero.clientHeight;
		motas = Array.from({ length: Math.min(90, lienzo.width / 14) }, () => ({
			x: Math.random() * lienzo.width, y: Math.random() * lienzo.height,
			r: Math.random() * 1.8 + 0.4, v: Math.random() * 0.35 + 0.08, f: Math.random() * 6.3,
		}));
	};
	let visible = true;
	new IntersectionObserver(([en]) => { visible = en.isIntersecting; }).observe(hero);
	const dibujar = (t) => {
		if (visible) {
			ctx.clearRect(0, 0, lienzo.width, lienzo.height);
			motas.forEach((m) => {
				m.y = m.y < -4 ? lienzo.height + 4 : m.y - m.v;
				ctx.fillStyle = `rgba(242, 217, 166, ${0.25 + 0.55 * Math.abs(Math.sin(t / 900 + m.f))})`;
				ctx.beginPath();
				ctx.arc(m.x + Math.sin(t / 2000 + m.f) * 12, m.y, m.r, 0, 6.3);
				ctx.fill();
			});
		}
		requestAnimationFrame(dibujar);
	};
	addEventListener('resize', medir);
	medir();
	requestAnimationFrame(dibujar);
})();
