# Roadmap: Fuera de contexto

Hoja de ruta del MVP del e-commerce de prendas personalizadas. Se divide en **backend** (Laravel) y **frontend** (Inertia + React + TypeScript).

Cada hito tiene tres partes:
- **Objetivo:** qué resuelve.
- **Especificación técnica y comportamiento esperado:** cómo se implementa y cómo responde en casos normales y de error.
- **Cumplimiento:** criterios verificables. El hito está terminado cuando se cumplen todos.

Fuente de verdad del alcance: [CLAUDE.md](CLAUDE.md). Si este documento y CLAUDE.md difieren, manda CLAUDE.md. Lo marcado como **(propuesta)** es una decisión técnica que se puede revisar.

**Estado:** ✅ Hecho · 🔄 En curso · ⬜ Pendiente

---

## 1. Alcance del MVP

| # | Funcionalidad MVP | Backend | Frontend |
|---|---|---|---|
| 1 | Catálogo con variantes, talle, color y stock | B2 | F2 |
| 2 | Configurador con estampa, tamaño, ubicación y vista previa | B3 | F3 |
| 3 | Carrito y checkout con Mercado Pago | B4, B6 | F4, F5 |
| 4 | Cotización de envío con Correo Argentino | B5, B5b | F5 |
| 5 | Panel de administración básico | B8 | F6 |
| Transversal | Pedidos y postventa | B7 | F6, F7 |
| Base | Entorno y base visual | B1 | F1 |

Fuera del MVP (segunda etapa): notificaciones por WhatsApp y reportes. Ver la sección 9.

---

## 2. Estado actual

- **Base del proyecto:** Laravel 13 con Inertia (servidor y adaptador de React), React + TypeScript y Tailwind 4 conectados con Vite. Página de prueba `Home`.
- **Dependencias del stack instaladas:** Zod, Zustand, React Hook Form con `@hookform/resolvers`, SDK de Mercado Pago y driver S3 para Cloudflare R2.
- **Base de datos:** Neon (PostgreSQL 18). Conexión verificada. Migraciones: `users` (con `is_admin`), `cache`, `jobs`, `product_types`, `products`, `product_variants`, `print_sizes` (con `width_cm` y `height_cm`), `design_images`, `settings`, `orders`, `order_items`, `order_item_prints` y `stock_alerts`.
- **Host de Neon:** `DB_HOST` apunta al host directo, no al pooler. El pooler falla con migraciones (SQLSTATE 25P02).
- **Caché, sesiones y colas:** en la base de datos (`CACHE_STORE`, `SESSION_DRIVER` y `QUEUE_CONNECTION` valen `database`). Ver sección 8.
- **Inertia compartido:** `HandleInertiaRequests` expone `auth`, `printZones`, `printSizes` y `shippingFreeFrom` (vía `SharedCatalogData`). Types en `resources/js/types/`.
- **Catálogo HTTP:** `GET /catalogo` y `GET /catalogo/{product}` (`CatalogController`) con stubs Inertia `Catalog/Index` y `Catalog/Show`. Falta la UI real de F2. `POST /avisos-stock` listo (B7).
- **Pedidos (B7):** `OrderStatus` + `OrderStatusService`, mail `OrderStatusChanged`, comando `orders:cancel-unpaid` (horario). Admin: listado, detalle, `PATCH .../estado` y `PATCH .../nota` con stubs Inertia.
- **Checkout / Mercado Pago (B6):** `POST /checkout`, `POST /checkout/{public_token}/reintentar`, webhook `POST /webhooks/mercadopago`, retornos Inertia. Código listo con gateway real + fake en tests. Falta cargar `MERCADOPAGO_*` reales. Hasta B5, `SHIPPING_DRIVER=fake` cotiza tarifa fija.
- **Admin (B8 parcial):** login por email y contraseña, middleware `admin`, CRUD de productos/variantes, stock (`VariantBackInStock` → mail B7), ajustes y pedidos (máquina de estados B7). Comando `php artisan admin:create`.
- **Tests:** `php artisan test` pasa (137/137) con `APP_KEY` definida y `pnpm build` ejecutado. Usa SQLite en memoria, definido en `phpunit.xml`.

---

## 3. Modelo de datos (propuesta)

Base de referencia para B2 a B8. Los nombres se pueden ajustar al implementar.

