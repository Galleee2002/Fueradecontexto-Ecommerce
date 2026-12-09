# FRONTEND.md: contrato backend ↔ frontend

Fuente de alcance: [ROADMAP.md](ROADMAP.md) y [CLAUDE.md](CLAUDE.md). Si difieren, manda CLAUDE.md.

## Regla para agentes de frontend

1. **No escribir UI que consuma un endpoint o prop que no exista.** Antes de tocar una pantalla, verificar en la sección 3 que su backend esté ✅.
2. Si falta backend, hacer solo lo que no depende de él (layout, tokens, componentes con datos mock tipados según la sección 2). Anotar el bloqueo en la sección 4.
3. No duplicar reglas del servidor (zonas, tamaños permitidos, precios, mínimos de píxeles) como constantes en el front. Llegan por props de Inertia.
4. Estados de color, tokens y textos: ver CLAUDE.md. Sin hex directo en componentes: usar tokens de `resources/css/app.css`.
5. Mobile first (375 px), luego 1280 px.
6. No hacer commit ni push. Lo hace Gael.

## 1. Estado de frontend

| Hito | Estado | Archivos clave |
|---|---|---|
| F1 Base visual | 🔄 | Tokens `@theme` en `app.css`. Faltan `layouts/AppLayout.tsx`, `layouts/AdminLayout.tsx`. Types base en `resources/js/types/`. |
| F2 Catálogo | 🔄 | Backend listo. Stubs `Catalog/Index.tsx` y `Catalog/Show.tsx`. Falta UI real (selectors, sin stock, aviso). |
| F3 Configurador | ⬜ | Sin store, schema ni preview. |
| F4 Carrito | ⬜ | Sin store. |
| F5 Checkout | ⬜ | Sin formulario. |
| F6 Admin | ⬜ | Sin páginas. |
| F7 Info | ⬜ | Sin páginas. |

Existente: `resources/js/app.tsx`, `resources/js/pages/Home.tsx`, stubs `Catalog/Index` y `Catalog/Show`, types (`shared`, `catalog`), rutas `/catalogo`.

## 2. Contratos

### 2.1 Tokens (F1, provisorios)
`accent #FF2D9B`, `ink #16181C`, `paper #EDEDED`, `success #22C55E`, `warning #F5B82E`, `danger #FF4D4F`.
Tema claro: fondo `paper`, texto `ink`. Footer: fondo `ink`, texto `paper`.

### 2.2 Zonas de estampa (lista cerrada, constante del backend `App\Enums\PrintZone`)
`front_center`, `front_left_chest`, `front_right_chest` (side `front`), `back_center` (side `back`), `sleeve_left`, `sleeve_right` (side `sleeve`).

### 2.3 Tamaños de estampa (datos en `print_sizes`, recibidos por props)
| code | recargo | cm | Frente | Dorso | Manga | Mín. px (150 dpi) |
|---|---|---|---|---|---|---|
| `10cm` | 3000 | 10×10 | sí | sí | sí | 591×591 |
| `20x30` | 6000 | 20×30 | sí | sí | no | 1181×1772 |
| `30x40` | 9000 | 30×40 | sí | sí | no | 1772×2362 |
| `40x50` | 12000 | 40×50 | no | sí | no | 2362×2953 |
| `35x10` | 3000 | 10×35 | no | no | sí | 591×2067 |

La resolución mínima es sin importar la orientación. El front la muestra como ayuda; el servidor es la autoridad.

### 2.4 Reglas de estampas (servidor, B3 ✅, sin endpoint público)
- Personalizables: varias estampas sin tope. Cubrecalzado: ninguna (`customizable = false`). Gorras: precio con/sin estampa vía `print_flat_surcharge` (no suman recargo por tamaño).
- Una zona no se repite dentro del mismo ítem.
- `placement` opcional, 0 a 120 caracteres, sin `<` ni `>`. Vacío se envía como `null`.
- Imagen: PNG con canal alfa, hasta 10 MB, lado ≤ 10 000 px, total ≤ 16 Mpx.

### 2.5 Subida de imagen (existe)
`POST /diseños/imagenes`, multipart campo `file`, con header `X-XSRF-TOKEN` (cookie `XSRF-TOKEN`). Throttle 20/min.
- 201: `{ "id": "uuid", "url": "https://...", "width_px": 2400, "height_px": 2400 }`
- 422: `{ "message": "...", "errors": { "file": ["..."] } }`
- 419: falta CSRF. 429: throttle.
- Expira en 24 h si no se usa en un pedido.

### 2.6 Props de Inertia compartidas (✅)
`HandleInertiaRequests` + `SharedCatalogData`. Van al root de las page props (tipo `SharedProps` en `resources/js/types/shared.ts`), no bajo una clave `shared`:
```ts
type SharedProps = {
  auth: { user: { id: number; is_admin: boolean } | null };
  printZones: { code: PrintZoneCode; side: 'front' | 'back' | 'sleeve' }[];
  printSizes: { code: string; surcharge: number; widthCm: number; heightCm: number; minPx: [number, number]; allowed: { front: boolean; back: boolean; sleeve: boolean } }[];
  shippingFreeFrom: number; // settings.shipping_free_from
};
```
`minPx` se calcula en el servidor con `PrintSize::minPixels(config('configurador.min_dpi'))`.

