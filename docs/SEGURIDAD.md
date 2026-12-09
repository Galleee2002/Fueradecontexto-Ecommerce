# Seguridad del backend

Correcciones de la auditoría del backend. Sin CSP a propósito: puede romper Vite/Inertia.

## Cambios aplicados

| # | Qué cambió | Qué podía romper | Cómo se resolvió |
|---|-----------|------------------|------------------|
| 1 | `is_admin` fuera de `#[Fillable]` en `User` | `CreateAdmin`, factories y tests que creaban admins con `create(['is_admin' => true])` (se ignoraba en silencio) | `CreateAdmin` usa `forceFill`. `UserFactory` tiene el state `admin()`. Todos los tests migrados. Test de que `User::create` no persiste `is_admin` |
| 2 | Rate limit de login `throttle:login` por email + IP (5 por minuto) | Login válido bloqueado, o un atacante bloqueando a la dueña desde otra IP | Limiter en `AppServiceProvider`. Tests: 429 tras 5 fallos, otro email no se bloquea, login válido entra |
| 3 | `session.secure` es `true` por defecto en producción | Login admin por HTTP en local | Default según `APP_ENV`: `false` en local. `SESSION_SECURE_COOKIE` lo pisa |
| 4 | `.env.example` con `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=info`, `SESSION_SECURE_COOKIE=true` | Que alguien copie el ejemplo en local y no pueda loguearse por HTTP | El `.env` local no se toca. `phpunit.xml` fija `APP_ENV=testing`. Para local: `APP_ENV=local`, `APP_DEBUG=true`, `SESSION_SECURE_COOKIE=false` |
| 5 | Middleware `SecurityHeaders` (nosniff, DENY, Referrer-Policy, HSTS solo en producción) en el grupo web | Embeber el sitio en iframes. Sin CSP no afecta Vite/Inertia | Registrado en `bootstrap/app.php`. Test de headers |
| 6 | `authorize()` real en `UpdateOrderStatusRequest` y `UpdateOrderNoteRequest` | Nada: ya pasaban por el middleware `admin` | Defensa en profundidad (`is_admin === true`) |
| 7 | Límites: login email/password 255, descripción de producto 5000, precios y recargos hasta 10.000.000, carrito hasta 50 ítems | Cargas legítimas que superen el tope | Topes muy por encima de los valores reales. Tests y seeders no los exceden. No hay carrito en el frontend todavía |
| 8 | `PricingService` solo cotiza variantes de productos activos | Carritos con productos desactivados | Responden 422 «La variante elegida no existe.». Test nuevo |
| 9 | `admin:create` sin `--password` (solo `secret()`) | Scripts que pasaban la clave por opción; la clave quedaba en el historial de shell | Ninguna doc mencionaba `--password`. Tests usan `expectsQuestion` |
| 10 | El chequeo `admin` corre antes del binding de rutas | Un no admin veía 404 o 403 según existiera el ID (filtraba existencia) | `prependToPriorityList(SubstituteBindings::class, EnsureAdmin::class)`. Tests de escrituras: visitante redirige, cliente 403 |

## Variables de entorno de producción

```
APP_ENV=production
APP_DEBUG=false
SESSION_SECURE_COOKIE=true
LOG_LEVEL=info
```

## Pendientes de decisión (Gael)

- Bucket R2 público con URLs permanentes: pasar a URLs firmadas o bucket privado.
- Confirmar que el cron del prune de imágenes corre en producción.
- Doble opt-in en avisos de stock (hoy se puede mandar mail a emails ajenos).
- `trustProxies` cuando se defina el hosting (necesario para HTTPS, IP real y HSTS).
- `password.confirm` en acciones destructivas del admin.
- Mostrar solo `inStock` en vez del stock exacto (cambia el contrato con el frontend).
- No bajar `max_pixels` a 4 MP: rompe el tamaño 40×50 (150 dpi exige unos 7 MP). Se mantiene 16 MP.

## Checklist para B6 (checkout, pedido y webhook de Mercado Pago)

- [x] Verificar la firma `x-signature` del webhook, consultar el pago por API y comparar el monto con `orders.total`.
- [x] Idempotencia con `mp_payment_id` (ya es `unique`).
- [x] `external_reference` = `public_token`.
- [x] Descontar stock de forma atómica con `lockForUpdate`.
- [x] Rechazar imágenes ya reclamadas (`PrintValidator` exige `expires_at > now()`).
- [x] `Order` saca de `$fillable` `status`, `total`, `subtotal`, `shipping_cost`, `mp_payment_id`, `needs_review`, `public_token` (se setean con `forceFill`).