| Tabla | Contenido clave |
|---|---|
| `product_types` | Tipos de prenda: `code` (`remera`, `buzo_redondo`, `buzo_capucha`, `gorra_trucker`, `gorra_gabardina`, `cubrecalzado`), `base_price`, `customizable`, `allows_multiple_prints`, `print_flat_surcharge` (nullable; gorras usan recargo fijo con/sin estampa). |
| `products` | Modelo comercial (ej. "Remera clásica"): `product_type_id`, nombre, descripción, `active`, `weight_grams`, medidas en cm (nullable hasta tenerlas). |
| `product_variants` | Talle + color: `product_id`, `size`, `color`, `stock` (entero ≥ 0). |
| `print_sizes` | Tamaños de estampa: `code` (`10cm`, `20x30`, `30x40`, `40x50`, `35x10`), `surcharge`, `allowed_front`, `allowed_back`, `allowed_sleeve`. |
| `design_images` | Imágenes subidas por el cliente: `id` (UUID), `path` en R2, `width_px`, `height_px`, `expires_at` (nulo cuando se usa en un pedido). |
| `orders` | `public_token` (UUID), `status`, `subtotal`, `shipping_cost`, `total`, datos de contacto (`first_name`, `last_name`, `email`, `phone`), `shipping_method`, dirección (`postal_code`, `province`, `city`, `street`, `street_number`, `apartment` y `notes` nullable) o sucursal elegida (`branch_id`, `branch_name`), `mp_payment_id` (único), `needs_review` (booleano), `internal_note` (nullable, devoluciones y notas del admin). |
| `order_items` | Copia de la compra: `product_variant_id`, nombre, talle, color, `unit_price`, `quantity`. |
| `order_item_prints` | Estampas de cada ítem: `order_item_id`, `print_size_id`, `design_image_id`, `zone` (obligatoria, lista cerrada: `front_center`, `front_left_chest`, `front_right_chest`, `back_center`, `sleeve_left`, `sleeve_right`; decisión cerrada con la dueña), `side` (`front`, `back`, `sleeve`, derivado de `zone`), `placement` (texto opcional, hasta 120 caracteres). La zona no es variante: no entra en stock. |
| `stock_alerts` | Avisos de reposición: `email`, `product_variant_id`, con restricción única por par. Se borran al enviarse. |
| `settings` | Parámetros editables: `key`, `value`. Ej.: `shipping_free_from` = 50000. |
| `users` (campo nuevo) | `is_admin` booleano, por defecto `false`. |

**Convenciones:**
- Montos en pesos enteros (ARS, sin decimales). No usar `float`.
- Toda operación sobre stock o estado de pedido ocurre dentro de una transacción.
- Los pedidos se identifican ante el cliente por `public_token`, nunca por el id numérico.
- Compra sin cuenta: `orders` no referencia usuarios. Todos los datos necesarios para despachar se guardan en el pedido.
- Precios, recargos y umbrales salen de la base o de `settings`. No hay constantes de precio en el código.

---

## 4. Backend (Laravel)

### B1. Entorno y base de datos: ✅
**Objetivo:** dejar el proyecto listo para desarrollar sobre PostgreSQL (Neon).

**Especificación técnica:**
- `DB_CONNECTION=pgsql` y `DB_SSLMODE=require`. Las credenciales viven solo en `.env`, que está ignorado por git.
- `.env.example` tiene las claves sensibles vacías. Los valores de los drivers son los de Laravel (`database`, `null`).
- Migraciones: `php artisan migrate`, con `DB_HOST` apuntando al host directo.

**Comportamiento esperado:**
- Si `.env` no tiene credenciales válidas, `migrate` falla con error de conexión. No hay respaldo en SQLite fuera de los tests.

**Cumplimiento:**
- [x] Las migraciones corren sin errores contra Neon.
- [x] Credenciales solo en `.env`. `.env.example` sin secretos.
- [x] `php artisan test` pasa.

### B2. Catálogo, variantes y stock: ✅
**Objetivo:** modelar prendas, talles, colores y stock.

**Especificación técnica:**
- Modelos Eloquent: `ProductType`, `Product`, `ProductVariant`, `PrintSize`.
- Seeder con los cinco tipos de prenda, los cuatro tamaños de estampa con su recargo y productos de prueba.
- Cubrecalzado: `customizable = false`, precio único, sin estampas.
- Gorra: precio base provisorio en el seeder hasta definirlo.
- Stock: `product_variants.stock` con `CHECK (stock >= 0)` en la migración y validación `min:0` en el request.

**Comportamiento esperado:**
- Una variante con stock 0 figura como "sin stock" en el catálogo y en el admin.
- Cuando el stock pasa de 0 a mayor que 0, se dispara el envío de avisos de `stock_alerts` (B7).
- Una estampa nunca modifica `stock`.

**Cumplimiento:**
- [x] Los cinco tipos y los cuatro tamaños se cargan con el seeder.
- [x] No hay precios ni recargos como constantes en el código.
- [x] El stock negativo se rechaza en la base y en la validación.

El test de que agregar estampas no cambia el stock quedó cerrado en B3.

### B3. Configurador: estampas e imágenes: ✅
**Objetivo:** validar la personalización en el servidor y guardar las imágenes del cliente.

