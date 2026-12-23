-- Pedidos ficticios para las capturas. Vacía la tabla antes de insertarlos.
TRUNCATE TABLE wp_pw_pedidos;
INSERT INTO wp_pw_pedidos (creado, nombre, telefono, producto_id, producto, cantidad, total, notas, estado) VALUES
('2026-12-20 10:15:00', 'Marta Demo', '34600000001', 0, 'Cofre Siroco', 1, 45.00, 'Envuelto para regalo', 'confirmado'),
('2026-12-21 18:40:00', 'Carlos Prueba', '34600000002', 0, 'Noche de Cabo 100 ml', 2, 72.00, '', 'pendiente'),
('2026-12-22 12:05:00', 'Elena Muestra', '34600000003', 0, 'Coral de Poniente 50 ml', 1, 29.90, 'Recojo el sábado', 'cancelado');
