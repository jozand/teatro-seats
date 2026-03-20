# 🎭 Teatro Seats — WordPress Plugin

Sistema completo de gestión y reserva de asientos para teatro, integrado en WordPress con Docker.

---

## Requisitos

- Docker Desktop instalado
- Docker Compose v2+
- Puerto **8080** y **3306** disponibles

---

## Levantar el proyecto

```bash
# 1. Clonar / descomprimir el proyecto
cd teatro-wp

# 2. Levantar todo
docker compose up -d

# 3. Esperar ~2 minutos mientras WP-CLI configura WordPress automáticamente
#    Puedes ver el progreso con:
docker compose logs -f wp-cli
```

Cuando veas el mensaje `Teatro WP listo en http://localhost:8080`, todo está listo.

---

## Accesos

| URL | Descripción |
|-----|-------------|
| http://localhost:8080 | Sitio público |
| http://localhost:8080/wp-admin | Panel de administración |

**Credenciales admin:**
- Usuario: `admin`
- Contraseña: `admin123`

---

## Páginas disponibles

- **Inicio** → listado de funciones disponibles
- **Mapa de Asientos** → mapa interactivo con selección de butacas

---

## Estructura del proyecto

```
teatro-wp/
├── docker-compose.yml          # Orquestación de servicios
├── docker/
│   └── setup.sh                # Script de instalación automática (WP-CLI)
├── sql/
│   └── init.sql                # Inicialización de MySQL
├── plugin/
│   └── teatro-seats/
│       ├── teatro-seats.php    # Plugin principal (PHP)
│       ├── assets/
│       │   ├── teatro.css      # Estilos frontend
│       │   └── teatro.js       # Mapa interactivo (JavaScript)
│       └── templates/
│           ├── mapa.php        # Vista del mapa de asientos
│           ├── inicio.php      # Vista de listado de funciones
│           ├── admin-funciones.php  # Panel admin: funciones
│           └── admin-reservas.php   # Panel admin: reservas
└── theme/
    └── teatro-theme/           # Tema WordPress oscuro
```

---

## Cómo funciona la protección anti-doble reserva

El sistema usa **3 capas de protección**:

1. **Bloqueo temporal (5 min)**: Al hacer clic en un asiento, se reserva en `teatro_bloqueos_temp` con `UNIQUE KEY`. Si otro usuario intenta el mismo asiento, recibe error inmediatamente.

2. **Transacción SQL (`FOR UPDATE`)**: Al confirmar el pago, se abre una transacción que bloquea la fila en MySQL. Solo una transacción puede escribir a la vez.

3. **UNIQUE KEY en reservas**: La tabla `teatro_reservas` tiene `UNIQUE KEY (asiento_id, funcion_id)`. MySQL rechaza físicamente duplicados aunque fallen las capas anteriores.

---

## Tablas de base de datos

| Tabla | Descripción |
|-------|-------------|
| `wp_teatro_funciones` | Obras y presentaciones |
| `wp_teatro_zonas` | Zonas por función (Platea, Balcón 1, etc.) |
| `wp_teatro_asientos` | Cada butaca con su estado |
| `wp_teatro_bloqueos_temp` | Selecciones temporales (5 min) |
| `wp_teatro_reservas` | Reservas confirmadas definitivas |

---

## Comandos útiles

```bash
# Ver logs en tiempo real
docker compose logs -f

# Reiniciar solo WordPress
docker compose restart wordpress

# Acceder a MySQL
docker exec -it teatro_db mysql -u wpuser -pwppass teatro_wp

# Ver reservas en DB
docker exec -it teatro_db mysql -u wpuser -pwppass teatro_wp \
  -e "SELECT * FROM wp_teatro_reservas;"

# Ejecutar WP-CLI manualmente
docker compose run --rm wp-cli wp post list --allow-root

# Detener todo
docker compose down

# Borrar todo (incluyendo base de datos)
docker compose down -v
```

---

## Agregar una nueva función desde el admin

1. Ir a **wp-admin → Teatro Seats**
2. Llenar nombre, fecha y zonas (nombre, color, precio, filas, asientos por fila)
3. Clic en **Crear función**
4. Los asientos se generan automáticamente

---

## Shortcodes disponibles

```
[teatro_mapa]           Mapa interactivo de asientos
[teatro_inicio]         Listado de funciones disponibles
[teatro_mapa funcion_id="3"]   Mapa para una función específica
```