**Especificación técnica:**
- Tamaños permitidos por zona (`zone`). Las reglas viven en `print_sizes.allowed_*` (sección 8); acá se listan como referencia:
  - **Frente** (`front_center`, `front_left_chest`, `front_right_chest`): 10 cm, 20×30 y 30×40. No se permite 40×50.
  - **Dorso** (`back_center`): todos los tamaños.
  - **Mangas** (`sleeve_left`, `sleeve_right`): solo 10 cm, hasta definir qué tamaños se consideran grandes (ver sección 6).
- Varias estampas por prenda en todos los personalizables (`allows_multiple_prints`). Cubrecalzado: ninguna.
- Imagen: `image/png` con canal alfa, es decir, fondo transparente. Resolución mínima por lado (propuesta): `cm ÷ 2,54 × 150` px según el tamaño elegido. Ejemplos: 10 cm → 591 px; 40×50 → 2362 × 2953 px.
- Tamaño máximo de archivo: 10 MB (propuesta).
- Endpoint `POST /diseños/imagenes`: guarda el archivo en R2 (driver S3) y crea un registro en `design_images` con `expires_at = ahora + 24 h`. Al crear el pedido, `expires_at` pasa a nulo. Un job programado borra las imágenes vencidas sin pedido.
- Ubicación: `zone` obligatoria, de la lista cerrada de la sección 3. `placement` opcional, de 0 a 120 caracteres (propuesta), sin HTML. Si viene vacío se guarda como nulo.

**Comportamiento esperado:**
- Respuesta exitosa: `{ id, url, width_px, height_px }`.
- Regla incumplida: 422 con el error del campo, en el formato estándar de Laravel.
- PNG sin alfa o JPG: 422 en `POST /diseños/imagenes`. Una imagen por debajo de la resolución mínima se guarda, y se rechaza al asociarla al tamaño (`PrintValidator`).
- Imagen válida pero el cliente no completa la compra: se borra a las 24 h.

**Cumplimiento:**
- [x] Cada regla de zona, cantidad y tamaño tiene un test de caso válido y otro inválido.
- [x] Un PNG sin alfa y un PNG chico se rechazan.
- [x] La imagen queda en R2 y el registro guarda `path`, `width_px` y `height_px`. El `id` de la fila es el del archivo.
- [x] El job de limpieza borra solo imágenes vencidas y sin pedido (`design-images:prune`, cada hora; scheduler en `routes/console.php`).
- [x] Un test verifica que agregar estampas no cambia el stock.
- [x] Prueba manual contra R2: `POST /diseños/imagenes`, `curl -I` de la URL y `design-images:prune`.

### B4. Precios y totales: ✅
**Objetivo:** que el servidor sea la fuente de verdad del precio.

**Especificación técnica:**
- Servicio `PricingService` con `quote(array $items, ?array $shipping = null): array`. Devuelve `subtotal`, `shipping_cost`, `total` e `items` con `unit_price` y `line_total`.
- Precio unitario = `product_types.base_price` + recargo de estampas. Si `print_flat_surcharge` no es null (gorras), suma ese valor una vez; si no, suma `print_sizes.surcharge` de cada estampa. Reutiliza `PrintValidator`.
- Subtotal = suma de `precio unitario × cantidad` de cada ítem.
- Envío gratis si el subtotal ≥ `settings.shipping_free_from` (seeder: 50.000). Si no, exige `shipping.postal_code` y `shipping.method`, y llama a `ShippingPricer::price`.
- Contrato `ShippingPricer` con binding `UnavailableShippingPricer` hasta B5.
- `CheckoutRequest` valida el carrito (variante, cantidad 1–20, prints). Campos de precio: `prohibited` (422). Sin ruta: `POST /checkout` es B6. La copia en `order_items.unit_price` también es B6.
- Tabla `settings` (`key`, `value`) y seeder con `shipping_free_from`.

**Comportamiento esperado:**
- Un precio o total en el request responde 422. El valor se recalcula siempre en el servidor.
- Si el admin cambia un precio o el umbral, aplica a cotizaciones nuevas. Los pedidos ya creados mantienen su copia (B6).

**Cumplimiento:**
- [x] Test: una prenda con dos estampas suma ambos recargos.
- [x] Test: subtotal ≥ umbral da envío 0 sin llamar al pricer. Subtotal < umbral llama al pricer.
- [x] Test: el request de checkout no acepta campos de precio.

### B5. Envíos con Correo Argentino: ⬜
**Objetivo:** cotizar envíos a domicilio y a sucursal desde el código postal 1416.

