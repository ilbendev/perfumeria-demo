-- Pedidos ficticios para las capturas. Vacía las tablas antes de insertarlos.
TRUNCATE TABLE wp_pw_pedidos;
TRUNCATE TABLE wp_pw_pedido_lineas;
INSERT INTO wp_pw_pedidos (id, creado, nombre, telefono, total, notas, estado) VALUES
(1, '2026-12-20 10:15:00', 'Marta Demo', '34600000001', 45.00, 'Envuelto para regalo', 'confirmado'),
(2, '2026-12-21 18:40:00', 'Carlos Prueba', '34600000002', 90.75, '', 'pendiente'),
(3, '2026-12-22 12:05:00', 'Elena Muestra', '34600000003', 29.90, 'Recojo el sábado', 'cancelado');
INSERT INTO wp_pw_pedido_lineas (pedido_id, producto_id, producto, cantidad, precio) VALUES
(1, 0, 'Cofre Siroco', 1, 45.00),
(2, 0, 'Noche de Cabo 100 ml', 2, 36.00),
(2, 0, 'Sérum Luz de Salina 30 ml', 1, 18.75),
(3, 0, 'Coral de Poniente 50 ml', 1, 29.90);
