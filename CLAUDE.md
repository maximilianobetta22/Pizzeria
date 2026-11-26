## 1. Contexto y Stack Tecnológico

Aplicación web para la pizzería **Pizzas Los Navíos** (La Florida, Santiago de Chile). Incluye catálogo dinámico, carrito de compras con persistencia en base de datos y envío a WhatsApp, seguimiento de pedidos en tiempo real y panel administrativo.

- **Backend:** PHP 8.2 procedural utilizando exclusivamente la extensión `mysqli` (sin frameworks).
- **Base de datos:** MySQL / MariaDB 10.4 (`utf8mb4`), esquema `pizza_los_navios` (5 tablas InnoDB).
- **Frontend:** HTML5 semántico, CSS3 (`estilos.css`, `seguimiento.css`) y JavaScript Vanilla (`app.js`), sin librerías externas.
- **Formato:** Prettier (`npx prettier --write "pizza-los-navios/**/*.{js,css}"`).

---

## 2. Estructura del Proyecto

```text
Pizza Los Navios/
├── CLAUDE.md                     # Contexto y reglas para agentes de IA
├── README.md                     # Documentación principal del repositorio
├── package.json                  # Configuración de Prettier
├── specs/                        # Especificaciones técnicas SDD (*.md)
├── sql/                          # Scripts de creación y migración de BD
│   ├── pizza_los_navios.sql      # Esquema base
│   └── migracion_pedidos.sql     # Tablas pedidos y detalle_pedidos
└── pizza-los-navios/             # Código fuente de la aplicación web
    ├── index.php                 # Catálogo público y carrito de compras
    ├── seguimiento.php           # Vista pública de estado de pedido en tiempo real
    ├── api/                      # Endpoints JSON (crear_pedido.php, estado_pedido.php)
    ├── admin/                    # Panel administrativo (pedidos, productos, categorías)
    ├── config/conexion.php       # Conexión mysqli a la base de datos
    ├── css/
    │   ├── estilos.css           # Hoja de estilos principal
    │   └── seguimiento.css       # Estilos de la vista de seguimiento
    ├── js/app.js                 # Lógica de filtros, carrito, API, WhatsApp y polling
    └── img/productos/            # Imágenes subidas desde el panel
```