**Especificación técnica:**
- Servicio `ShippingService` con `quote(string $postalCode, array $items): array`. Devuelve opciones `{ method, price, min_days, max_days }` para `domicilio` y `sucursal`.
- Peso total = suma de `weight_grams × cantidad`. Para el paquete se usa el mayor volumen de los ítems (propuesta).
- La integración real va detrás de una interfaz `ShippingProvider`. Mientras no haya credenciales, una implementación de prueba devuelve tarifas fijas. Cambiar de una a otra es solo cambiar el binding en el service provider.
- Cotizaciones en caché 10 minutos con `Cache::remember`, con clave `shipping:{cp}:{hash de items}`.
- Endpoint `POST /envios/cotizar` con `postal_code`: alfanumérico de hasta 8 caracteres.
- Cada opción devuelve `{ method, price, min_days, max_days, branches }`. Los días salen de la cotización de Correo Argentino (`deliveryTimeMin`/`deliveryTimeMax`), sin valores fijos.
- La opción `sucursal` incluye la lista de sucursales `{ id, name, address, latitude, longitude }` (de `/agencies`, solo activas con recepción de paquetes). Si no hay sucursales o no se puede determinar la provincia, solo se devuelve `domicilio`. Con CPA la provincia sale de la primera letra; con CP numérico se usa la provincia informada.

**Comportamiento esperado:**
- Código postal inválido: 422.
- Proveedor sin respuesta en 5 segundos: 503 con mensaje "No pudimos calcular el envío. Intentá de nuevo en unos minutos."
- Con subtotal ≥ 50.000, `shipping_cost = 0`. La cotización igual se muestra para informar la opción.
- Sin cotización válida no se crea el pedido.

**Cumplimiento:**
- [ ] La cotización devuelve domicilio y sucursal con los días según la cotización de Correo Argentino.
- [ ] Tests de código postal inválido, timeout y envío gratis.
- [ ] Con credenciales reales, una cotización desde 1416 responde.

**Bloqueado por:** credenciales de Correo Argentino, y peso y medidas por prenda.

### B5b. Importación y seguimiento de envíos: 🔄
**Objetivo:** cargar los pedidos pagados en MiCorreo y consultar su seguimiento.

**Especificación técnica:**
- `MiCorreoClient::importShipment()` (`POST /shipping/import`) y `tracking()` (`/shipping/tracking`, GET con cuerpo JSON; confirmar con Correo).
- `ShipmentImporter` arma el body (`extOrderId` = `public_token`, destinatario, tipo de entrega, sucursal o domicilio, paquete y valor declarado).
- Valor declarado según `MICORREO_DECLARED_VALUE_MODE`: `order` (subtotal del pedido, sin envío) o `garment` (precio base actual de las prendas × cantidad, sin recargos de estampa).
- Comando `php artisan shipping:import {order}` (id o `public_token`), solo con `MICORREO_IMPORT_ENABLED=true`.

**Comportamiento esperado:**
- Rechaza pedidos `pending_payment` y `cancelled`. No cambia estados ni toca el webhook.
- Un pedido ya importado devuelve "Este pedido ya fue importado en Correo Argentino."

**Cumplimiento:**
- [x] Tests con `Http::fake` de body (domicilio y sucursal), valor declarado, duplicado, tracking y comando.
- [ ] Etiqueta y cancelación: pendientes de confirmar con Correo.
- [ ] Conectar la importación al pago aprobado (B6/B7) cuando lo confirme la dueña.

### B6. Pagos con Mercado Pago: 🔄
**Objetivo:** cobrar el pedido completo por adelantado con Checkout Pro.

**Especificación técnica:**
- `POST /checkout` (throttle 10/min):
  1. Valida el carrito con B3/B4 y los datos del cliente con `CheckoutRequest` (mismas reglas que F5). Envío: usa `ShippingPricer` (hasta B5, `SHIPPING_DRIVER=fake` → `FakeShippingPricer`).
  2. Sin `MERCADOPAGO_ACCESS_TOKEN`: 503 y no crea pedido.
  3. Dentro de una transacción crea `orders` en `pending_payment`, con `order_items` y `order_item_prints`. Marca `design_images.expires_at = null` (rechaza imágenes ya reclamadas).
  4. Crea la preferencia de Checkout Pro vía `MercadoPagoGateway` (`external_reference = public_token`, `unit_price` del servidor, `notification_url = /webhooks/mercadopago`, `back_urls` a los retornos).
  5. Responde 201 `{ checkout_url, public_token }`.
- Si falla la preferencia: el pedido pasa a `cancelled` (`OrderStatusService`) y responde 502.
- `POST /checkout/{public_token}/reintentar`: solo `pending_payment`; nueva preferencia del mismo pedido (sin duplicar filas).
- `POST /webhooks/mercadopago` (sin CSRF): firma `x-signature` obligatoria (`MERCADOPAGO_WEBHOOK_SECRET`; vacío → 503). Consulta el pago por API con `data.id`. Procesa con `lockForUpdate()`.
- Retornos: `GET /checkout/aprobado|pendiente|error?token=` (stubs Inertia). Leen el estado real por `public_token`.

