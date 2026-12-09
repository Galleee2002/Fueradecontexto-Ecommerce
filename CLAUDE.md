# Fueradecontextooo-Ecommerce

E-commerce de prendas personalizadas con estampas de la marca "Fuera de contexto" (fueradecontexto.com.ar). Lo opera la mamá de Gael. Responder siempre en español latinoamericano, de forma breve y precisa.

## Reglas de trabajo

* No hacer commit ni push: los hace Gael. Avisar desde dónde hacerlos al terminar.
* Evitar la sobreingeniería. Proponer lo mínimo que resuelva el problema.
* Planificar antes de codear y entender un error antes de resolverlo.
* Nunca pegar ni versionar claves. Las credenciales van solo en `.env` (fuera del repo).

## Stack (decidido)

* Backend: Laravel, con Eloquent como ORM. Arquitectura: Inertia.js con React en un solo proyecto.
* Frontend: React + TypeScript.
* Gestor de paquetes: pnpm (no npm). Instalar con `pnpm install`, compilar con `pnpm build`, desarrollo con `pnpm dev`.
* Validaciones: Zod. Estado del configurador y carrito: Zustand. Formularios (checkout y ABM): React Hook Form con zodResolver.
* Base de datos: Neon (PostgreSQL).
* Storage de imágenes subidas por clientes: Cloudflare R2 (driver S3 de Laravel), mientras se mantenga la capa gratuita.
* Pagos: Mercado Pago, Checkout Pro (redirección). Pago total anticipado. Backend B6: `POST /checkout`, `POST /checkout/{public_token}/reintentar`, `POST /webhooks/mercadopago` (firma `x-signature` obligatoria), retornos `GET /checkout/aprobado|pendiente|error`. Sin `MERCADOPAGO_ACCESS_TOKEN` el checkout responde 503. Variables: `MERCADOPAGO_ACCESS_TOKEN`, `MERCADOPAGO_WEBHOOK_SECRET`, `ORDER_ALERT_EMAIL` (aviso `needs_review`).
* Envíos: API de Correo Argentino (B5 pendiente). Fuente de verdad de la API: `docs/apiMiCorreo.pdf`. Código postal de origen: 1416. Hasta B5: `SHIPPING_DRIVER=fake` usa tarifa fija (`SHIPPING_FAKE_PRICE`); `unavailable` falla si no hay envío gratis.
* Hosting y presupuesto: sin definir (el dominio hoy está en Vercel).

## Alcance del MVP

1. Catálogo con variantes de prenda, talle y color, y stock.
2. Configurador con estampa, tamaño, ubicación y vista previa de la prenda (funcionalidad central).
3. Carrito y checkout con Mercado Pago.
4. Cotización de envío con Correo Argentino.
5. Panel de administración básico (ABM de productos, stock y pedidos).

Segunda etapa: notificaciones por WhatsApp y reportes.

## Productos

* Personalizables: remeras, buzos (cuello redondo y con capucha) y gorras (dos tipos: trucker y gabardina).
* Cubrecalzados: no se personalizan, precio único.
* Talles: S, M, L, XL, XXL, XXXL. Colores: muchos, se definen más adelante.
* Envío (`products.weight_grams`, `width_cm` × `height_cm`): gorras 15 g y 10×10 cm; remeras 30 g y 15×20 cm; buzos 90 g y 30×20 cm. Ambas gorras comparten peso/medida.

## Precios (pueden cambiar: no deben quedar fijos en el código)

* Base: remeras desde $20.000, buzos cuello redondo desde $32.000, buzos con capucha desde $35.000, cubrecalzado $20.000.
* Gorra trucker: $8.000 sin estampa (base), $15.000 con estampa.
* Gorra gabardina: $17.000 sin estampa (base), $21.000 con estampa.
* Recargo por estampa sobre el precio base (remeras/buzos y tamaños generales): 10 cm +$3.000, 20×30 +$6.000, 30×40 +$9.000, 40×50 +$12.000, manga 35×10 +$3.000. Las gorras usan `product_types.print_flat_surcharge` (trucker +$7.000, gabardina +$4.000) una vez si hay estampa/s.
* Envío gratis desde $50.000. Sin compra mínima.
* Estos montos son referencia: el código los lee de `product_types.base_price`, `product_types.print_flat_surcharge`, `print_sizes.surcharge` y `settings.shipping_free_from`. El checkout no acepta precios del cliente (`PricingService` / `CheckoutRequest`).

## Reglas del configurador

* Tamaños de estampa: 10 cm, 20×30, 30×40 y 40×50. En mangas: hasta 35×10 cm (largo × ancho).
* 40×50 no se permite en el frente, solo en el dorso.
* En las mangas el límite es 35 cm de largo y 10 cm de ancho (reemplaza la regla provisoria de “solo 10 cm”).
* La ubicación es una zona de lista cerrada (frente centro, pecho izquierdo o derecho, espalda centro, mangas izquierda o derecha), obligatoria. No es variante: no afecta stock. Además, el cliente puede describir la ubicación en un texto libre opcional, con el texto de ayuda "Describí con precisión dónde te gustaría la estampa/s, no es obligatorio pero nos ayuda para una mejor experiencia de compra".
* Varias estampas por prenda: sin límite numérico en ninguna prenda personalizable.
* Imagen del cliente: PNG con fondo transparente, hasta 10 MB. La resolución mínima la calcula el servidor a 150 dpi según el tamaño de estampa. El archivo se guarda en R2 y vence a las 24 h si no entra en un pedido.
* La vista previa superpone la estampa sobre la prenda en la ubicación elegida, escalada a su tamaño real.

## Stock

* Se controla por prenda + talle + color (ejemplo: 20 remeras rojas talle S, 20 talle M).
* La estampa no descuenta stock.
* Producto agotado: se muestra como sin stock y se avisará cuando vuelva.

## Pedidos y postventa

* Estados: pendiente de pago → pago recibido → en producción → enviado → entregado. También cancelado (sin pago en 24 h o falla al crear la preferencia de MP).
* Las transiciones viven en `OrderStatus` / `OrderStatusService`. El admin solo avanza `paid → in_production → shipped → delivered`.
* Cada cambio de estado encola un email al cliente (`OrderStatusChanged`). WhatsApp queda para la segunda etapa.
* Aviso de reposición: `POST /avisos-stock` guarda el email; al volver stock de 0 a >0 se envía el mail y se borra el registro.
* Entrega estimada: días según la cotización de Correo Argentino, a domicilio o a sucursal.
* Sin factura electrónica por ahora.
* Devoluciones solo por error de estampado o desperfecto de la prenda. En el MVP se anotan como `internal_note` del pedido (sin estado propio).
* Compras mayoristas: el cliente contacta directamente a la dueña del negocio.

## Diseño

* Solo tema claro. El oscuro se usa en el footer y en algunos textos.
* Paleta base: accent `#FF2D9B`, `#16181C` y `#EDEDED` (fondos y textos).
* Colores de estado a validar: success `#22C55E`, warning `#F5B82E`, danger `#FF4D4F`.
* El design system se define más adelante.

## Pendientes

* Servicio y credenciales de Correo Argentino.
* Credenciales de Mercado Pago en `.env` (flujo B6 listo; la cuenta ya existe).
* Hosting y presupuesto.
* Colores de estado y colores de las variantes de prenda.
