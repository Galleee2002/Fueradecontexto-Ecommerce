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
| F1 Base visual | 🔄 | `app.css` solo tiene `@import "tailwindcss"`. Faltan tokens `@theme`, `layouts/AppLayout.tsx`, `layouts/AdminLayout.tsx`. Types base en `resources/js/types/`. |
| F2 Catálogo | 🔄 | Backend listo. Stubs `Catalog/Index.tsx` y `Catalog/Show.tsx`. Falta UI real (selectors, sin stock, aviso). |
| F3 Configurador | ⬜ | Sin store, schema ni preview. |
| F4 Carrito | ⬜ | Sin store. |
| F5 Checkout | ⬜ | Sin formulario. |
| F6 Admin | ⬜ | Sin páginas. |
| F7 Info | ⬜ | Sin páginas. |

Existente: `resources/js/app.tsx`, `resources/js/pages/Home.tsx`, stubs de catálogo y types.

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

La resolución mínima es sin importar la orientación. El front la muestra como ayuda; el servidor es la autoridad.

### 2.4 Reglas de estampas (servidor, B3 ✅, sin endpoint público)
- Remera y buzos: varias estampas. Gorra: máximo 1. Cubrecalzado: ninguna (`customizable = false`).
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
Todas las páginas de cliente reciben un bloque `shared` con:
```ts
type SharedProps = {
  auth: { user: { id: number; is_admin: boolean } | null };
  printZones: { code: PrintZone; side: 'front' | 'back' | 'sleeve' }[];
  printSizes: { code: string; surcharge: number; widthCm: number; heightCm: number; minPx: [number, number]; allowed: { front: boolean; back: boolean; sleeve: boolean } }[];
  shippingFreeFrom: number; // settings.shipping_free_from
};
```
`minPx` se calcula en el servidor con `PrintSize::minPixels(config('configurador.min_dpi'))`.

### 2.7 Catálogo (F2, backend ✅; UI 🔄)
- `GET /catalogo` → `Catalog/Index`: `{ types: [{ code, name, fromPrice, products: [{ id, name, description }] }] }`. `fromPrice` = `product_types.base_price`. Sin productos activos: "Próximamente".
- `GET /catalogo/{product}` → `Catalog/Show`: `{ product: { id, name, description, typeCode, customizable, allowsMultiplePrints, widthCm }, variants: [{ id, size, color, stock }] }`. Solo `active`. `widthCm` = columna o provisorio por tipo en `config/configurador.php`.
- Las variantes llegan completas. Cambiar talle o color no hace peticiones.

### 2.8 Aviso de reposición (F2, PENDIENTE: tabla `stock_alerts` y B7)
`POST /avisos-stock` con `{ email, product_variant_id }`. 201 con mensaje. Si ya existe el par, responde igual sin duplicar. 422 si el email es inválido.

### 2.9 Envíos (F5, PENDIENTE: B5)
`POST /envios/cotizar` con `{ postal_code }` (alfanumérico, máx. 8). Respuesta: opciones `domicilio` y `sucursal` con `{ method, price, min_days: 4, max_days: 7 }`. `sucursal` incluye `branches: [{ id, name, address }]`. 422 por CP inválido. 503 con "No pudimos calcular el envío. Intentá de nuevo en unos minutos." si el proveedor no responde en 5 s.

### 2.10 Carrito y precios (F4, F5; B4 ✅ servicio, sin endpoint)
B4 no expone HTTP. `PricingService` cotiza en el servidor; el front del carrito (F4) sigue con totales solo informativos.
Checkout (B6) recibe por ítem `{ variant_id, quantity (1–20), prints: [{ zone, print_size_code, design_image_id, placement }] }` más datos del cliente y método de envío. Respuesta: `{ checkout_url, public_token }`.
Si el body trae `price`, `unit_price`, `subtotal`, `shipping_cost` o `total` (o los mismos bajo `items.*`): 422.