**Comportamiento esperado:**
- Pago `approved`: `pending_payment` → `paid`. Se descuenta stock y se guarda `mp_payment_id`.
- Si el stock ya no alcanza al aprobarse: el pedido pasa a `paid` con `needs_review = true` y se avisa a la dueña por email (`ORDER_ALERT_EMAIL`, mailable `OrderNeedsReview`).
- Monto distinto de `orders.total`: sigue `pending_payment`, `needs_review = true`.
- Webhook repetido con el mismo pago: no hace nada y responde 200.
- Pago `rejected`: el pedido sigue en `pending_payment`. Reintento con `POST .../reintentar`.
- Pago `in_process` o `pending`: sin cambios hasta el siguiente webhook.
- Firma inválida: 401 y no se procesa nada.
- Datos del cliente incompletos o inválidos: 422 y no se crea el pedido ni la preferencia.

**Cumplimiento:**
- [x] Test con pago aprobado simulado: el pedido pasa a `paid` y el stock baja una vez.
- [x] Test: el mismo webhook dos veces descuenta stock una sola vez.
- [x] Test: pago rechazado no cambia estado ni stock.
- [x] Test: firma inválida responde 401.

**Pendiente operativo:** cargar `MERCADOPAGO_ACCESS_TOKEN` y `MERCADOPAGO_WEBHOOK_SECRET` (prueba o producción) y probar una preferencia real.

### B7. Pedidos, estados y notificaciones: ✅
**Objetivo:** gestionar el ciclo del pedido y avisar al cliente.

**Especificación técnica:**
- Estados y transiciones válidas:
  - `pending_payment` → `paid` (pago aprobado) o `cancelled` (sin pago en 24 h, o error al crear la preferencia).
  - `paid` → `in_production` → `shipped` → `delivered`.
- Las transiciones viven en un único lugar: un enum `OrderStatus` con `canTransitionTo()`. Ningún controlador cambia el estado directamente (`OrderStatusService`).
- Cada cambio de estado encola el `Mailable` `OrderStatusChanged` (`QUEUE_CONNECTION=database`, 3 intentos).
- Aviso de reposición: `POST /avisos-stock`; listener de `VariantBackInStock` encola `NotifyStockBackInStock`, que envía el email y borra `stock_alerts`.
- Comando `orders:cancel-unpaid` (horario): cancela `pending_payment` con más de 24 h.
- Devoluciones: `internal_note` en el pedido (sin estado propio).
- Admin: `GET /admin/pedidos`, detalle, `PATCH .../estado` (solo transiciones del panel) y `PATCH .../nota`. Stubs Inertia; UI en F6. Crear el pedido al pagar es B6.

**Comportamiento esperado:**
- Transición inválida (por ejemplo `shipped` → `paid`): excepción de dominio. En el admin responde 422.
- Si el email falla, el cambio de estado se mantiene y el job reintenta 3 veces.
- Si el cliente anota el mismo email dos veces para una variante, queda un solo registro.

**Cumplimiento:**
- [x] Test de cada transición válida y de una inválida por estado.
- [x] Cambiar el precio de un producto no modifica `order_items` existentes.
- [x] Cada cambio de estado encola un email (`Mail::fake()`).
- [x] Al volver a stock, el aviso se envía una vez y los registros se borran.

### B8. Administración (acceso y operaciones): 🔄
**Objetivo:** permitir a la dueña gestionar productos, stock y pedidos.

**Especificación técnica:**
- Campo `users.is_admin` (migración aplicada, default `false`). El primer admin se crea con `php artisan admin:create` (email y contraseña, sin registro público ni recupero de clave).
- Middleware `admin`: responde 403 a usuarios autenticados que no son admin. Sin sesión, redirige a `/admin/login`.
- Login por sesión (`SESSION_DRIVER=database`) con email y contraseña.
- Rutas bajo `/admin` listas: productos con variantes anidadas (`resource`), stock (`PATCH .../stock`) y ajustes (`GET/PUT /admin/ajustes` de `shipping_free_from`, `product_types.base_price` y `print_sizes.surcharge`).
- Pedidos (`GET /admin/pedidos`, detalle, `PATCH .../estado`, `PATCH .../nota`): usan `OrderStatus` / `OrderStatusService` (B7). El admin no copia la máquina de estados.
- Las validaciones van en Form Requests. Los precios los sigue calculando `PricingService` (B4). El stock dispara `VariantBackInStock`; el mail lo encola B7.

**Comportamiento esperado:**
- Edición de stock: `PATCH` con el valor final. Si pasa de 0 a más de 0, dispara `VariantBackInStock` (B7 envía los mails).
- Cambio de estado: solo transiciones válidas de B7. El admin no puede saltear estados.
- Un producto con filas en `order_items` no se borra: `DELETE` lo deja `active = false`.

**Cumplimiento:**
- [x] Un visitante sin sesión es redirigido al login. Un cliente autenticado recibe 403 en `/admin`.
- [x] Subir stock de 0 a más de 0 dispara `VariantBackInStock` (B7 envía el mail).
- [x] Un cambio de estado inválido se rechaza desde la API del admin.