### 2.7 Catálogo (F2, backend ✅; UI 🔄)
- `GET /catalogo` → `Catalog/Index`: `{ types: [{ code, name, fromPrice, products: [{ id, name, description }] }] }`. `fromPrice` = `product_types.base_price`. Sin productos activos: "Próximamente".
- `GET /catalogo/{product}` → `Catalog/Show`: `{ product: { id, name, description, typeCode, customizable, allowsMultiplePrints, widthCm }, variants: [{ id, size, color, stock }] }`. Solo `active`. `widthCm` = columna o provisorio por tipo en `config/configurador.php`.
- Las variantes llegan completas. Cambiar talle o color no hace peticiones.

### 2.8 Aviso de reposición (F2 UI pendiente; backend B7 ✅)
`POST /avisos-stock` con `{ email, product_variant_id }`. Throttle 10/min. CSRF como el resto de rutas web.
- 201: `{ "message": "Te avisamos cuando vuelva el stock." }` (también si el par ya existía; no duplica).
- 422: email inválido o variante inexistente (`errors` por campo).

### 2.9 Envíos (F5, PENDIENTE: B5)
`POST /envios/cotizar` con `{ postal_code }` (alfanumérico, máx. 8). Respuesta: opciones `domicilio` y `sucursal` con `{ method, price, min_days: 4, max_days: 7 }`. `sucursal` incluye `branches: [{ id, name, address }]`. 422 por CP inválido. 503 con "No pudimos calcular el envío. Intentá de nuevo en unos minutos." si el proveedor no responde en 5 s.

### 2.10 Carrito y precios (F4, F5; B4 ✅ servicio, sin endpoint)
B4 no expone HTTP. `PricingService` cotiza en el servidor; el front del carrito (F4) sigue con totales solo informativos.
Si el body de checkout trae `price`, `unit_price`, `subtotal`, `shipping_cost` o `total` (o los mismos bajo `items.*`): 422.

### 2.11 Checkout y retorno (F5 UI ⬜; backend B6 ✅)
- `POST /checkout` (CSRF + throttle 10/min). Body:
  - `items[]`: `{ variant_id, quantity (1–20), prints: [{ zone, print_size_code, design_image_id, placement }] }` (`placement` null si vacío).
  - Contacto: `first_name`, `last_name`, `email`, `email_confirmation`, `phone`.
  - `shipping`: `{ postal_code, method: domicilio|sucursal, … }`. Domicilio exige `province`, `city`, `street`, `street_number` (`apartment`/`notes` opcionales). Sucursal exige `branch_id`, `branch_name`.
  - `accepted_policies: true`.
- 201 `{ checkout_url, public_token }`. Redirigir con `Inertia.location(checkout_url)`.
- 422 por campo. 502 si falla la preferencia de MP (el carrito no se toca; el pedido queda `cancelled`). 503 si MP no está configurado (sin pedido).
- `POST /checkout/{public_token}/reintentar`: misma 201/502/503 para un pedido `pending_payment` (pago rechazado o vuelta atrás).
- `GET /checkout/aprobado|pendiente|error?token=...` → stubs `Checkout/Approved|Pending|Error`. Props: `{ order: { publicToken, status, needsReview, total, email } }`. El backend lee el estado real; nunca confiar en params de MP. Token inexistente: 404.
- Estados visibles: `pending_payment`, `paid` (con `needs_review` posible), `cancelled`.

