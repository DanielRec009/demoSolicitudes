# Asistente de Solicitudes con IA

Mini-CRM en Laravel que recibe las solicitudes de una organización (formulario web, correo o API), las analiza con inteligencia artificial y las deja listas para el equipo:

- **Clasifica** cada mensaje en su área (Donaciones, Voluntariado, Programas Sociales, Alianzas, Atención General).
- **Detecta** el tipo de contacto, la prioridad y el sentimiento.
- **Extrae datos**: teléfono, organización, montos, fechas y otros temas que la persona también pide.
- **Registra o actualiza** el contacto en el CRM, con su historial.
- **Redacta un borrador** de respuesta que una persona revisa y envía con un clic.

Si no hay clave de IA o falla la conexión, un clasificador por reglas toma el control y el sistema sigue funcionando.

## Tecnologías

PHP 8.3+ · Laravel 13 · MySQL / SQLite · API REST · IA con Gemini, Ollama o Claude · Tailwind CSS · PHPUnit

## Instalación

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```

Con Laravel Herd, la carpeta dentro de `~/Herd` queda disponible en `http://solicitudes-ia.test`.

### Activar la IA

Elige el proveedor en `.env` con `IA_PROVEEDOR`:

**Gemini (gratis, recomendado para la demo).** Crea una clave en https://aistudio.google.com/apikey

```env
IA_PROVEEDOR=gemini
GEMINI_API_KEY=tu-clave
GEMINI_MODEL=gemini-flash-lite-latest
```

**Ollama (gratis, sin internet).** Instala Ollama, corre `ollama pull llama3.2` y deja Ollama abierto.

```env
IA_PROVEEDOR=ollama
OLLAMA_MODEL=llama3.2
```

**Claude (Anthropic).**

```env
IA_PROVEEDOR=anthropic
ANTHROPIC_API_KEY=sk-ant-...
```

Luego `php artisan config:clear`. Con `IA_PROVEEDOR=reglas` (o sin clave) funciona sin IA. El motor activo se ve en la barra superior.

### Usar MySQL

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=solicitudes_ia
DB_USERNAME=root
DB_PASSWORD=
```

## API REST

`POST /api/solicitudes`

```json
{
  "nombre": "Gabriela Menjívar",
  "email": "gaby@example.com",
  "asunto": "Donación de medicamentos",
  "mensaje": "Quisiéramos donar medicamentos y también ser voluntaria...",
  "canal": "correo"
}
```

Responde `201` con el área, la prioridad, el sentimiento, los datos extraídos y el borrador.

`GET /api/solicitudes?limite=20` devuelve las últimas solicitudes.

Si defines `DEMO_API_TOKEN` en `.env`, la API exige el header `X-Api-Token`.

Esto permite conectar el sistema a un formulario web, a un buzón de correo con **n8n** o **Make**, o al CRM institucional.

## Pruebas

```bash
php artisan test
```

Cubren el panel, el formulario, la API, la respuesta simulada de Claude, el respaldo cuando la IA falla y la deduplicación de contactos.

## Estructura

```
app/Services/ClasificadorIA.php          Llamada a Claude + respaldo por reglas
app/Services/ProcesadorSolicitudes.php   Flujo: analizar → contacto en CRM → solicitud
app/Http/Controllers/SolicitudController.php
app/Http/Controllers/Api/SolicitudApiController.php
app/Models/{Area,Contacto,Solicitud}.php
resources/views/solicitudes/             Panel, detalle y formulario
tests/Feature/SolicitudesTest.php
```