---

## 5. Frontend (Inertia + React + TypeScript)

### F1. Base visual y layout: 🔄
**Objetivo:** tener el layout y los tokens de diseño de la marca.

**Especificación técnica:**
- Tokens en `resources/css/app.css` con `@theme`:
  - `--color-accent: #FF2D9B`
  - `--color-ink: #16181C`
  - `--color-paper: #EDEDED`
  - `--color-success: #22C55E`, `--color-warning: #F5B82E`, `--color-danger: #FF4D4F` (provisorios hasta validar).
- Layouts en `resources/js/layouts/`: `AppLayout.tsx` (header, contenido y footer) y `AdminLayout.tsx`.
- Páginas en `resources/js/pages/`, con la convención de Inertia (`Catalog/Index.tsx`).
- Tipos de props compartidos en `resources/js/types/` (`shared.ts`, `catalog.ts`, `index.ts`): ya existen.
- Mobile first: se diseña para 375 px y se escala con los breakpoints por defecto de Tailwind.

**Comportamiento esperado:**
- Tema claro: fondo `paper`, texto `ink`.
- Footer con fondo `ink` y texto `paper`.
- `accent` para botones y elementos destacados. Texto largo siempre en `ink`, por contraste.

**Cumplimiento:**
- [ ] Ningún componente usa hex directo. Todos usan tokens.
- [ ] El layout se revisa en 375 px y en 1280 px.
- [ ] Los colores de estado tienen su uso definido, aunque sea provisorio.

### F2. Catálogo: 🔄
**Objetivo:** mostrar productos con variantes de talle y color.

**Especificación técnica:**
- Backend listo: `CatalogController` + rutas `GET /catalogo` y `GET /catalogo/{product}` (solo `active`). `fromPrice` = `product_types.base_price`. `widthCm` = columna del producto o fallback `config/configurador.php` → `provisional_garment_width_cm`.
- Stubs Inertia: `Catalog/Index.tsx` y `Catalog/Show.tsx` (listado mínimo; falta UI real).
- UI pendiente: selector de talle y color (`VariantSelector`) con estado local. El stock llega en las props de cada variante. Cambiar de variante no hace peticiones.
- Aviso de reposición: formulario con React Hook Form y Zod (`email`, `product_variant_id`) que envía a `POST /avisos-stock` (backend B7 listo; UI pendiente).

**Comportamiento esperado:**
- Variante sin stock: botón de compra deshabilitado, leyenda "Sin stock" y formulario de aviso visible.
- Aviso enviado: mensaje de confirmación. Si el email ya estaba anotado, el mensaje es el mismo y no duplica.
- Sin productos activos: mensaje "Próximamente".

**Cumplimiento:**
- [x] Rutas y props de catálogo con tests (`CatalogPagesTest`). Stubs renderizan Index/Show.
- [ ] Cambiar talle o color actualiza el stock sin recargar la página.
- [ ] Una variante agotada no permite pasar al configurador.
- [ ] El email se valida en el cliente con Zod y en el servidor con Form Request.

### F3. Configurador con vista previa: ⬜
**Objetivo:** que el cliente diseñe su prenda y vea el resultado antes de comprar. Es la funcionalidad central del MVP.

**Especificación técnica:**
- Store Zustand en `resources/js/stores/design.ts`:
  - `productId`, `variantId`.
  - `prints: Print[]`, donde `Print = { id, printSize, zone, side, placement, designImageId, imageUrl, widthPx, heightPx }`.
- Schema Zod en `resources/js/schemas/design.ts`. Las reglas por zona y tamaño no se copian en el front: llegan desde el servidor como props de Inertia (sección 8) y el schema se arma con esos datos. El servidor vuelve a validar al guardar.
- Subida de imagen: al seleccionarla se envía a `POST /diseños/imagenes` (B3). El store guarda `designImageId` y `url`, no el archivo.
- `DesignPreview.tsx` superpone la imagen sobre la foto de la prenda. Escala: `px_por_cm = ancho_prenda_px ÷ ancho_prenda_cm`. El `ancho_prenda_cm` viene del producto. Hasta tener las medidas, se usa un valor provisorio por tipo.
- El precio mostrado usa la misma fórmula que B4, solo como referencia.

**Comportamiento esperado:**
- Las opciones no permitidas (por ejemplo 40×50 en el frente) aparecen deshabilitadas con el motivo visible.
- Imagen por debajo de la resolución mínima o sin fondo transparente: error antes de subirla. Las dimensiones se leen en el navegador. La transparencia la valida el servidor.
- Cambiar tamaño o ubicación actualiza la vista previa al instante.
- El campo `placement` muestra este texto de ayuda: "Describí con precisión dónde te gustaría la estampa/s, no es obligatorio pero nos ayuda para una mejor experiencia de compra".
- Si la subida falla, la estampa no se agrega y el cliente puede reintentar.

