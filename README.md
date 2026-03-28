# Custom Events — Módulo Drupal

Módulo personalizado para Drupal 11 que permite gestionar eventos, registrar usuarios y consultar países desde una API externa.

---

## Vista previa

### Listado de eventos
![Listado de eventos](docs/images/events-list.png)

### Detalle de un evento
![Detalle de un evento](docs/images/event-detail.png)

### Crear un evento
![Crear un evento](docs/images/event-create.png)

---

## Requisitos

- Drupal 11
- PHP 8.3+
- Composer
- Drush
- MySQL

---

## Instalación

### 1. Clonar el repositorio
```bash
git clone https://github.com/matteorudas/custom_events.git
```

### 2. Copiar el módulo

Copia la carpeta `web/modules/custom/custom_events` dentro de tu instalación de Drupal en:
```
web/modules/custom/custom_events
```

### 3. Activar el módulo
```bash
vendor/bin/drush en custom_events -y
vendor/bin/drush cr
```

Esto creará automáticamente:
- El tipo de contenido **Event**
- Los campos: título, descripción, país y fecha
- La tabla `custom_event_registrations` en la base de datos

### 4. Verificar

Ve a `/events` para ver el listado de eventos.

---

## Funcionalidades

- Crear eventos con título, descripción, país y fecha
- Campo país cargado dinámicamente desde `restcountries.com`
- Listado de eventos en `/events`
- Página de detalle por evento en `/events/{id}`
- Registro de usuarios a eventos
- Validación de registro duplicado
- Contador de inscritos por evento
- Confirmación de registro sin recargar la página
- Mensaje para usuarios no autenticados

---

## Rutas disponibles

| Ruta | Descripción |
|---|---|
| `/events` | Listado de eventos |
| `/events/{id}` | Detalle de un evento |
| `/events/register/{id}` | Formulario de registro |
| `/events/register-ajax/{id}` | Endpoint AJAX para registro |

---

## Decisiones técnicas

### Tipo de contenido por configuración YAML
Los campos y el tipo de contenido se definen en `config/install/` para que se instalen automáticamente al activar el módulo, siguiendo las convenciones de Drupal.

### Servicio para países (CountriesService)
Se creó un servicio inyectable que consume la API `https://restcountries.com/v3.1/all` y cachea la respuesta por 24 horas usando la Cache API de Drupal, evitando llamadas innecesarias a la API externa.

### Hook form_alter para el select de países
En vez de crear un campo de tipo lista estático, se usa `hook_form_alter` para convertir el campo país en un select dinámico que usa el `CountriesService`.

### Tabla personalizada para registros
Se creó la tabla `custom_event_registrations` mediante `hook_schema` en el archivo `.install`, con una `unique key` en `event_id + user_id` para evitar registros duplicados a nivel de base de datos.

### Endpoint AJAX dedicado
Se creó la ruta `/events/register-ajax/{node}` que retorna JSON, permitiendo el registro sin recargar la página y actualizando el contador de inscritos en tiempo real.

### Inyección de dependencias
Los servicios `database`, `entity_type.manager` y `current_user` se inyectan en el controlador siguiendo las buenas prácticas de Drupal, evitando el uso de `\Drupal::` como llamada estática directa.

### Templates Twig
Las vistas se construyen con Twig siguiendo las convenciones de Drupal, aplicando la línea gráfica de Móvil Éxito con el color corporativo `#634295`.

---

## Estructura del módulo
```
custom_events/
├── custom_events.info.yml
├── custom_events.install
├── custom_events.module
├── custom_events.routing.yml
├── custom_events.services.yml
├── config/
│   └── install/
│       ├── node.type.event.yml
│       ├── field.storage.node.field_event_date.yml
│       ├── field.storage.node.field_event_country.yml
│       ├── field.storage.node.field_event_description.yml
│       ├── field.field.node.event.field_event_date.yml
│       ├── field.field.node.event.field_event_country.yml
│       ├── field.field.node.event.field_event_description.yml
│       ├── core.entity_form_display.node.event.default.yml
│       └── core.entity_view_display.node.event.default.yml
├── templates/
│   ├── custom-events-list.html.twig
│   └── custom-event-detail.html.twig
└── src/
    ├── Controller/
    │   └── EventController.php
    ├── Form/
    │   └── EventRegisterForm.php
    └── Service/
        └── CountriesService.php
```

---

## Autor
Julian Mateo Rudas Bernal