### 2.12 Admin (F6 ⬜ UI; backend login/productos/stock/ajustes/pedidos ✅)
- Sin sesión en `/admin/*` (salvo login): redirect a `/admin/login` (302). Usuario autenticado sin `is_admin`: 403.
- Login: `GET /admin/login` → `Admin/Login`. `POST /admin/login` `{ email, password }` (throttle 5/min). Error: 422 en `email` («Esas credenciales no coinciden.»). `POST /admin/logout`.
- Productos: `GET/POST /admin/productos`, `GET/PUT/DELETE /admin/productos/{product}` (sin `show`). Index: `{ products` (paginado, `data[]`: `id`, `name`, `typeName`, `active`, `stockTotal`), `perPage` }`. Form: `{ product` nullable (`id`, `name`, `description`, `active`, `productTypeId`, `weightGrams`, `widthCm`, `heightCm`), `variants` (`id`, `size`, `color`, `stock`), `productTypes` (`id`, `code`, `name`) }`. `per_page` 10–50 (default 15); fuera de rango: 422.
- Variantes: `POST/PUT/DELETE /admin/productos/{product}/variantes[/{variant}]` (scope). Stock: `PATCH .../variantes/{variant}/stock` con `{ stock }` (entero ≥ 0). De 0 a >0 dispara aviso de reposición (B7).
- Ajustes: `GET/PUT /admin/ajustes`. Props: `{ shippingFreeFrom, productTypes: [{ id, code, name, basePrice }], printSizes: [{ id, code, surcharge }] }`. El PUT manda el conjunto completo.
- Pedidos (stubs `Admin/Orders/Index` y `Show`; F6 arma la UI):
  - `GET /admin/pedidos` → `{ orders` (paginado, `data[]`: `id`, `publicToken`, `status`, `statusLabel`, `customerName`, `email`, `total`, `createdAt`, `needsReview`), `perPage` }`.
  - `GET /admin/pedidos/{order}` → `{ order: { …contacto y envío, items[].prints, internalNote, needsReview, allowedTransitions: [{ status, label }] } }`. Cada estampa: `{ id, zone, side, placement, printSizeCode, designImageId, url, widthPx, heightPx }`. `url` es la URL pública del PNG en R2 (`DesignImage::url()`); el admin la abre para estampar. `widthPx` y `heightPx` son los de la imagen guardada. El selector de estado solo muestra `allowedTransitions` (nunca la lista completa). El admin no marca `paid` ni `cancelled`.
  - `PATCH /admin/pedidos/{order}/estado` con `{ status }`. Inválido: 422 en `status`.
  - `PATCH /admin/pedidos/{order}/nota` con `{ internal_note }` (nullable, máx. 2000). No cambia el estado.
- Errores 422 por campo. Stubs Inertia en `Admin/*`; F6 reemplaza la UI.

### 2.13 Información (F7)
Sin backend. `Info/Envios.tsx`, `Info/Devoluciones.tsx`, `Info/Mayoristas.tsx`. Linkeadas desde el footer. Textos según CLAUDE.md.

## 3. Estado de backend por pantalla

| Pantalla / feature | Endpoint o prop | Backend |
|---|---|---|
| Layout y tokens (F1) | Ninguno | Listo |
| Subida de estampa (F3) | `POST /diseños/imagenes` | ✅ código, tests con disco falso y prueba manual contra R2 |
| Props compartidas (F3, F5) | page props 2.6 (`auth`, `printZones`, `printSizes`, `shippingFreeFrom`) | ✅ |
| Catálogo (F2) | `GET /catalogo`, `GET /catalogo/{product}` | ✅ stubs Inertia; falta UI F2 |
| Aviso de stock (F2) | `POST /avisos-stock` | ✅ backend; UI F2 pendiente |
| Validación de estampas (F3) | Ninguno público. `PrintValidator` se usa en el checkout (B6) | ✅ tests. Sin endpoint público |
| Carrito (F4) | Ninguno; `PricingService` sin HTTP | ✅ B4 servicio listo; F4 sigue informativo hasta checkout (B6) |
| Cotización de envío (F5) | `POST /envios/cotizar` | ⬜ depende de B5 |
| Checkout (F5) | `POST /checkout`, reintento, retornos | ✅ backend B6; falta UI F5 |
| Admin login / productos / stock / ajustes (F6) | `/admin/login`, `/admin/productos`, stock, `/admin/ajustes` | ✅ stubs; UI F6 pendiente |
| Admin pedidos (F6) | `/admin/pedidos*` | ✅ backend + stubs; UI F6 pendiente |
| Info (F7) | Ninguno | Listo |

## 4. Bloqueos y decisiones abiertas

- **F3 necesita decidir:** ¿hay endpoint para validar las estampas antes del checkout? B3 no lo agrega. `PrintValidator` ya cubre las reglas y se usa en el checkout (B6). Si F3 lo necesita, la opción mínima es `POST /diseños/validar`. Hasta decidir, F3 puede usar la subida real (2.5) y props shared (2.6).
- **Medidas de la prenda** (`widthCm` en `products`): nullable. Fallback: `config/configurador.php` → `provisional_garment_width_cm`.
- **F2 aviso de stock:** backend listo; falta el formulario en la UI.
- **B5** espera Correo Argentino (o seguir con `SHIPPING_DRIVER=fake` en local). **B6** backend listo; falta `MERCADOPAGO_*` reales para probar Checkout Pro de punta a punta.
- **B8** listo en login, productos, stock, ajustes y pedidos (máquina B7). UI en F6.

## 5. Orden de trabajo para frontend

1. F1: tokens, `AppLayout`. Types base ya existen en `resources/js/types/`.
2. F2 UI sobre stubs de catálogo y props `shared` (incluye formulario de aviso 2.8).
3. F3 prototipo con props reales 2.2–2.6. Conectar la subida real con 2.5.
4. F4 carrito (sin backend de precios; solo cantidades y totales informativos).
5. F5 cuando B5/B6 estén ✅. F6 (productos + pedidos) y F7 cuando corresponda.

## 6. Criterios de cierre (del ROADMAP)

- F1: sin hex directo; revisado en 375 y 1280 px.
- F2: cambiar variante sin peticiones; variante agotada sin paso al configurador.
- F3: Zod con los mismos casos que B3; preview a escala (10 cm = 10 cm de prenda).
- F4: persiste al recargar; localStorage corrupto arranca vacío.
- F5: no se paga sin campos válidos, cotización y emails iguales; carrito vacío tras pago aprobado.
- F6: sin `is_admin` no se accede; selector solo transiciones válidas.
- F7: enlazadas desde el footer.