**Cumplimiento:**
- [ ] Tests de Zod con los mismos casos válidos e inválidos que B3.
- [ ] Vista previa a escala: una estampa de 10 cm ocupa 10 cm de la prenda en la proporción definida.
- [ ] Un prototipo con datos de prueba puede avanzar antes de que B3 esté terminado.

### F4. Carrito: ⬜
**Objetivo:** reunir los diseños que el cliente quiere comprar.

**Especificación técnica:**
- Store Zustand en `resources/js/stores/cart.ts` con middleware `persist` (localStorage, clave `fdc-carrito`).
- Cada ítem guarda `variantId`, `quantity` y `prints` con sus `designImageId`. La imagen ya está en R2, por eso no se guarda el archivo ni la URL temporal.
- Los totales del cliente son solo informativos. El checkout los recalcula en el servidor (B4).

**Comportamiento esperado:**
- Cantidad entre 1 y 20.
- Al cargar, si una variante ya no existe o quedó sin stock, el ítem se marca. Esto no bloquea el resto del carrito. El checkout lo impide.
- Carrito vacío: estado vacío con enlace al catálogo.
- Si el localStorage está corrupto, el carrito arranca vacío sin mostrar error.

**Cumplimiento:**
- [ ] Agregar, quitar y cambiar cantidad funciona.
- [ ] El carrito se mantiene al recargar la página.
- [ ] Subtotal, envío ("gratis desde $50.000") y total siguen las reglas de B4.

### F5. Checkout: ⬜
**Objetivo:** completar la compra y pagar con Mercado Pago.

**Especificación técnica:**
- Formulario de compra sin cuenta con React Hook Form y `zodResolver`. Campos obligatorios:
  - **Contacto:** nombre, apellido, email, confirmación de email (debe coincidir) y teléfono.
  - **Envío:** método (`domicilio` o `sucursal`) y código postal.
  - **Si es domicilio:** provincia, localidad, calle y número. Piso/depto y aclaraciones son opcionales.
  - **Si es sucursal:** la sucursal elegida de la lista que devuelve B5.
  - **Políticas:** aceptación de envíos y devoluciones (propuesta).
- Al cambiar el código postal (debounce de 500 ms) se llama a `POST /envios/cotizar` (B5). Los días de entrega se muestran según la cotización.
- Al enviar, `POST /checkout` devuelve la URL de Checkout Pro y el front redirige con `Inertia.location()`.
- `/checkout/aprobado`, `/checkout/pendiente` y `/checkout/error` leen el estado real del pedido usando `public_token`. No confían en los parámetros de la URL de retorno de Mercado Pago.

**Comportamiento esperado:**
- Errores de validación (422) se muestran en cada campo.
- El botón de pagar se habilita solo con todos los campos obligatorios válidos y una cotización de envío.
- Página de aprobado: vacía el carrito. Si el pedido está en `needs_review`, igual muestra la confirmación (la dueña contacta al cliente).
- Error al crear el pedido o la preferencia (502): mensaje de reintento. El carrito no se toca.
- Al volver atrás desde Mercado Pago, el pedido sigue en `pending_payment`. `/checkout/pendiente` lo muestra.

**Cumplimiento:**
- [ ] No se puede pagar sin completar los campos obligatorios, sin cotización de envío o con los emails distintos.
- [ ] El total mostrado coincide con el total del pedido creado.
- [ ] Las tres páginas de retorno muestran el estado leído de la base.
- [ ] Con pago aprobado, el carrito queda vacío.

### F6. Panel de administración (interfaz): ⬜
**Objetivo:** pantallas para gestionar productos, stock y pedidos.

**Especificación técnica:**
- Páginas en `resources/js/pages/Admin/` con `AdminLayout`.
- Tablas con paginación del servidor (10 a 50 filas por página).
- Formularios de producto y variante con React Hook Form y Zod.
- El selector de estado de pedido muestra solo las transiciones que devuelve el servidor (B7), nunca la lista completa.

**Comportamiento esperado:**
- Edición de stock en línea, con confirmación al guardar.
- Errores 422 se muestran en el campo correspondiente.
- Borrar un producto pide confirmación. Si tiene pedidos, la interfaz ofrece desactivarlo.

**Cumplimiento:**
- [ ] El CRUD de productos y variantes funciona desde la interfaz.
- [ ] Un usuario sin `is_admin` no ve ni accede a `/admin`.
- [ ] El selector de estado muestra solo transiciones válidas.

### F7. Páginas informativas: ⬜
**Objetivo:** dar al cliente la información necesaria antes de comprar.

**Especificación técnica:**
- Páginas estáticas `Info/Envios.tsx`, `Info/Devoluciones.tsx` e `Info/Mayoristas.tsx`. El contenido está en el componente, sin backend.
- El footer enlaza a las tres.

