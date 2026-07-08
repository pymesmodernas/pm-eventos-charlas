# Eventos & Charlas — Plugin de WordPress

Plugin a medida para gestionar charlas empresariales, asesorías personalizadas 1 a 1 y otros eventos: registro, página de archivo, inscripciones (gratuitas o pagadas vía WooCommerce), correos de confirmación personalizables y dashboard administrativo.

## Instalación
1. Sube la carpeta `eventos-charlas` a `/wp-content/plugins/`.
2. Actívalo desde **Plugins** en el escritorio de WordPress.
3. (Opcional) Instala y activa **WooCommerce** si vas a vender entradas en línea.
4. Ve a **Eventos → Ajustes** para configurar el remitente de correos y el color del diseño.

## Crear un evento
Ve a **Eventos → Añadir evento** y completa:
- Título, descripción (editor de texto) y foto de portada (imagen destacada).
- **Detalles del evento**: fecha, hora de inicio/fin, capacidad, modalidad (presencial/online), lugar o enlace virtual.
- **Precio e inscripciones**: precio (0 = gratis) y si deseas vender la entrada con WooCommerce (redirige al checkout) o gestionar el pago manualmente.
- **Mensaje de confirmación**: texto que recibirá cada asistente por correo, con placeholders `{nombre}`, `{evento}`, `{fecha}`, `{hora}`, `{lugar}`, `{enlace_virtual}`, `{recomendaciones}`.
- **Recomendaciones**: requisitos o indicaciones previas que se muestran en la página del evento.

## Mostrar los eventos en el sitio
Inserta en cualquier página:
```
[eventos_archivo]
```
Muestra pestañas de **Próximos / En curso / Pasados** con tarjetas de evento. Cada evento tiene su propia página (generada automáticamente) con diseño propio y el botón de reserva — nunca se ve como una página de producto de WooCommerce.

Para insertar solo el formulario de reserva de un evento puntual en otro lugar:
```
[evento_registro id="123"]
```

## Flujo de reserva
- **Evento gratuito**: el visitante llena nombre, teléfono y correo → queda confirmado al instante → recibe el correo de confirmación.
- **Evento pago con WooCommerce activado**: se reserva el cupo temporalmente → se agrega un producto oculto al carrito → se redirige al checkout → al completarse el pago, la inscripción pasa a "confirmado" y se envía el correo. Si el pago no se completa en 30 minutos, el cupo se libera automáticamente.
- **Evento pago sin WooCommerce**: la reserva queda "pendiente" para que el equipo la gestione manualmente (transferencia, efectivo, etc.).

## Dashboard administrativo
- **Eventos → Dashboard**: resumen general y tabla con estado, fecha/hora, lugar, cupos ocupados/disponibles, precio y recomendaciones de cada evento.
- **Eventos → Inscripciones**: listado filtrable de todos los asistentes, con exportación a CSV.
- **Eventos → Ajustes**: remitente de correos, color de marca y notificaciones al administrador.

## Notas técnicas
- Los productos de WooCommerce creados para vender entradas se ocultan del catálogo/tienda; solo existen para procesar el pago.
- Las inscripciones se almacenan en una tabla propia (`wp_ec_inscripciones`), no como comentarios ni pedidos, para reportes rápidos y precisos de cupos.
- Un cron horario libera automáticamente reservas pagadas que quedaron abandonadas en el checkout.
