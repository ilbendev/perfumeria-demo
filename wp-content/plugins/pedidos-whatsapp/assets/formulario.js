/** Valida el formulario y envía el pedido sin recargar la página. */
document.querySelectorAll('.pw-pedido').forEach((bloque) => {
	const formulario = bloque.querySelector('.pw-formulario');
	if (!formulario) {
		return;
	}
	const resultado = bloque.querySelector('.pw-resultado');
	const boton = formulario.querySelector('button[type="submit"]');
	const telefono = formulario.elements.telefono;

	telefono.addEventListener('input', () => {
		const cifras = telefono.value.replace(/\D/g, '');
		const valido = cifras.length >= 9 && cifras.length <= 15;
		telefono.setCustomValidity(valido ? '' : 'Escribe un teléfono de al menos 9 cifras.');
	});

	const mostrar = (mensaje, enlace, error) => {
		resultado.replaceChildren();
		resultado.classList.toggle('pw-error', error);
		const parrafo = document.createElement('p');
		parrafo.textContent = mensaje;
		resultado.append(parrafo);
		if (enlace) {
			const a = document.createElement('a');
			a.href = enlace;
			a.target = '_blank';
			a.rel = 'noopener';
			a.className = 'button';
			a.textContent = 'Enviar por WhatsApp';
			resultado.append(a);
		}
		resultado.scrollIntoView({ behavior: 'smooth', block: 'center' });
	};

	formulario.addEventListener('submit', async (evento) => {
		evento.preventDefault();
		boton.disabled = true;
		try {
			const respuesta = await fetch(window.pwDatos.url, {
				method: 'POST',
				body: new FormData(formulario),
				credentials: 'same-origin',
			});
			const json = await respuesta.json();
			mostrar(json.data.mensaje, json.data.enlace, !json.success);
			if (json.success) {
				bloque.querySelector('.pw-columnas').remove();
				document.dispatchEvent(new CustomEvent('pw:carrito-cambiado'));
			}
		} catch {
			mostrar('No se ha podido conectar. Inténtalo de nuevo.', '', true);
		} finally {
			boton.disabled = false;
		}
	});
});