**Comportamiento esperado:**
- **Envíos:** entrega estimada según la cotización de Correo Argentino (días hábiles), a domicilio o a sucursal. Envío gratis desde $50.000.
- **Devoluciones:** solo por error de estampado o desperfecto de la prenda.
- **Mayoristas:** contacto directo con la dueña. No hay formulario.

**Cumplimiento:**
- [ ] Las tres páginas están enlazadas desde el footer en todas las vistas de cliente.
- [ ] El texto coincide con las reglas de CLAUDE.md.

---

## 6. Pendientes y decisiones abiertas

Los pendientes no frenan el desarrollo. Se trabaja con valores provisorios y configurables.

| Pendiente | Afecta | Mientras tanto |
|---|---|---|
| Precio base de gorras | B2 | ✅ Trucker $8.000/$15.000; gabardina $17.000/$21.000 (`print_flat_surcharge`) |
| Credenciales de Correo Argentino | B5 | Proveedor de prueba |
| Peso y medidas por prenda | B5, F3 | ✅ Gorras 15 g 10×10; remeras 30 g 15×20; buzos 90 g 30×20 |
| Credenciales de Mercado Pago | B6 | Código listo; falta cargar token/secret reales |
| Colores de estado | F1 | Valores provisorios de CLAUDE.md |
| Colores de variantes de prenda | B2, F2 | Lista editable |
| Tamaño máx. en mangas | B3 | ✅ `35x10` (manga only) + `10cm` |
| Hosting y presupuesto | Despliegue | Desarrollo local |
| Documento (DNI) del destinatario | B5, F5 | No requerido por `/shipping/import` según el manual. Confirmar con Correo si lo exige para la etiqueta. |
| Stock agotado antes de aprobar el pago | B6 | ✅ `needs_review` + `OrderNeedsReview` a `ORDER_ALERT_EMAIL` |
| Límite de estampas por prenda | B3 | ✅ Sin límite en ninguna prenda personalizable |
| Resolución mínima de la imagen | B3 | 150 dpi (propuesta) |

---

## 7. Orden sugerido

1. **F1:** terminar tokens y layout.
2. **F2 UI:** sobre stubs de catálogo y props `shared` (incluye formulario de aviso de stock; backend B7 listo).
3. **F3:** configurador y vista previa (subida B3 y props shared ya disponibles).
4. **F4:** carrito (B4 servicio listo).
5. **B5 y F5:** envíos reales + UI de checkout (B6 backend listo; F5 consume `POST /checkout` y retornos).
6. **F6:** UI del panel (backend B8 + pedidos B7 listos; stubs Inertia).
7. **F7:** páginas informativas y revisión final del MVP.

---

## 8. Decisiones técnicas tomadas

- **Caché, sesiones y colas en la base de datos.** Redis se descartó por ahora: suma un servicio y un paquete sin métricas que lo justifiquen. Se reevalúa si aparecen cuellos de botella medidos o si hace falta rate limiting.
- **Compra sin cuenta.** Se permite comprar sin registrarse. El formulario de datos de contacto y envío es obligatorio: sin datos completos no se crea el pedido, así el pedido siempre tiene la información necesaria para despachar.
- **Almacenamiento de imágenes:** Cloudflare R2 mediante el driver S3 de Laravel.
- **Pagos:** Mercado Pago Checkout Pro, con pago total anticipado. La confirmación llega por webhook, nunca desde el front.
- **ORM:** Eloquent.
- **Zonas de estampa:** la lista de zonas es una constante de código, única y compartida por el backend. Las reglas de tamaño por zona son datos (columnas `allowed_*` de `print_sizes`), y el front las recibe desde el servidor con Inertia. No hay copia de las reglas en el código del front.
- **Precios:** el servidor es la fuente de verdad. `PricingService` calcula montos desde `product_types`, `print_sizes` y `settings`. El cliente no envía precios.
- **Login del admin:** sesión con email y contraseña. Sin registro público ni recupero de clave. El primer admin se crea con `php artisan admin:create`.

---

## 9. Mejoras posteriores (fuera del MVP)

### Backend
- Notificaciones por WhatsApp (segunda etapa).
- Reportes de ventas y stock (segunda etapa).
- Registro de cambios de precio y stock (auditoría).
- Pruebas de integración con Mercado Pago y Correo Argentino en sus entornos de prueba.
- Redis para rate limiting, solo si hay métricas que lo justifiquen (sección 8).

### Frontend y diseño
- Design system formal, con componentes y tokens documentados. Se define más adelante.
- Vista previa más fiel: sombras y textura de la prenda.
- Seguimiento del pedido para el cliente, usando `public_token`.
- Accesibilidad (contraste y navegación por teclado) y SEO básico.
- Estados de carga (skeletons) y animaciones sutiles en el configurador.
- Guardar diseños del cliente para retomarlos más tarde.