### 2.11 Checkout y retorno (F5, PENDIENTE: B6)
- `POST /checkout` → 201 `{ checkout_url, public_token }`. 422 por campo. 502 si falla Mercado Pago (el carrito no se toca).
- `GET /checkout/aprobado|pendiente|error?token=...`: el backend lee el estado real del pedido por `public_token`. Nunca confiar en los parámetros de la URL de MP.
- Estados visibles: `pending_payment`, `paid` (con `needs_review` posible), `cancelled`.

### 2.12 Admin (F6, PENDIENTE: B8 y B7)
- Login y `/admin/*` detrás del middleware `admin` (403 para no admin, redirect al login sin sesión).
- Productos y variantes: `resource` anidado. Stock: `PATCH` con valor final.
- Pedidos: listado paginado (10–50), detalle, `PATCH /admin/pedidos/{order}/estado`. El selector muestra solo `allowedTransitions` que devuelve el servidor.
- Errores 422 por campo.

### 2.13 Información (F7)
Sin backend. `Info/Envios.tsx`, `Info/Devoluciones.tsx`, `Info/Mayoristas.tsx`. Linkeadas desde el footer. Textos según CLAUDE.md.

## 3. Estado de backend por pantalla

| Pantalla / feature | Endpoint o prop | Backend |
|---|---|---|
| Layout y tokens (F1) | Ninguno | Listo |
| Subida de estampa (F3) | `POST /diseños/imagenes` | ✅ código, tests con disco falso y prueba manual contra R2 |
| Props compartidas (F3, F5) | `shared` (2.6) | ✅ |
| Catálogo (F2) | `GET /catalogo`, `GET /catalogo/{product}` | ✅ stubs Inertia; falta UI F2 |
| Aviso de stock (F2) | `POST /avisos-stock` | ⬜ depende de B7 |
| Validación de estampas (F3) | Ninguno público. `PrintValidator` se usa en el checkout (B6) | ✅ tests. Sin endpoint público |
| Carrito (F4) | Ninguno; `PricingService` sin HTTP | ✅ B4 servicio listo; F4 sigue informativo hasta checkout (B6) |
| Cotización de envío (F5) | `POST /envios/cotizar` | ⬜ depende de B5 |
| Checkout (F5) | `POST /checkout`, retornos | ⬜ depende de B6 |
| Admin (F6) | rutas `/admin/*` | ⬜ depende de B7 y B8 |
| Info (F7) | Ninguno | Listo |

## 4. Bloqueos y decisiones abiertas

- **F3 necesita decidir:** ¿hay endpoint para validar las estampas antes del checkout? B3 no lo agrega. `PrintValidator` ya cubre las reglas y se usa en el checkout (B6). Si F3 lo necesita, la opción mínima es `POST /diseños/validar`. Hasta decidir, F3 puede usar la subida real (2.5) y props shared (2.6).
- **Medidas de la prenda** (`widthCm` en `products`): nullable. Fallback: `config/configurador.php` → `provisional_garment_width_cm`.
- **F2 aviso de stock** espera B7.
- **B5, B6 y B8** esperan credenciales o su propio hito. Mercado Pago usa credenciales de prueba. `users.is_admin` ya existe (default false).

## 5. Orden de trabajo para frontend

1. F1: tokens, `AppLayout`. Types base ya existen en `resources/js/types/`.
2. F2 UI sobre stubs de catálogo y props `shared` (sin el formulario de aviso).
3. F3 prototipo con props reales 2.2–2.6. Conectar la subida real con 2.5.
4. F4 carrito (sin backend de precios; solo cantidades y totales informativos).
5. F5, F6 y F7 cuando su backend esté ✅ en la sección 3.

## 6. Criterios de cierre (del ROADMAP)

- F1: sin hex directo; revisado en 375 y 1280 px.
- F2: cambiar variante sin peticiones; variante agotada sin paso al configurador.
- F3: Zod con los mismos casos que B3; preview a escala (10 cm = 10 cm de prenda).
- F4: persiste al recargar; localStorage corrupto arranca vacío.
- F5: no se paga sin campos válidos, cotización y emails iguales; carrito vacío tras pago aprobado.
- F6: sin `is_admin` no se accede; selector solo transiciones válidas.
- F7: enlazadas desde el footer.
