# Fuerzalia

Aplicación web de seguimiento de entrenamiento y nutrición, con un asistente de IA que propone planes de dieta ajustados a tu perfil.

PHP 8 puro, MySQL 8 y JavaScript vanilla: **sin frameworks, sin Composer y sin herramientas de compilación**. Se instala subiendo una carpeta por FTP.

---

## Índice

- [Qué hace](#qué-hace)
- [Requisitos](#requisitos)
- [Instalación en Hostinger](#instalación-en-hostinger)
- [Configuración del correo](#configuración-del-correo)
- [El agente de nutrición](#el-agente-de-nutrición)
- [Foto, texto y etiqueta](#foto-texto-y-etiqueta)
- [Plantillas de comidas y registro rápido](#plantillas-de-comidas-y-registro-rápido)
- [Cómo funciona el buscador de alimentos](#cómo-funciona-el-buscador-de-alimentos)
- [Primeros pasos (onboarding)](#primeros-pasos-onboarding)
- [Exportar tus datos](#exportar-tus-datos)
- [Amigos y rutinas compartidas](#amigos-y-rutinas-compartidas)
- [Retos con amigos](#retos-con-amigos)
- [Imágenes de los ejercicios](#imágenes-de-los-ejercicios)
- [En el gimnasio: temporizador, progresión, modo entreno y discos](#en-el-gimnasio-temporizador-progresión-modo-entreno-y-discos)
- [Resumen semanal por email](#resumen-semanal-por-email)
- [Logros](#logros)
- [Perfil público](#perfil-público)
- [Tendencia de peso](#tendencia-de-peso)
- [Compartir tu semana](#compartir-tu-semana)
- [Sin conexión](#sin-conexión)
- [Avisos en el móvil (push)](#avisos-en-el-móvil-push)
- [Cambiar un ejercicio en mitad del entreno](#cambiar-un-ejercicio-en-mitad-del-entreno)
- [Superseries, calentamiento, notas y resumen del entreno](#superseries-calentamiento-notas-y-resumen-del-entreno)
- [Nutrición avanzada: micronutrientes, nevera y sugerencias](#nutrición-avanzada-micronutrientes-nevera-y-sugerencias)
- [Registro de series por voz](#registro-de-series-por-voz)
- [Agua](#agua)
- [Ayuno intermitente](#ayuno-intermitente)
- [Modo entrenador](#modo-entrenador)
- [Panel de administración](#panel-de-administración)
- [Cuerpo: medidas y fotos de progreso](#cuerpo-medidas-y-fotos-de-progreso)
- [Tu gasto real](#tu-gasto-real)
- [Mapa de calor anual](#mapa-de-calor-anual)
- [Importar datos de otras aplicaciones](#importar-datos-de-otras-aplicaciones)
- [Experiencia de uso: ejemplo, buscador, gestos y apariencia](#experiencia-de-uso-ejemplo-buscador-gestos-y-apariencia)
- [Metas](#metas)
- [Informes mensuales](#informes-mensuales)
- [Chat con tu entrenador](#chat-con-tu-entrenador)
- [Programas de varias semanas y check-in](#programas-de-varias-semanas-y-check-in)
- [Grupos](#grupos)
- [Cardio y actividades](#cardio-y-actividades)
- [Sueño y recuperación](#sueño-y-recuperación)
- [Ciclo menstrual (opcional)](#ciclo-menstrual-opcional)
- [Conectar con Salud de iOS](#conectar-con-salud-de-ios)
- [Planes de progresión por ejercicio](#planes-de-progresión-por-ejercicio)
- [Historial y récords dentro del entreno](#historial-y-récords-dentro-del-entreno)
- [Test de fuerza inicial](#test-de-fuerza-inicial)
- [Movilidad y estiramientos](#movilidad-y-estiramientos)
- [Comer mejor sin pensar tanto](#comer-mejor-sin-pensar-tanto)
- [Infraestructura](#infraestructura)
- [Vídeos de los ejercicios](#vídeos-de-los-ejercicios)
- [Estructura del proyecto](#estructura-del-proyecto)
- [Mapa de rutas](#mapa-de-rutas)
- [Decisiones de diseño](#decisiones-de-diseño)
- [Seguridad](#seguridad)
- [Velocidad](#velocidad)
- [Mantenimiento](#mantenimiento)
- [Resolución de problemas](#resolución-de-problemas)
- [Vista previa sin instalar nada](#vista-previa-sin-instalar-nada)
- [Tests](#tests)
- [Desarrollo en local](#desarrollo-en-local)
- [Aviso](#aviso)

---

## Qué hace

**Perfil y objetivos.** Calcula tu metabolismo basal y tus calorías objetivo con la ecuación de Mifflin-St Jeor y reparte los macronutrientes según tu objetivo. Puedes ajustarlos a mano.

**Gimnasio.** Catálogo de 87 ejercicios más los tuyos propios. Rutinas organizadas por días. Al registrar un entreno ves lo que hiciste la última vez en cada ejercicio, y anotas peso, repeticiones y RPE por serie. Historial, gráficas de 1RM estimado y volumen semanal, récords personales y seguimiento del peso corporal.

**Nutrición.** Diario por comidas con barras de progreso frente a tu objetivo. Buscador que mira primero en la base local y solo consulta Open Food Facts si hace falta, guardando lo que encuentra. Alimentos y recetas propias. Entrada rápida para apuntar calorías a mano. Resumen semanal.

**Foto, texto y etiqueta.** Le haces una foto al plato —o lo describes con palabras, «dos huevos, una tostada con aceite y un café con leche»— y la IA estima qué hay, cuánto pesa cada cosa y sus calorías y macros. Revisas la tabla, descartas lo que no comiste, corriges gramos y lo vuelcas al diario. Y si lo que tienes delante es un envase, le haces una foto a la tabla nutricional y la IA rellena el formulario para crearlo como alimento propio. Ver [Foto, texto y etiqueta](#foto-texto-y-etiqueta).

**Asistente de IA.** Chat que conoce tu perfil y lo que has comido, planes de dieta semanales que puedes volcar al diario día a día, y alternativas a una comida concreta. Cada usuario pone su propia clave de API en su perfil y elige proveedor (Anthropic u OpenAI) y modelo: el gasto va a su cuenta.

**Rutinas, coach y lista de la compra.** La IA te monta una rutina de entrenamiento completa con tu material y tus días, y la guarda como una rutina tuya editable. El coach semanal repasa tus entrenos, tus comidas y tu peso y te dice qué ajustar. Y de cualquier plan de dieta sale una lista de la compra agrupada por categorías, con casillas, cantidades sumadas y botones de copiar y compartir. Ver [Rutina generada por IA](#rutina-generada-por-ia), [Coach semanal](#coach-semanal) y [Lista de la compra](#lista-de-la-compra).

**Amigos.** Solicitudes de amistad por email y lista de amigos. Puedes compartirles una rutina: la ven en solo lectura y, si les gusta, la copian a su cuenta. Nadie ve tu diario, tu peso ni tus entrenos. Ver [Amigos y rutinas compartidas](#amigos-y-rutinas-compartidas).

**Imágenes de los ejercicios.** Cada ejercicio puede llevar un GIF o un par de fotos del movimiento. El catálogo global se sirve desde tu propio hosting con imágenes de dominio público, y en los tuyos subes lo que quieras. Ver [Imágenes de los ejercicios](#imágenes-de-los-ejercicios).

**Interfaz.** Pensada para el móvil: barra de navegación inferior, tema claro y oscuro (sigue al sistema o se fuerza con un botón), y se puede instalar en la pantalla de inicio como una app.

---

## Requisitos

| | |
|---|---|
| PHP | 8.0 o superior |
| Extensiones | `pdo_mysql`, `mbstring`, `json`, `openssl` (obligatorias), `curl` (para Open Food Facts y la IA) y `gd` (para la tarjeta de «Compartir tu semana»; Hostinger la trae de serie) |
| Base de datos | MySQL 8 o MariaDB 10.4+ |
| Servidor web | Apache con `mod_rewrite` (opcional: sin él funciona igual, ver [el router](#cómo-funciona-el-router)) |

Todo esto viene de serie en cualquier plan de Hostinger.

---

## Instalación en Hostinger

### 1. Crear la base de datos

En **hPanel → Bases de datos → Bases de datos MySQL**:

1. Crea una base de datos (por ejemplo `fuerzalia`).
2. Crea un usuario y asígnalo a esa base.
3. Apunta el nombre completo, el usuario y la contraseña. Hostinger les añade un prefijo del tipo `u123456789_`.

### 2. Importar las tablas

En **hPanel → Bases de datos → phpMyAdmin**, entra en tu base de datos y usa la pestaña **Importar**:

1. Primero `database/schema.sql` — crea las 67 tablas (incluye el catálogo de movilidad).
2. Después `database/seeds.sql` — el catálogo de ejercicios y una base de alimentos básicos.
3. Por último, **los tres archivos de datos** que completan el catálogo (por nombre, idempotentes):
   - `database/migrations/2026-09-10-medios-ejercicios-datos.sql` — imágenes de los ejercicios (Free Exercise DB).
   - `database/migrations/2026-09-13-comer-mejor.sql` — porciones habituales de los alimentos genéricos («1 huevo M», «1 rebanada»…).
   - `database/migrations/2026-09-13-videos-ejercicios-datos.sql` — vídeos de la técnica de los 88 ejercicios.

Ninguno crea la base de datos: impórtalos **dentro** de la que ya has creado. Todos son idempotentes, puedes reimportarlos sin duplicar nada. Con SSH es un solo comando por archivo: `mysql -u USUARIO -p BASE < database/schema.sql`.

> **¿Ya tenías Fuerzalia instalado?** No reimportes `schema.sql` (borraría tus datos). Importa en su lugar los archivos de `database/migrations/` que no hayas aplicado todavía, en orden de fecha. Cada uno se puede ejecutar más de una vez sin problema. La última es `2026-11-18-cambiar-ejercicio.sql`.

### 3. Subir los archivos por FTP

Sube la carpeta completa. La estructura recomendada es:

```
/home/uXXXXXXXX/domains/tudominio.com/fuerzalia/
```

Es decir, **fuera** de `public_html`, para que `/config`, `/app`, `/database` y `/logs` no sean accesibles desde internet.

### 4. Rellenar la configuración

Copia `config/config.example.php` como `config/config.php` y rellena al menos:

```php
'app' => [
    'url' => 'https://tudominio.com',   // sin barra final
    'env' => 'production',
],
'db' => [
    'name' => 'u123456789_fuerzalia',
    'user' => 'u123456789_fuerzalia',
    'pass' => 'tu-contraseña',
],
'security' => [
    // Con ella se cifran las claves de API que cada usuario guarda en su perfil.
    // Genera una y no la cambies después:  php -r "echo bin2hex(random_bytes(32));"
    'encryption_key' => 'pega-aquí-64-caracteres-hexadecimales',
],
```

Además, para que funcione todo lo que usa el cron y los avisos:

```php
'security' => [
    'cron_token'       => 'otra-cadena-larga-y-aleatoria',   // protege /cron*.php
    'diagnostic_token' => 'otra-más',                         // protege /diagnostico.php si lo copias a public
],
'push' => [                     // php database/generar-vapid.php te imprime las tres líneas
    'public_key'  => '…',
    'private_key' => '…',
    'subject'     => 'mailto:tu@email.com',
],
'mail' => [ 'driver' => 'smtp', /* datos del SMTP de Hostinger, ver «Configuración del correo» */ ],
```

`config.php` está en `.gitignore`: nunca se sube a un repositorio.

### 5. Apuntar el dominio a /public

En **hPanel → Dominios → tu dominio → Carpeta raíz**, apunta el dominio a:

```
/domains/tudominio.com/fuerzalia/public
```

Esta es la parte importante para la seguridad: solo `/public` debe ser visible desde internet.

> **Si no puedes cambiar la carpeta raíz**, sube el proyecto entero dentro de `public_html`. El `.htaccess` de la raíz reescribe internamente todo el tráfico hacia `/public` y bloquea el acceso directo a las carpetas privadas; las URLs siguen siendo limpias (`tudominio.com/perfil`, sin `/public`). Comprueba que tu cliente FTP ha subido los archivos `.htaccess` (los ocultos a veces se quedan fuera): debe haber uno en `public_html/`, `public/`, `app/`, `config/`, `database/` y `logs/`. Después abre `tudominio.com/config/config.php` en el navegador: tiene que dar «Página no encontrada», nunca mostrar el archivo.

### 6. Permisos de la carpeta de logs

`/logs` debe tener permiso de escritura (`755` basta en Hostinger). Tiene su propio `.htaccess` que impide servirla por HTTP.

### 7. Comprobar que todo está bien

```bash
php database/diagnostico.php
```

Verifica extensiones, conexión, todas las tablas, los seeds, el índice FULLTEXT, permisos, correo y la conexión real a Open Food Facts.

Sin acceso SSH: añade a `config.php` una clave secreta en `'security' => ['diagnostic_token' => '...']`, copia `diagnostico.php` a `/public`, ábrelo como `/diagnostico.php?token=esa-clave` y **bórralo después**. Sin token la versión web devuelve un 404: aunque no muestra contraseñas, sí revela versiones y rutas.

### 8. Programar las tareas (hPanel → Avanzado → Cron Jobs)

Con la misma `security.cron_token`, cuatro tareas (con SSH puedes llamar a los `php database/cron/*.php` en vez de a las URL):

| Cuándo | Comando |
|---|---|
| Cada hora | `curl -s "https://tudominio.com/cron-avisos.php?token=TOKEN"` — avisos push, retos, precarga del plan del día, avance de programas (lunes) |
| Cada 10 min | `curl -s "https://tudominio.com/cron-trabajos.php?token=TOKEN"` — cola de trabajos (tarjetas, exportaciones, emails) |
| 1 vez al día (p. ej. 4:00) | `curl -s "https://tudominio.com/cron-copia-seguridad.php?token=TOKEN"` — copia de la base de datos, 7 días |
| Domingos 18:00 | `curl -s "https://tudominio.com/cron.php?tarea=resumen-semanal&token=TOKEN"` — email semanal |

### 9. Crear tu cuenta y hacerte administrador

Abre `https://tudominio.com`, pulsa **Crear una cuenta** y completa el perfil. Después, en phpMyAdmin (o `mysql`): `UPDATE users SET role = 'admin' WHERE email = 'tu@email.com';` y vuelve a entrar: tendrás el apartado **Admin**.

---

## Entrar con Google (opcional)

Con Google configurado, entrar y registro muestran **Continuar con Google** encima del formulario. Sin configurar, el botón no sale y nada cambia.

1. En [Google Cloud Console](https://console.cloud.google.com/) crea (o elige) un proyecto.
2. **APIs y servicios › Pantalla de consentimiento de OAuth**: tipo «Externo», nombre «Fuerzalia», tu email de contacto y los permisos `openid`, `email` y `profile` (no requieren verificación de Google). Publícala («En producción») para que pueda entrar cualquiera, no solo los usuarios de prueba.
3. **APIs y servicios › Credenciales › Crear credenciales › ID de cliente de OAuth**, tipo «Aplicación web». En **URI de redirección autorizados** pon `https://tudominio.com/auth/google/callback` (igual que `app.url` más esa ruta, letra a letra).
4. Copia el ID de cliente y el secreto en `config/config.php`, sección `google` (ver `config.example.php`).
5. Importa `database/migrations/2026-12-02-login-con-google.sql`.

Cómo funciona (`GoogleAuthService`, `AuthController::googleCallback`): flujo de código de OpenID Connect con `state`, `nonce` y PKCE; el código se cambia por los tokens desde el servidor y se comprueban emisor, audiencia, caducidad y nonce del `id_token`. La cuenta se busca por el identificador de Google (`users.google_sub`); si no hay ninguna enlazada pero existe una con el mismo email y Google lo da por verificado, se enlaza a esa (conserva su contraseña); si no, se crea una nueva y pasa por la bienvenida. Las cuentas creadas con Google tienen una contraseña aleatoria que nadie conoce (`users.has_password = 0`): en el perfil pueden **crear una contraseña** sin que se les pida la actual, y borrar la cuenta sin contraseña. El enlace del botón lleva `data-no-prefetch` y `/auth/*` está fuera de la precarga: precargarlo gastaría el `state`.

## Configuración del correo

La recuperación de contraseña necesita enviar correo. Hay tres modos en `config/config.php`:

| `mail.driver` | Cuándo usarlo |
|---|---|
| `mail` | Por defecto. Usa `mail()` de PHP. No requiere configuración, pero en hosting compartido acaba en spam con frecuencia. |
| `smtp` | **Recomendado.** SMTP autenticado con un buzón de tu dominio. Mucha mejor entregabilidad. |
| `log` | No envía nada: escribe el correo en `/logs/mail-AAAA-MM-DD.log`. Para probar en local. |

Para SMTP, crea un buzón en **hPanel → Correos → Cuentas de correo** y rellena:

```php
'mail' => [
    'driver'     => 'smtp',
    'from_email' => 'no-reply@tudominio.com',
    'smtp' => [
        'host'       => 'smtp.hostinger.com',
        'port'       => 465,
        'encryption' => 'ssl',       // 'tls' si usas el puerto 587
        'username'   => 'no-reply@tudominio.com',
        'password'   => 'la-contraseña-del-buzón',
    ],
],
```

El envío SMTP está implementado a mano sobre sockets: no hace falta PHPMailer ni Composer.

---

## El agente de nutrición

### Configuración: cada usuario, su clave

No hace falta configurar nada en el servidor. Cada persona entra en **Perfil → Asistente de IA** y:

1. Elige el **proveedor**: Anthropic (Claude) u OpenAI (GPT).
2. Elige el **modelo** de una lista orientativa, o escribe cualquier identificador con «Otro modelo».
3. Pega su **clave de API**, que consigue en [console.anthropic.com](https://console.anthropic.com/settings/keys) o en [platform.openai.com](https://platform.openai.com/api-keys). La cuenta del proveedor necesita saldo o un método de pago.
4. Pulsa **Probar la conexión**: una petición mínima que comprueba clave y modelo sin gastar cuota.

El gasto va a la cuenta de cada cual. La clave se guarda **cifrada** (AES-256-GCM, `app/core/Crypto.php`) con `security.encryption_key` de `config.php`; en pantalla solo se muestran sus últimos cuatro caracteres, y nunca llega al navegador: el frontend habla con endpoints PHP propios y es el servidor quien llama a la API.

> **Genera `security.encryption_key` antes de que nadie guarde su clave** y no la cambies después: si cambia, las claves guardadas dejan de poder descifrarse y cada usuario tendrá que pegar la suya otra vez. Si la dejas vacía, se deriva de las credenciales de la base de datos; funciona, pero cambiar la contraseña de la BD tendría el mismo efecto. `diagnostico.php` avisa de ello.

**Clave compartida del servidor (opcional).** Si prefieres que la IA funcione para todo el mundo con una única cuenta, rellena en `config.php`:

```php
'ai' => [
    'api_key'  => 'sk-ant-...',       // o 'sk-...' de OpenAI
    'provider' => 'anthropic',        // 'anthropic' u 'openai'
    'model'    => 'claude-sonnet-5',
],
```

Se usa solo para quien no tenga clave propia; en cuanto alguien guarda la suya, se usa la suya. Los límites diarios (`daily_chat_limit`, `daily_plan_limit`, `daily_alt_limit`, `daily_photo_limit`, `daily_routine_limit`, `daily_coach_limit`) se aplican por usuario en ambos casos.

**Dos proveedores, una misma lógica.** `AIService` construye los mensajes en un formato neutro y `requestAnthropic()` / `requestOpenAI()` los traducen: la API de mensajes de Anthropic con `output_config` para exigir JSON con esquema, y *chat completions* de OpenAI con `response_format` de tipo `json_schema` (`strict: true`) y las imágenes como `image_url` en base64. La respuesta vuelve normalizada (texto, modelo, tokens), así que el resto de la aplicación no sabe con quién ha hablado. Si un modelo rechaza el esquema JSON, se reintenta pidiéndolo por instrucciones y se valida igual.

### Qué sabe la IA de ti

En cada llamada se envía un prompt de sistema con tu perfil: sexo, edad, altura, peso, objetivo, nivel de actividad, calorías y macros objetivo, lo que te gusta, lo que no, tus alergias e intolerancias, y el resumen de lo que has comido los últimos 7 días. Las alergias se marcan como la restricción que nunca puede saltarse.

También se le indica que no haga diagnósticos, que no recomiende suplementos ni dietas por debajo de tu metabolismo basal, y que derive a un profesional sanitario si le preguntas por síntomas o por un trastorno de la conducta alimentaria.

### Los planes de dieta vienen en JSON

Para el plan semanal se le exige responder solo con un objeto JSON con una estructura concreta. **Esa respuesta no se cree tal cual**: `AIService::parseDietPlanJson()` la valida entera antes de que toque la base de datos. Quita las vallas de markdown si las trae, rescata el JSON aunque venga con texto alrededor, convierte a número los valores que llegan como texto, fuerza `meal_type` a uno de los cuatro válidos, acota `day_number` a 1-7, descarta las comidas sin título y limita las calorías a rangos razonables. Si nada de eso da un plan usable, se rechaza y se pide reintentar en lugar de guardar basura.

Cada día del plan tiene un botón para volcarlo al diario. Las comidas se registran con `source = 'diet_plan'` para distinguirlas de lo que has pesado de verdad, y sus macros son los que estimó la IA: si luego cocinas y pesas, ajusta las cantidades.

### Rutina generada por IA

En **Gym → Mis rutinas → «Generar con IA»** (o desde la tarjeta «Rutina a medida» de `/ia`) llegas a `/gym/rutinas/ia`. Le dices el objetivo (viene precargado del perfil), los días por semana (2-6), los minutos por sesión (30, 45, 60 o 90), tu nivel y el material del que dispones, y opcionalmente 500 caracteres de notas para lesiones y preferencias. Cuota `routine`: `ai.daily_routine_limit`, **3 rutinas al día** por defecto.

El prompt de sistema (`AIService::trainingSystemPrompt()`) lleva tu perfil físico y **la lista completa de nombres del catálogo de ejercicios que tienes disponible**, pidiéndole que use esos nombres cuando el ejercicio exista: así la rutina se enlaza con tu historial, tus récords y las imágenes de cada ejercicio.

**Qué se valida antes de tocar la base** (`AIService::parseRoutineJson()`):

| Campo | Regla |
|---|---|
| `days` | entre 1 y 7; los días sin ningún ejercicio válido se descartan |
| `exercises` | entre 1 y 12 por día; los que vienen sin nombre se descartan |
| `muscle_group` | uno de `Exercise::MUSCLE_GROUPS`; se acepta la clave (`chest`), la etiqueta (`Pecho`) y su plural. Lo que no se reconoce cae en `full_body` |
| `equipment` | igual, contra `Exercise::EQUIPMENT`; por defecto `other` |
| `sets` | 1-10 (3 si no es un número) |
| `reps_min` / `reps_max` | 1-30 cada uno; si vienen del revés se les da la vuelta en lugar de tirarlos |
| `rest_sec` | 30-300 segundos |
| `name`, `notes` | recortados a 120 y 255 caracteres |

Si nada de eso da una rutina usable, **no se crea nada** y se te pide reintentar.

La materialización la hace `RoutineService::createFromPlan()`, **en una transacción**: crea la rutina (activa), sus días en orden y sus ejercicios con sus objetivos. Cada nombre se resuelve contra tu catálogo normalizando (minúsculas, sin acentos, sin signos, sin espacios de más): primero coincidencia exacta y, si no, por inclusión (`press banca` ⊂ `press banca con barra`), quedándose con el candidato de longitud más parecida y solo a partir de seis caracteres, para que «remo» no case con cualquier cosa. Lo que no existe se crea como **ejercicio propio tuyo** con `Exercise::createCustom()` y el grupo y el material que indicó la IA; el mismo nombre repetido en otro día reutiliza el ejercicio recién creado en vez de duplicarlo. Al terminar te deja en el editor de la rutina para que la revises y ajustes.

La pantalla avisa de que esto no es un entrenador personal y de que conviene empezar conservador.

### Coach semanal

`/ia/coach` mira lo que has registrado y te lo cuenta en pocas frases. Cuota `coach`: `ai.daily_coach_limit`, **2 análisis al día** por defecto.

El contexto que se le manda (`AIService::coachContext()`) es:

- Perfil y objetivos, con el metabolismo basal y las calorías y macros objetivo.
- Alimentación de 7 días: `MealEntry::recentSummaryText(7)` y la media de `MealEntry::averageLastDays(7)`, con la diferencia respecto al objetivo.
- Entrenamiento de **7 y 28 días**: sesiones, días distintos, series efectivas y volumen (`WorkoutSet::periodTotals()`), días y series por grupo muscular (`WorkoutSet::daysByMuscleGroup()`) y los récords nuevos de la semana (`WorkoutSet::recentRecords()`).
- Peso: primer y último registro de los últimos 30 días, con su variación.

La respuesta es JSON: `summary` (2-4 frases), `wins` (**máximo 3**, lista vacía si no los hay), `actions` (2-3, cada una con `title` y `why` apoyado en un dato) y `warning` opcional. `AIService::parseCoachJson()` exige el resumen (sin él se rechaza la respuesta), recorta logros y acciones a tres, acepta que una acción venga como frase suelta en vez de objeto, y limita las longitudes (resumen 1500, logro 200, título 160, motivo 500, aviso 600 caracteres).

**Reglas del prompt:** nunca diagnósticos, ni enfermedades, ni medicación, ni suplementos; nunca recomendar comer por debajo del metabolismo basal; y rellenar `warning` derivando a un médico, dietista-nutricionista o fisioterapeuta si ve déficit excesivo, pérdida de peso mayor del 1 % semanal, subidas bruscas de volumen, entrenar a diario sin descanso o cualquier mención a dolor o síntomas. Si no hay datos suficientes lo dice en vez de inventarse tendencias.

Cada análisis se guarda en `ai_conversations` (`type = 'coach'`, un hilo por análisis, el resultado validado en `response_json`): no hay tabla nueva. `AiConversation::latestOfType()` recupera el último. En la pantalla de inicio, el parcial `dash-coach.php` enseña el resumen y las acciones si el análisis es **de los últimos 7 días**; si no, un botón para pedir uno nuevo.

### Lista de la compra

Desde un plan de dieta, el botón **«Lista de la compra»** lleva a `/ia/dietas/{id}/compra`. **No llama a la IA ni gasta cuota**: `ShoppingListService::build()` recorre los `items_json` de todas las comidas del plan, suma los gramos por nombre normalizado (la misma normalización que la rutina: «PECHUGA  DE  POLLO» y «pechuga de pollo» son lo mismo) y reparte el resultado en seis categorías de supermercado —Carne y pescado, Huevos y lácteos, Fruta y verdura, Cereales/pan/legumbres, Despensa y aceites, y Otros— con un mapa de palabras clave. Las palabras se comparan **como palabras completas y con plural** (`/(?<![a-z0-9])(?:sal)(?:s|es)?(?![a-z0-9])/`), no como subcadenas: si no, «sal» casaría con «salmón».

Cada fila lleva una casilla, el nombre y la cantidad total en gramos, o en kilos con un decimal a partir de 1000 g (`format_grams()`). El estado de las casillas se guarda en `localStorage` por plan: es del dispositivo (lo que ya has echado al carro), no del usuario, así que no viaja al servidor. Un interruptor **«por días»** despliega el desglose de cada producto, y los botones **«Copiar lista»** y **«Compartir»** usan el portapapeles y `navigator.share`; cada uno solo aparece si el navegador lo admite. El texto plano lo genera PHP (`ShoppingListService::toText()`), así que el portapapeles dice exactamente lo mismo que la pantalla, y está también en un `<details>` para poder seleccionarlo sin JavaScript. La página se imprime bien: fuera las herramientas, casillas cuadradas para tachar a boli y saltos de página entre productos.

### Aviso

Todas las pantallas del agente muestran el mismo aviso: las respuestas las genera un modelo de lenguaje, pueden contener errores en cantidades y valores nutricionales, y no sustituyen a un dietista-nutricionista colegiado ni a tu médico. La pantalla de la rutina añade el suyo: no es un entrenador personal y no ha visto cómo te mueves.

---

## Foto, texto y etiqueta

Tres maneras de que la IA haga las cuentas por ti: **fotografiar el plato**, **describirlo con palabras** y **leer la etiqueta de un envase**. Las dos primeras acaban en la misma tabla de revisión y en el diario; la tercera, en un alimento propio.

En **Nutrición → botón «Foto»** de cada comida (o en `/nutricion/foto`) puedes hacer una foto al plato y pedirle a la IA que estime qué contiene.

### Qué pasa con la foto

1. **Se reduce en el navegador** antes de subirla: el lado mayor a 1280 px y JPEG al 82 %. Una foto de móvil de 4 MB viaja en unos 300 KB, así que cabe en cualquier límite de subida del hosting y la API la analiza igual de bien. Sin JavaScript el formulario envía el archivo tal cual (hasta 3 MB).
2. **El servidor la comprueba de verdad**: el tipo se deduce del contenido con `getimagesizefromstring()`, no del nombre ni de lo que diga el navegador; solo se admiten JPG, PNG, WebP y GIF, y nunca más de 3 MB.
3. **Va a la API y se descarta.** La imagen no se guarda en el servidor ni en la base de datos. En `ai_conversations` solo quedan tus pistas y la respuesta del modelo.
4. **La respuesta llega en JSON con esquema.** Se pide con `output_config.format` (salida estructurada), así que la API garantiza la forma. Aun así, `AIService::parsePhotoAnalysis()` acota cada número, limita a 15 alimentos y **recalcula los totales** a partir de las filas: no se confía en la suma que haga el modelo. Si el modelo configurado no admitiera salida estructurada, se reintenta pidiendo el JSON por instrucciones y se valida igual.
5. **Tú revisas.** La tabla es editable: desmarcas lo que no comiste, corriges gramos o calorías, eliges la comida y decides si guardarlo como varias líneas o como un solo plato. Las entradas se registran con `source = 'ai_photo'` y la etiqueta «foto», para distinguirlas de lo que has pesado.

La IA también devuelve un nivel de confianza (fiable / aproximada / poco fiable) y una nota con lo que asume o no ha podido ver (aceite, salsas, tamaño del plato). Merece la pena leerla.

### Cuota y coste

Cada foto cuenta contra `ai.daily_photo_limit` (10 al día por defecto), independiente del chat y de las otras dos funciones (`ai.daily_text_limit` y `ai.daily_label_limit`, más abajo). Una imagen ocupa bastantes más tokens de entrada que un mensaje de texto, así que si te preocupa el gasto, baja el límite.

### Para que salga mejor

Foto desde arriba, con luz, y que se vea el plato entero y algo de referencia (los cubiertos, la mesa). Si algo no se ve —salsa, aceite, azúcar—, díselo en el campo de pistas. Y si has pesado algo, corrige los gramos antes de guardar: el resto se reescala solo si luego ajustas la cantidad desde el diario.

### …o descríbelo con palabras

Debajo de la zona de la foto, en la misma página `/nutricion/foto`, hay un cuadro de texto: escribes lo que has comido y la IA lo desglosa igual que si lo hubiera visto.

- **Separa los componentes.** «Una tostada con aceite» son pan y aceite de oliva; «un café con leche» son café y leche. Cada uno va en su fila, con sus gramos y sus macros.
- **Pone las cantidades que no le des.** Si escribes «dos huevos» sabe que un huevo mediano son unos 55 g; si escribes «200 ml de leche», respeta tu cifra. Las raciones que usa son las habituales en España (una rebanada de pan 30 g, un yogur 125 g, una caña 250 ml…) y las cuenta en las notas cuando ha tenido que suponerlas.
- **No inventa.** No añade aceite, salsas ni guarniciones que no hayas mencionado, y si la descripción es vaga («algo de picar») lo dice bajando la confianza a «poco fiable».

El resultado tiene exactamente la misma forma que el de la foto —`AIService::analyzeMealText()` reutiliza el esquema JSON y la validación de `parsePhotoAnalysis()`—, así que se revisa en la misma tabla editable, con las mismas casillas para descartar filas y la misma opción de guardarlo como un solo plato. En la pantalla de revisión verás tu descripción original en lugar de las pistas de la foto.

Las entradas se guardan con `source = 'ai_text'` y la etiqueta **«texto»** en el diario, para distinguirlas de las de foto. Sin JavaScript funciona igual: es un POST normal a `/nutricion/texto`. Con JavaScript, el botón pasa a «Analizando…» y la vuelta se hace por fetch.

Cuenta contra `ai.daily_text_limit` (20 al día por defecto), su propia cuota: una descripción gasta muchos menos tokens que una imagen, por eso el límite es más alto que el de las fotos.

### Crear un alimento desde la etiqueta

En **Nutrición → Alimentos** (`/nutricion/alimentos`), la sección **«Crear desde la etiqueta»**: le haces una foto a la tabla de información nutricional del envase y la IA rellena por ti el formulario de «Crear un alimento propio» que ya estaba ahí.

Devuelve el nombre y la marca del producto, los valores **por 100 g** (kcal, proteína, hidratos, grasa, fibra, azúcares, saturadas y sal) y, si aparece impreso, el peso de una ración y cómo la llama el envase («1 galleta», «1 vaso (200 ml)»).

- **Transcribe, no estima.** Lo que no aparece en la etiqueta se queda **vacío**, no a cero: el formulario lo deja en blanco para que lo rellenes tú o lo ignores.
- **Convierte cuando hace falta.** Si la etiqueta solo da valores por ración, hace la regla de tres a 100 g; si la energía solo viene en kJ, la pasa a kcal; si solo indica sodio, lo multiplica por 2,5 para dar la sal. Cada conversión la explica en las notas.
- **Avisa de las incoherencias.** Si las saturadas salen mayores que la grasa total, los azúcares mayores que los hidratos o los tres macros suman más de 100 g por cada 100 g, lo dice en las notas. **No corrige los números**: los deja como los ha leído para que decidas tú.
- **Si la foto no es una etiqueta** (un plato, otra cara del envase), lo detecta y te lo dice en vez de inventarse una tabla.

Al volver, el formulario aparece ya abierto y relleno, con un aviso de la confianza de la lectura y las notas. Lo revisas contra el envase y lo guardas con el POST `/nutricion/alimentos` de siempre, el mismo que si lo hubieras tecleado. A partir de ahí es un alimento propio más: sale en el buscador y se añade al diario por gramos.

Cuenta contra `ai.daily_label_limit` (10 al día por defecto). Con la foto se hace lo mismo que con la del plato: se reduce en el navegador, el servidor comprueba que es una imagen de verdad por su contenido, viaja a la API y **se descarta**. No se guarda en ningún sitio.

### Entrada rápida

En el mismo desplegable de «Añadir» de cada comida hay una **entrada rápida** para apuntar algo con sus calorías y macros a mano, sin buscar ni fotografiar (el menú del día, un trozo de tarta). Se guarda con `source = 'quick'`.

---

## Plantillas de comidas y registro rápido

Para lo que repites siempre —el mismo desayuno, el tupper del trabajo— no hace falta volver a buscar cada alimento.

**Guardar una comida como plantilla.** En el diario, cada bloque de comida que ya tiene entradas muestra un botón **«Guardar como plantilla»** (un `<details>` con un formulario mínimo, así que funciona sin JavaScript). Solo se copian las filas que apuntan a un alimento o una receta de verdad: las estimadas por foto, las entradas rápidas y las de un plan no tienen nada detrás que recalcular, así que se quedan fuera y se avisa cuántas.

Importante: **una plantilla no guarda calorías ni macros**, guarda una lista de «este alimento, estos gramos» (o «esta receta, estas raciones»). Cada vez que la aplicas, `MealTemplate::apply()` vuelve a calcular los macros con los datos **actuales** de `Food::macrosFor()` / `MealEntry::addRecipe()` — igual que si añadieras cada cosa a mano ese día. Si mientras tanto borraste el alimento o la receta, esa fila se salta al aplicar y te lo dice el mensaje («2 filas saltadas porque su alimento ya no existe»); la propia página de gestión (`/nutricion/plantillas`) también marca esas filas con la etiqueta «ya no existe» para que las quites.

**Aplicar una plantilla.** En el desplegable «Añadir a…» de cada comida del diario hay una fila «Tus plantillas» con un chip por plantilla (nombre · nº de alimentos · kcal aproximadas con los datos de hoy). Un toque hace `POST /nutricion/plantillas/{id}/aplicar` con la fecha y la comida de ese bloque, y vuelve al diario con el resultado. Si la petición llega por fetch, responde JSON en su lugar.

**Gestionarlas.** En `/nutricion/plantillas` ves cada plantilla con su contenido, puedes quitar una fila suelta, renombrarla, cambiar su comida por defecto (la que se preselecciona al aplicarla desde el registro rápido) o borrarla — borrar una plantilla no toca lo que ya metiste en el diario con ella.

**Registro rápido en el inicio.** La tarjeta «Calorías de hoy» del panel principal incluye un bloque con chips de tus plantillas y de los alimentos que más repites (`Food::frequentFor()`, con su ración habitual), todos apuntando a la comida que toca según la hora (desayuno hasta las 11, comida hasta las 16, snack hasta las 20, cena el resto — `MealTemplate::mealTypeForNow()`). Son formularios POST normales: un toque y ya está, sin pasar por el diario ni por JavaScript.

Tablas: `meal_templates` (una fila por plantilla) y `meal_template_items` (sus filas, con `food_id`/`recipe_id` a `NULL` si el original se borró). Si vienes de una instalación existente, importa `database/migrations/2026-09-11-plantillas-de-comidas.sql`.

---

## Cómo funciona el buscador de alimentos

1. **Base local primero.** Se busca en `foods` con un índice `FULLTEXT` sobre nombre y marca. Si las palabras son demasiado cortas para el motor de texto completo, cae automáticamente en una búsqueda `LIKE`.
2. **Open Food Facts solo si hace falta.** Con menos de 5 resultados locales se consulta también la API (límite de 3 segundos: `food_api.search_timeout`); con 5 o más, aparece el botón «Buscar más en Open Food Facts» para pedirlo a propósito. Cada producto que llega se guarda en `foods` como alimento global (`user_id = NULL`, `source = 'off'`), así que la siguiente vez no se sale a internet. La misma consulta de texto repetida en menos de 24 horas tampoco vuelve a salir a la red (`food_search_cache`).
3. **Códigos de barras.** Si escribes de 8 a 14 dígitos, se consulta el producto por código en lugar de buscar por texto.
4. **Refresco.** Un producto cacheado se vuelve a pedir a la API pasados `food_api.cache_days` días (30 por defecto).

Si el hosting bloquea las conexiones salientes o falta cURL, el servicio devuelve una lista vacía, lo registra en `/logs` y la aplicación sigue funcionando con la base local y tus alimentos propios. Ver [Infraestructura](#infraestructura) para el detalle completo (y el % de búsquedas resueltas sin red que se ve en `/admin`).

### Escanear el código de barras con la cámara

En el buscador de `/nutricion/alimentos` y en el buscador de cada comida del diario aparece un botón **«Escanear»** — pero solo si el navegador expone `navigator.mediaDevices.getUserMedia`; sin eso (o sin JavaScript) no se muestra nada y la búsqueda manual sigue igual. Al pulsarlo se abre un panel con la cámara trasera (`facingMode: environment`) y una guía visual.

Para leer el código, `public/assets/js/barcode-scanner.js` prueba dos vías:

1. **`BarcodeDetector` nativo** (Chrome/Edge), si el navegador lo trae, para `ean_13`, `ean_8`, `upc_a`, `upc_e` y `code_128`.
2. **`@zxing/library`** si no hay detector nativo (Safari/iOS, Firefox): se carga bajo demanda desde `cdn.jsdelivr.net` con versión fijada (`@zxing/library@0.21.3`, permitida por la CSP), y solo la primera vez que alguien pulsa «Escanear» — quien no usa el escáner no descarga nada de más.

En cuanto se lee un código, la cámara se apaga, el código se escribe en el campo de búsqueda y se lanza la misma búsqueda que ya trata las cadenas de 8 a 14 dígitos como código de barras (punto 3 de arriba). Los errores se explican en lenguaje llano — permiso denegado, sin cámara, cámara ocupada, sin conexión para cargar el lector — y siempre terminan invitando a escribir el código a mano.

**Aviso sobre `Permissions-Policy`.** `public/.htaccess` envía `Permissions-Policy: camera=(self)`, que permite la cámara solo al propio dominio. Si algún día se cambia a `camera=()`, el navegador la desactiva para todo el sitio; el script lo detecta (`document.permissionsPolicy.allowsFeature('camera')`) y, cuando el navegador expone esa API, oculta el botón «Escanear» en vez de enseñar uno que fallaría siempre.

**Cómo probarlo en el móvil:** el navegador solo concede la cámara en HTTPS (o en `localhost`), así que hace falta servir el sitio por HTTPS para probarlo desde el móvil de verdad. Entra a `/nutricion/alimentos` o al diario, pulsa «Escanear», acepta el permiso de la cámara y encuadra un código de barras real (el envase de cualquier producto envasado sirve).

---

## Primeros pasos (onboarding)

Justo después de registrarte, `/bienvenida` te lleva por tres pasos cortos (con indicador 1/3, 2/3, 3/3):

1. **Tus datos** — sexo, fecha de nacimiento, altura, peso actual y nivel de actividad. Son los mismos campos y las mismas reglas que `/perfil` (viven juntas en `UserProfile::validateBody()` para que no se puedan desincronizar). Al guardar se recalculan tus calorías y macros objetivo.
2. **Tu objetivo** — perder grasa, mantener o ganar músculo, con una vista previa de las kcal y los macros que saldrían con cada uno, calculada con tus datos del paso anterior.
3. **Tu primera rutina** — tres plantillas clásicas para elegir (Full body 3 días, Torso/Pierna 4 días, Empuje/Tirón/Pierna 6 días) con el resumen de ejercicios de cada día. Al elegir una se crea entera, con sus días y ejercicios buscados por nombre exacto en el catálogo global; si tu instalación no tuviera alguno (unos seeds recortados), simplemente se salta. También puedes no crear ninguna con «Ahora no».

Puedes saltarte cualquier paso con «Lo hago después»: se marca `user_profiles.onboarded_at` y no se te vuelve a mostrar. Si entras en `/bienvenida` habiéndola ya completado (o saltado), vas directo al inicio. A quien ya tenía cuenta antes de esta función se le marca como completada al aplicar la migración: no le aparece la bienvenida, pero sí la checklist de abajo.

**Checklist «Empieza bien» en el inicio.** Mientras te falte algo básico, el dashboard enseña una tarjeta con lo pendiente: perfil completo, primer peso anotado, primer entreno registrado, primera comida registrada, clave de IA guardada, e instrucciones para instalar la app en el móvil (este último paso no se puede comprobar desde el servidor, así que no cuenta para dar la lista por terminada). La tarjeta desaparece sola cuando ya está todo, o si pulsas «Ocultar esta tarjeta» (columna `user_profiles.hide_checklist`, así la decisión vale en todos tus dispositivos).

---

## Exportar tus datos

Desde **Perfil → Tus datos → Descargar mis datos** (`GET /perfil/exportar`) se prepara un ZIP (`fuerzalia-export-AAAA-MM-DD.zip`) con un CSV por bloque de datos —perfil, pesos, entrenos (una fila por serie, con 1RM estimado), rutinas, diario de comidas, alimentos propios, recetas, planes de dieta y conversaciones con la IA— más un `LEEME.txt` que explica cada columna.

El ZIP completo (con las fotos de progreso) ya **no se genera dentro de la petición**: se encola (`JobQueue`, cola `data_export_zip`) y en cuanto está listo se avisa por correo —y por aviso en el móvil, si los tiene activados— con un enlace de descarga temporal, válido **48 horas** (`/perfil/exportar/descargar?token=...`, en `storage/exports/`, fuera de `/public`). Suele tardar solo unos minutos; lo procesa `database/cron/trabajos.php`.

Los CSV van en **UTF-8 con BOM** y separador `;` (con coma decimal), pensados para que Excel, LibreOffice o Numbers en español los abran a doble clic sin líos de acentos ni columnas mal separadas.

Si el servidor no tiene la extensión `ZipArchive`, `/perfil/exportar` muestra en su lugar una página con un enlace de descarga por archivo (`/perfil/exportar?tabla=pesos`, etc.) —esa descarga por tabla sigue siendo instantánea, sin pasar por la cola—, así que la exportación funciona igual en cualquier hosting.

---

## Amigos y rutinas compartidas

Puedes añadir amigos por su email y compartirles rutinas en modo lectura; ellos pueden copiarlas a su cuenta. Nada más se comparte: ni comidas, ni peso, ni entrenos.

### Añadir a alguien

En **Amigos** escribes el email con el que se registró y le llega una solicitud, que tiene que aceptar. El mensaje de respuesta es siempre el mismo («si esa persona tiene cuenta…»), tanto si el email existe como si no: así el formulario no sirve para averiguar qué correos están registrados.

Si esa persona ya te había escrito a ti, mandarle tú la solicitud vale como un «sí» y quedáis amigos directamente.

### Qué ve un amigo

Solo las rutinas que le compartas a propósito. **Nada más**: ni tu diario de comidas, ni tu peso, ni tus entrenos, ni tu perfil.

### Compartir una rutina

Desde el editor de la rutina, en «Compartir con un amigo». Compartir da acceso de **lectura**: la rutina sigue siendo tuya y él la ve tal y como esté en cada momento. No puede cambiarla.

Puedes dejar de compartirla cuando quieras, y al deshacer una amistad se retiran automáticamente las rutinas que os hubierais compartido en los dos sentidos.

### Copiarla

Quien la recibe puede duplicarla en su cuenta con un botón. A partir de ahí la copia es suya y tocarla no afecta al original.

Si la rutina usa ejercicios personalizados de su autor (que por definición nadie más ve), esos ejercicios **se copian también** al catálogo de quien duplica. Sin eso la copia apuntaría a ejercicios que su nuevo dueño no puede ni ver ni elegir, y el editor se quedaría a medias.

### Compartir un entreno con un QR

Desde el entreno en marcha (icono de la cabecera) o desde cada día en el editor de la rutina, **«Compartir este entreno»** abre una hoja con un QR y un enlace corto, `/r/{token}`. El compañero lo escanea, ve los ejercicios y elige **hacerlo ahora** o **guardarlo en sus rutinas**.

- **Qué viaja** (`WorkoutLink`): una foto del entreno con el nombre del día, los ejercicios y sus series, repeticiones y descanso. Desde un entreno en marcha van también los cambios de hoy. Nunca van kilos ni notas; de quien comparte solo el nombre de pila, y se puede quitar.
- **El QR** lo dibuja `QrCodeService` en el servidor, sin librerías ni servicios de fuera que vean el enlace.
- **Sin cuenta** se entra con una de invitado **vacía**: con la semana de ejemplo, los kilos sugeridos serían inventados. Al terminar se ofrece «Guardar mi cuenta».
- **Con otro entreno en marcha** no se empieza este: se ofrece seguir con el suyo o guardar el nuevo para luego.
- «Hacer ahora» crea una rutina de un día que queda sin usar si la persona ya tiene otra activa, para que Inicio le siga proponiendo la suya. Abrir el enlace otra vez no la duplica.
- El enlace caduca a los 30 días (el cron de trabajos borra los caducados) y se puede retirar antes. Máximo 20 enlaces nuevos por persona y hora. Migración: `2027-01-02-compartir-entreno.sql`.

### Biblioteca pública de rutinas

Compartir con un amigo es de uno a uno; la **biblioteca** (`/gym/biblioteca`, botón «Biblioteca» del gimnasio) es de uno a todos. Arriba están las tres plantillas de Fuerzalia y debajo las rutinas que ha publicado la gente, con buscador y filtros por días por semana y nivel, ordenadas por las más copiadas o las más recientes.

- **Publicar**: en el editor de la rutina, «Publicar en la biblioteca», eligiendo el nivel (principiante, intermedio o avanzado). Hace falta una cuenta de verdad (no de invitado) y al menos un día con ejercicios; las rutinas de ejemplo y las que asigna un entrenador no se pueden publicar. Se ve la rutina tal y como esté en cada momento, y «Quitar de la biblioteca» la retira cuando quieras.
- **Quién eres**: el autor aparece solo con su nombre de pila, y con enlace a su perfil público únicamente si lo tiene activado. No se ve nada más: ni entrenos, ni peso, ni diario.
- **Copiar**: igual que una rutina compartida, con los ejercicios propios del autor adoptados en tu catálogo. Las copias se cuentan por persona (copiar dos veces no infla el contador) y la ficha te dice «ya la copiaste» con un enlace a tu copia.
- **Moderación**: una cuenta de administración ve «Retirar de la biblioteca» en cada rutina ajena; sale de la biblioteca, se queda en la cuenta de su autor y queda anotado en la auditoría (`routine_withdrawn`).

Columnas `routines.published_at`, `library_level`, `library_copies` y la tabla `routine_library_copies` (`database/migrations/2026-11-18-biblioteca-de-rutinas.sql`).

---

## Retos con amigos

En **Retos** te pones una meta con tus amigos aceptados y comparáis el progreso real, calculado a partir de vuestros propios datos: nadie puede tocar un número a mano.

### Crear un reto

Tres plantillas rápidas listas para usar («20 entrenos en 30 días», «Registrar comidas 14 días seguidos», «50.000 kg de volumen en un mes») o uno a medida: eliges qué se mide (entrenos, series, kilos de volumen, días con comidas registradas, pesajes o días de racha), la meta y el periodo. Invitas a quien quieras de tu lista de amigos.

### El ranking

Se calcula al vuelo (`ChallengeService::progress`) sumando los datos reales de cada participante entre la fecha de inicio y la de fin del reto: entrenos, series y volumen salen de tus sesiones de gimnasio; los días con comidas, de tu diario; los pesajes, de tu peso corporal; la racha, de los días seguidos con algo registrado. Cada reto activo muestra la clasificación con una barra de progreso, los días que quedan y, al terminar el periodo, quién ha ganado.

Puedes aceptar o rechazar una invitación, y abandonar un reto en el que ya participabas.

### Avisos

Te llega un aviso push cuando te invitan a un reto, y otro (una vez al día, desde `database/cron/avisos.php`) si alguien te adelanta en el ranking de un reto activo desde la última vez que se comprobó. Ganar tu primer reto desbloquea el logro «Primer reto ganado».

---

## Imágenes de los ejercicios

Cada ejercicio puede llevar una imagen o un GIF que enseñe el movimiento. Hay dos campos: con **uno** basta (un GIF ya se mueve solo) y con **dos** se alternan cada 1,8 s con una animación CSS, que es como se anima el catálogo global. Sin JavaScript: la Content-Security-Policy del proyecto no admite scripts en línea, y así también funciona con `prefers-reduced-motion` (la animación se para y queda el primer fotograma).

### El catálogo global

Las imágenes salen de [Free Exercise DB](https://github.com/yuhonas/free-exercise-db), un banco de más de 800 ejercicios publicado bajo la licencia **Unlicense**, es decir, dominio público: sin coste, sin permisos y sin obligación de citar. Aun así se guarda la procedencia en `exercises.media_credit`.

Para descargarlas, por SSH y desde la raíz del proyecto:

```bash
php database/importar-medios-ejercicios.php
```

Baja dos fotogramas por ejercicio a `public/uploads/ejercicios` y rellena las columnas `media_url` y `media_url_alt`. Ocupa unos 11 MB en total y cubre 86 de los 87 ejercicios del catálogo («Burpees» no está en el banco). Se puede repetir: salta los que ya tienen imagen, y con `--forzar` los rehace.

Si tu hosting no tiene SSH, ejecútalo en local y sube por FTP la carpeta `public/uploads/ejercicios` junto con el volcado de la tabla `exercises`.

**Por qué se descargan en vez de enlazarlas:** la cabecera `Content-Security-Policy` trae `img-src 'self'`, así que una imagen de otro dominio no se vería; además no dependemos de que un repositorio ajeno siga ahí mañana.

**Por qué no hay GIFs animados de verdad:** los bancos que los tienen (por ejemplo Gym visual) exigen una licencia de pago. Este proyecto no depende de ningún servicio con coste, así que se usan los dos fotogramas y se animan con CSS.

### Tus ejercicios

En **Gym > Ejercicios**, cada ejercicio tuyo tiene un desplegable para subirle una imagen. Los del catálogo global no se pueden tocar desde la aplicación: son comunes a todos los usuarios.

Se aceptan GIF, JPG, PNG y WEBP de hasta 3 MB. Antes de guardar nada se comprueba que la subida es real, el tamaño, el tipo MIME leído **del contenido** con `finfo` (no el que dice el navegador) y que `getimagesize()` la reconoce. El nombre del archivo lo genera el servidor: nunca se usa el que traía. La carpeta lleva su propio `.htaccess` con una lista blanca de extensiones, así que aunque alguien lograra colar un `.php` dentro, el servidor no lo serviría.

---

## En el gimnasio: temporizador, progresión, modo entreno y discos

Registrar un entreno con Fuerzalia está pensado para ganarle a la libreta de papel: cuatro añadidos, todos en `workout.js`, todos mejoras progresivas (sin JavaScript la página sigue funcionando con formularios normales; con JavaScript gana esto). No usan IA ni tocan la base de datos: son JS, CSS y una regla de cálculo fija y explicable.

### Temporizador de descanso

Al guardar una serie (por fetch, o recargando la página tras un envío normal si acabas de volver a `#ej-N`) aparece una barra fija en la parte de abajo con la cuenta atrás del descanso objetivo del ejercicio (`target_rest_sec` de la rutina, o 90 s si no lo tiene), el nombre del ejercicio y los botones **+30 s**, **Reiniciar** y **Saltar**. En móvil se coloca justo encima de la barra de navegación.

Al llegar a cero vibra el móvil si el navegador lo permite, suena un pitido corto generado con WebAudio (no hay ningún archivo de audio de por medio) y el mensaje cambia a «¡A por la siguiente!»; se cierra sola a los 10 segundos o al tocarla. La cuenta atrás se guarda en `localStorage` con la hora exacta de fin, así que sobrevive a recargar la página o cambiar de pestaña: siempre se recalcula contra el reloj, nunca contra un contador que el navegador pueda haber pausado. El interruptor «Temporizador automático» de la cabecera recuerda tu preferencia igual que en `localStorage`.

### Progresión sugerida (sin IA)

Debajo de «Última vez» aparece, cuando hay con qué compararla, una píldora con una carga sugerida para hoy y un botón **Usar** que rellena el formulario. La regla vive en `StrengthCalculator::suggestNextLoad()` y es fija, no un modelo: mira las series de trabajo (sin contar calentamiento) de la última vez que hiciste ese ejercicio y decide, en este orden:

1. **Sin sesión anterior** (o a peso corporal, sin carga externa) → no hay sugerencia.
2. **Alguna serie se quedó por debajo del mínimo del rango** → se repite el peso («consolida»).
3. **Todas llegaron al máximo del rango:**
   - con algún RPE ≥ 9,5 → se repite (llegaste, pero al límite);
   - con todos los RPE ≤ 8, o sin RPE anotado → **sube el peso**: +2,5 kg en ejercicios de tren superior, +5 kg en pierna, glúteo e isquiotibiales (según el grupo muscular del ejercicio);
   - con el esfuerzo entre medias → se repite una sesión más.
4. **En cualquier otro caso** (dentro del rango pero sin llegar todas al máximo) → se repite el peso y se busca agotar las repeticiones.

El rango de repeticiones sale del objetivo de la rutina (o se asume 8-12 si el ejercicio no viene de ninguna); el peso siempre se redondea a un múltiplo de 2,5 kg.

### Modo entreno

El botón **Modo entreno** de la cabecera (solo con JavaScript) agranda los controles de las series, añade botones **−2,5 / +2,5** junto al peso y **−1 / +1** junto a las reps, un botón **Repetir última serie** que copia peso, reps y RPE de la última fila registrada, y oculta lo secundario (añadir otro ejercicio, borrar el entreno, pie de página) para no distraer a media serie. Se recuerda en `localStorage` y se ve bien también en una pantalla de 500 px.

### Calculadora de discos

Bajo el peso, un botón **Discos** abre un panel con la barra (20 o 15 kg, a elegir, se recuerda) y los discos por lado necesarios con el juego estándar 25 / 20 / 15 / 10 / 5 / 2,5 / 1,25 kg, en fichas del color estándar de gimnasio (rojo, azul, amarillo, verde, blanco y negro). Se recalcula al escribir el peso, y si no es un peso alcanzable con ese juego de discos, lo dice («faltan 0,5 kg»). Es solo presentación: no cambia nada en el servidor.
## Resumen semanal por email

Quien tenga activado el aviso (**Perfil → Avisos**, activado por defecto) recibe un correo con lo de la semana: entrenos (número, volumen total, días), récords nuevos de 1RM estimado, media de kcal y macros frente al objetivo y días con comidas registradas, variación de peso (7 y 30 días) y 2-3 ideas para la semana que viene según reglas simples (si registraste comidas menos de 5 de 7 días, si entrenaste menos de 2 veces, si el peso se movió en la dirección contraria a tu objetivo...). El propio correo trae un enlace para darte de baja sin tener que entrar en la aplicación.

Es idempotente: la tabla `weekly_reports` (única por usuario y semana) impide mandar el mismo resumen dos veces si el cron se ejecuta más de una vez la misma semana.

### Programarlo

**Por SSH** (hPanel → Avanzado → Cron Jobs):

```
Minuto 0 · Hora 18 · Día * · Mes * · Día de la semana 0 (domingo)
php /home/uXXXXXXXX/domains/tudominio.com/fuerzalia/database/cron/resumen-semanal.php
```

**Sin SSH**, la misma tarea por URL. Añade a `config.php`:

```php
'security' => ['cron_token' => 'una-cadena-larga-y-aleatoria'],
```

Y programa en hPanel un cron con este comando en vez del anterior:

```
curl -s "https://tudominio.com/cron.php?tarea=resumen-semanal&token=esa-cadena"
```

Sin el token correcto, `public/cron.php` responde 404, igual que `diagnostico.php`.

---

## Logros

Insignias que se consiguen solas al entrenar, comer o pesarte: primer entreno, 10 y 50 entrenos, un nuevo récord de 1RM estimado, rachas de 7 y 30 días (entreno o comida registrados, la misma racha que ya muestra el inicio), comidas registradas en 7 días distintos, 10 pesajes y completar en 7 días todos los días de tu rutina activa.

Se comprueban justo después de guardar una serie, terminar un entreno, añadir una comida o anotar un peso (`app/services/AchievementService.php`); si se consigue alguno nuevo, aparece como mensaje de éxito. El inicio muestra las últimas conseguidas y un enlace a **/logros** con el catálogo completo, con las pendientes atenuadas. Ganar un reto con amigos añade además «Primer reto ganado».

---

## Perfil público

En **Perfil › Privacidad** puedes activar una página pública de solo lectura, sin necesidad de cuenta: `https://tudominio.com/u/tu-slug`. Eliges el nombre del enlace (de 3 a 30 caracteres, minúsculas, números y guiones) y qué se enseña, con una casilla por bloque:

- Tu racha de días seguidos y tus entrenos de los últimos 30 días.
- Tus récords personales (mejor peso y 1RM estimado de cada ejercicio).
- Tu rutina activa, en solo lectura.

**Nunca se enseña tu peso, tu diario de comidas ni ningún otro dato personal**, decidas lo que decidas mostrar. La página tiene su propia cabecera, sin el menú de la aplicación, con las etiquetas Open Graph para que se vea bien al compartir el enlace (incluida una tarjeta en PNG con los mismos datos públicos) y un botón para que quien la vea se cree su propia cuenta. Si desmarcas «Permitir que los buscadores la indexen», la página lleva `noindex`.

Si el perfil está desactivado o el slug no existe, `/u/{slug}` responde 404: no hay forma de distinguir «no existe» de «existe pero está oculto».

---

## Tendencia de peso

La gráfica de `/gym/peso` añade, junto a los pesajes reales (más tenues), una línea de tendencia: la media móvil de los últimos 7 días, **hacia atrás** (cada punto es la media de ese día y los anteriores dentro de una ventana de 7 días de calendario, con los datos que de verdad se registraron, sin rellenar huecos). Se calcula en PHP (`BodyWeight::movingAverage7()`) y es la que de verdad dice hacia dónde vas: el peso de un día suelto puede saltar por la retención de agua o la hora a la que te pesaste.

La estadística **«Tendencia 7 días»** compara la media móvil de hoy con la de hace una semana, y se colorea según tu objetivo: si quieres bajar de peso, que la tendencia baje es una buena señal (y al revés si tu objetivo es ganar músculo). En mantenimiento se deja neutra.

---

## Compartir tu semana

En **/compartir** puedes descargar (o compartir, si el navegador lo permite) una tarjeta en PNG con tu semana: kg levantados, entrenos, tu récord destacado y las kcal medias frente al objetivo (`GET /compartir/semana.png`). Se cachea en `storage/share-cards/` durante una hora; si no está o ha caducado se genera a través de la cola de trabajos (ver [Infraestructura](#infraestructura)) en el momento, sin hacer esperar a quien la pidió.

El botón «Compartir» usa `navigator.share()` con el archivo generado; en los navegadores que no lo admiten (sobre todo de escritorio) se queda oculto y solo se ve «Descargar», que es un enlace normal y funciona siempre.

**Tipografía:** el texto se dibuja con la fuente [Inter](https://github.com/rsms/inter) (licencia SIL Open Font License) en `public/assets/fonts/`. Si el hosting no tuviera la extensión FreeType de GD (`imagettftext`), cae a las fuentes internas de GD (`imagestring`): se ve peor —sin tildes correctas— pero la tarjeta se genera igual en vez de fallar. Hostinger trae GD completo de serie.

---

## Sin conexión

La aplicación registra un *service worker* (`public/sw.js`) que guarda en caché los estáticos (CSS, JS, iconos, manifest) y una página de respaldo (`/offline`). El HTML **nunca** se cachea: cada página lleva datos de un usuario y una sesión, y guardarla en el navegador sería dejarla al alcance de cualquiera y mostrar datos viejos. Las peticiones a `/api` y los POST tampoco pasan por caché.

Lo que sí funciona sin red es lo que importa en el gimnasio: si guardas una serie y no hay cobertura, `offline.js` la encola en IndexedDB, te lo dice con una barra («Guardado sin conexión: se enviará al recuperar la red») y la reenvía sola cuando vuelve la conexión, al recargar cualquier página o con *Background Sync* donde exista. Si la sesión ha caducado mientras tanto (419), la cola se conserva y se reintenta tras iniciar sesión.

**Al desplegar una versión nueva, sube la constante `VERSION` de `public/sw.js`** (basta con la fecha): así el navegador vuelve a bajar los estáticos y borra las cachés antiguas.

---

## Avisos en el móvil (push)

Notificaciones Web Push implementadas en PHP puro (`app/services/PushService.php`): VAPID (RFC 8292) y cifrado `aes128gcm` (RFC 8291) con la extensión `openssl`, sin librerías. La implementación está validada contra el vector de prueba del apéndice A del RFC 8291.

### Configuración

1. Genera las claves una sola vez: `php database/generar-vapid.php` (en local; sin SSH, ejecútalo en tu ordenador y copia el resultado) y pégalas en `config.php` bajo `'push'` (`public_key`, `private_key`, `subject` con un `mailto:` real). **No las cambies después**: todas las suscripciones dejarían de valer.
2. Importa `database/migrations/2026-09-11-avisos-push.sql` en instalaciones existentes.
3. Programa el cron de los avisos **cada hora**: `php /home/uXXXX/domains/tudominio.com/…/database/cron/avisos.php` o, sin SSH, `curl -s "https://tudominio.com/cron-avisos.php?token=TU_CRON_TOKEN"` (la misma `security.cron_token` que el resumen semanal; sin token responde 404).

### Número en el icono de la app

Con la app instalada en la pantalla de inicio, su icono enseña cuántas cosas tienes pendientes: solicitudes de amistad y mensajes del chat sin leer, las mismas que marca el menú (`navigator.setAppBadge()`, en `app.js`). El chat lo actualiza en vivo al leer. Lo entienden Chrome y Edge instalados y Safari en iOS 16.4 o posterior; en el resto la función no existe y no pasa nada.

### Qué recibe el usuario

Cada persona activa los avisos en **Perfil → Avisos en el móvil** («Activar avisos» pide permiso al navegador y guarda la suscripción; hay un botón de aviso de prueba). Elige la hora y qué quiere recibir:

- **«Hoy toca Día 2 · Empuje»** a la hora elegida, si le toca un día de rutina y aún no ha entrenado.
- **«¿Qué has comido hoy?»** a partir de las 20:00, si no ha registrado ninguna comida.
- **«¿Has bebido agua?»** a la hora elegida, si llevas menos de la mitad de tu objetivo diario.
- **«¡Objetivo de ayuno cumplido!»** en cuanto un ayuno abierto supera las horas de tu protocolo (una vez por ayuno, no por día).

Una vez al día por tipo (el de ayuno, una vez por ayuno). Las suscripciones que el navegador da de baja (404/410) se borran solas; las que fallan cinco veces seguidas, también.

En **iPhone** las notificaciones web requieren iOS 16.4 o superior y tener la aplicación **añadida a la pantalla de inicio** (desde Safari → Compartir → Añadir a pantalla de inicio); en el navegador normal no funcionan. En Android funcionan en Chrome directamente.

---

## Cambiar un ejercicio en mitad del entreno

¿Máquina ocupada, banco cogido o ese ejercicio hoy molesta? En cada ejercicio de la rutina, dentro del entreno, **«Cambiar ejercicio»** propone otros del mismo grupo muscular: primero los que ya has hecho (los conoces y hay historial para sugerirte peso), después los de otro material que el original (si la máquina está ocupada, la de al lado suele estarlo también) y luego el resto por nombre (`WorkoutSwapService::rank`).

- **Solo hoy** (por defecto): el hueco de la rutina conserva sus series, repeticiones y descanso, y la rutina no cambia; el próximo día vuelve el original. «Volver a…» lo deshace. Se guarda en `workout_swaps`.
- **También en la rutina**: el hueco pasa a ser el nuevo ejercicio para siempre; el esquema de progresión se queda, pero su estado se reinicia porque era del otro ejercicio.
- El plan de progresión del original no avanza el día que se cambia (no se ha entrenado) y el sustituto va con la sugerencia de carga de siempre.

Migración: `database/migrations/2026-11-18-cambiar-ejercicio.sql`.

## Superseries, calentamiento, notas y resumen del entreno

Cuatro cosas que se echaban de menos con la libreta en la mano.

### Superseries y circuitos

En el editor de la rutina, cada ejercicio tiene un campo **Superserie** con una letra (A, B, C, D). Los ejercicios **seguidos** con la misma letra forman un grupo: se ven unidos, con una línea naranja a la izquierda y la etiqueta «Superserie A · ejercicio 1 de 2». Una letra suelta, sin pareja, no hace nada.

Al entrenar, en cuanto anotas una serie del primer ejercicio del grupo la pantalla se va sola al siguiente (con JavaScript, desplazándose y poniendo el foco en el peso; sin JavaScript, el formulario vuelve directamente al ancla de ese ejercicio). El **descanso solo se propone al cerrar la vuelta**, es decir, tras la serie del último ejercicio del grupo. La letra viaja con la rutina cuando la duplicas o se la pasas a un amigo.

### Calentamiento en un toque

Junto a «Añadir serie» hay un botón **Calentamiento**. A partir del peso objetivo —el que tengas escrito en el campo de peso o, si está vacío, el que sugiere la progresión— propone la escalera de siempre: **40 % × 10, 60 % × 6 y 80 % × 3**, redondeado a 2,5 kg y con los discos por lado que hay que poner (la misma calculadora de discos del registro). Con «Registrar las 3 series» se guardan de golpe marcadas como calentamiento, así que no suman volumen ni cuentan para los récords. La regla también vive en el servidor (`WorkoutSummaryService::warmupSets()`).

### Notas por ejercicio

«Agarre estrecho, banco en 2». Cada ejercicio tiene una nota tuya que se escribe una vez y **acompaña a todos los entrenos**: se edita en línea desde la tarjeta del ejercicio (botón con icono, textarea, se guarda por `fetch` sin recargar) y se ve también en el catálogo de ejercicios. Guardarla vacía es la forma de borrarla. Tabla `exercise_notes`, una nota por usuario y ejercicio.

### Resumen al cerrar el entreno

Al pulsar «Finalizar entreno» ya no te quedas en la misma pantalla: vas a `/gym/entrenos/{id}/resumen`, con duración, series, volumen y **la comparación con el entreno anterior del mismo día de rutina** (flechas ↑↓ con el porcentaje). Si el entreno fue libre, se compara con el anterior que tampoco tuviera día.

Debajo salen los **récords del día**. Se detectan comparando lo de hoy con todo tu historial en ese ejercicio, y son de tres tipos: peso máximo de una serie (`weight`), mejor 1RM estimado (`e1rm`) y mayor volumen del ejercicio en una sesión (`volume`). La primera vez que haces un ejercicio no cuenta como récord. Se guardan en `personal_records` para que el catálogo de ejercicios y la pantalla de progreso los muestren sin recalcular nada, y se recalculan si reabres y vuelves a cerrar la sesión.

Si ha caído algún récord, la tarjeta del resumen suelta una lluvia de confeti hecha con CSS y JavaScript propios (sin librerías) que **no se pinta si el sistema pide menos movimiento** (`prefers-reduced-motion`). Y dos botones: «Compartir» (lleva a la tarjeta de la semana) y «Volver al gimnasio».

> En instalaciones que ya existían, importa `database/migrations/2026-09-12-gym-avanzado.sql`: añade la columna `superset_group` y las tablas `exercise_notes` y `personal_records`.
## Nutrición avanzada: micronutrientes, nevera y sugerencias

Tres cosas que se apoyan en lo que ya hay: los micronutrientes del día, un buscador de recetas
por lo que tienes en casa y los atajos de «sueles tomar a esta hora».

### Micronutrientes y avisos suaves

Los alimentos ya guardaban **fibra, azúcares, sal y grasa saturada** por 100 g: se rellenan solos
desde Open Food Facts (`fiber_100g`, `sugars_100g`, `salt_100g`, `saturated-fat_100g`) y a mano en
el bloque **Más detalles** al crear un alimento propio. Ahora cada entrada del diario **congela
también esos cuatro valores** (columnas `fiber_g`, `sugar_g`, `salt_g`, `saturated_fat_g` de
`meal_entries`), igual que ya congelaba las calorías y los macros, así que el historial no cambia
si mañana se corrigen los datos del alimento.

En el **Resumen del día** aparecen debajo de las barras de macros, en pequeño. Cuando un alimento
no trae el dato se guarda `NULL` (no cero) y la página lo dice: «3 entradas no traen estos datos,
así que la suma se queda corta». Es preferible a dar por buena una cifra corta.

Debajo salen, como mucho, unas pocas frases tranquilas del tipo «Hoy llevas bastante sal». Los
umbrales, para un **día completo** y una **persona adulta sana**, son las recomendaciones públicas de
la OMS y la EFSA (`app/services/NutrientAdvice.php`):

| Nutriente | Umbral | Cuándo avisa | Fuente |
|---|---|---|---|
| Sal | más de **5 g** al día | en cuanto se pasa | OMS (2023) |
| Azúcares | más de **50 g** al día | en cuanto se pasa | OMS (~10 % de 2000 kcal) |
| Grasa saturada | más del **10 % de las calorías** del día | en cuanto se pasa | OMS / EFSA |
| Fibra | menos de **25 g** al día | solo con el día hecho (a partir de las 20:00, o en un día pasado) | EFSA (adultos) |

La fibra solo se avisa al final del día a propósito: a media mañana decir que «falta fibra» no
significa nada. El porcentaje de saturadas se calcula con 9 kcal por gramo de grasa.

> **Esto no es consejo médico ni nutricional.** Son referencias generales de población adulta sana,
> no objetivos personales. Si tienes hipertensión, diabetes, embarazo, una patología renal o
> cualquier otra circunstancia, tus cifras son otras: pregúntale a tu médico o a un
> dietista-nutricionista colegiado. Fuerzalia no diagnostica ni trata nada.

### ¿Qué tienes en la nevera?

En `/nutricion/recetas`, un buscador donde escribes los ingredientes separados por comas (con
JavaScript se pintan como chips que se quitan con un toque; sin él es un campo de texto normal).

1. **Primero, tus recetas.** Se comparan los ingredientes con los de cada receta tuya usando
   `normalize_text()` (sin tildes ni mayúsculas) y por «contiene», así que «arroz» encuentra «Arroz
   basmati». Se ordenan por cuántas cosas aprovechan y, a igualdad, por lo poco que te falta.
2. **Después, la IA.** El botón **«Pedir ideas a la IA»** pide tres recetas con nombre, ingredientes
   en gramos, pasos breves y macros por ración, ajustadas a tu objetivo (déficit, mantenimiento o
   superávit). Tipo de uso `recipes` en `ai_usage_daily`, con límite diario `ai.daily_recipes_limit`
   (5 por defecto).
3. **Guardar una propuesta.** «Guardar como receta mía» la crea como receta propia: cada
   ingrediente se busca entre tus alimentos y los globales por nombre normalizado, y **el que no
   exista se crea como alimento propio** con los valores por 100 g que estimó la IA. Los totales se
   recalculan desde los ingredientes de la base, no desde lo que dijo el modelo. Repásalos: son una
   estimación.

### Sueles tomar a esta hora

Al abrir el diario o el buscador de alimentos aparece un bloque con los **6 alimentos o recetas que
más repites** en la comida que toca según el reloj (desayuno hasta las 11, comida hasta las 16,
snack hasta las 20, cena después), mirando los últimos **60 días**. Cada atajo añade la entrada de
un toque con tu cantidad habitual, que es la **mediana** de lo que sueles poner (no la media: un día
suelto de 500 g no debería mover el atajo).

Solo entran entradas que apuntan a un alimento o a una receta que siguen existiendo: lo estimado por
foto o tecleado a mano no se puede repetir de un toque. Los mismos datos se pueden pedir en JSON con
`GET /api/nutricion/sugerencias?tipo=breakfast|lunch|dinner|snack`.

### Al instalar

Importa `database/migrations/2026-09-12-nutricion-avanzada.sql` si ya tenías la base creada: añade
las cuatro columnas a `meal_entries` y el tipo `recipes` a los ENUM de `ai_conversations` y
`ai_usage_daily`. Las entradas anteriores se quedan con los micronutrientes a `NULL`.
## Registro de series por voz

En el registro de un entreno (`/gym/entrenos/{id}`), junto al formulario de «Añadir serie» aparece un botón de micrófono —**solo si el navegador tiene Web Speech API** (`window.SpeechRecognition` o `webkitSpeechRecognition`)—. Al pulsarlo escucha en español y entiende frases como:

- «ochenta y cinco por ocho» → 85 kg × 8 reps
- «85 por 8» → 85 kg × 8 reps
- «60 kilos 12 repeticiones» → 60 kg, 12 reps
- «ochenta y dos coma cinco kilos» → 82,5 kg
- «RPE 8» → RPE 8 (se puede combinar con lo anterior en la misma frase)

Lo entendido se muestra en un chip para confirmar («Añadir», que rellena el formulario y lo envía; o «Descartar»). Todo el parser vive en `public/assets/js/voz.js`, sin librerías: un intérprete de números en castellano (unidades, decenas, «y», y «coma»/«con» para decimales) más unas reglas para «peso POR reps», «kilos», «repeticiones» y «RPE». Tiene sus propios tests, que se ejecutan con `node public/assets/js/voz.js`.

**Compatibilidad comprobada:**

| Navegador | Funciona |
|---|---|
| Chrome / Edge (escritorio y Android) | Sí |
| Safari (macOS y iOS 14.5+) | Sí, con `webkitSpeechRecognition` |
| Firefox | No: no implementa el reconocimiento de voz de la Web Speech API, así que el botón no aparece |

---

## Agua

Tarjeta compacta «Agua» en el **inicio** y en el **diario de nutrición**, con una barra de progreso hacia tu objetivo diario (`water_goal_ml` en tu perfil, 2000 ml por defecto, editable en **Perfil → Datos y objetivo**) y tres botones: **+250 ml**, **+500 ml** y **deshacer último**. Se actualiza por `fetch` sin recargar la página (`POST /nutricion/agua`, `POST /nutricion/agua/deshacer`); sin JavaScript son formularios normales. Cada pulsación es una fila en `water_logs`, así que «deshacer» borra exactamente la última, no resta a ciegas.

Aviso opcional «¿Has bebido agua?» (**Perfil → Avisos en el móvil**): si a la hora que elijas llevas menos del 50 % del objetivo, te llega una notificación push. Lo decide el mismo cron de siempre (`database/cron/avisos.php`).

---

## Ayuno intermitente

Elige tu protocolo en **Perfil → Ayuno intermitente**: ninguno, 16:8, 18:6, 20:4 o personalizado (con las horas que quieras, de 6 a 48). En `/nutricion/ayuno` hay un botón grande **Empezar ayuno** / **Terminar ayuno** con un temporizador circular (JS propio, sin librerías) que muestra las horas transcurridas frente al objetivo, y el historial de tus últimos 14 ayunos con la duración y si llegaste al objetivo. Si tu protocolo no es «ninguno», el inicio enseña una tarjeta compacta con el estado.

Aviso push opcional al cumplir el objetivo de horas (activado por defecto, se apaga en **Perfil → Avisos en el móvil**): el cron comprueba los ayunos abiertos que ya superaron `target_hours` y que no se hayan avisado todavía (columna `notified_at` en `fasting_windows`), para no repetir el aviso cada hora.
## Modo entrenador

Si entrenas a otras personas, activa **Soy entrenador** en Perfil. Te aparece el apartado
**Clientes** en el menú, y desde ahí invitas a quien entrenas escribiendo su email.

Lo importante es que **nadie comparte nada sin decir que sí**:

1. Tú invitas por email. La persona tiene que tener ya una cuenta en Fuerzalia.
2. A ella le sale un aviso en su pantalla de inicio que le dice, con todas las letras, qué
   vas a ver: sus entrenos, sus comidas, su peso y su adherencia. Puede aceptar o decir que no.
3. Mientras no acepte, no ves absolutamente nada suyo.
4. Puede cortarlo cuando quiera desde **Perfil › Privacidad › Dejar de compartir**, y dejas
   de verlo al instante.

### Qué ves de cada cliente

En la lista, un **semáforo de adherencia** de los últimos 7 días: verde si va al día (75 % o
más), ámbar si flojea (40 % o más) y rojo si no hay actividad. El porcentaje mezcla a partes
iguales dos cosas: los entrenos hechos frente a los días que tiene su rutina, y cuántos días
ha apuntado algo de comer. Al lado, su último peso y cuánto ha variado en 30 días.

En la ficha de cada uno (`/entrenador/clientes/{id}`) tienes sus últimos entrenos con series y
volumen, la media de calorías y macros de la semana día a día, y su histórico de peso.

### Qué puedes hacer

- **Asignar rutina**: copia una rutina tuya a su cuenta. Es una copia de verdad: a partir de
  ahí es suya, la edita y la borra él, y tú no la tocas. Queda anotado en `routines.assigned_by`
  quién se la dio.
- **Asignar plan de dieta**: lo mismo con un plan tuyo (`diet_plans.assigned_by`). Le llega como
  borrador: activarlo lo decide él, que es quien come.
- **Nota para el cliente**: un mensaje corto que verá en su pantalla de inicio. No es un chat.
- **Tus apuntes**: notas privadas tuyas sobre esa persona. El cliente no las ve nunca.

Al asignar algo le llega un aviso push, si los tiene activados.

### Qué NO puedes hacer

No puedes editar ni un solo dato del cliente: ni sus entrenos, ni sus comidas, ni su peso. No
ves su contraseña, ni su clave de IA, ni su email (solo el que ya conocías, porque lo
escribiste tú al invitarle). Lo único que escribes en su cuenta son copias nuevas y notas.

---

## Panel de administración

En `/admin`, solo para cuentas con el rol `admin`. Se ve el **conjunto** de la instalación,
nunca los datos de una persona: no hay ninguna pantalla que muestre comidas, pesos o entrenos
de nadie en concreto.

Qué encontrarás:

- Usuarios totales y activos a 7 y 30 días (activo = ha registrado un entreno o una comida).
- Altas por semana, en una gráfica de barras de las últimas doce (SVG sencillo, sin librerías).
- Uso de IA de los últimos 30 días por tipo y por proveedor (Anthropic u OpenAI, según la clave
  que cada usuario tenga guardada en su perfil).
- Dispositivos con avisos push, tamaño y número de archivos de `public/uploads`, versión de PHP
  y de MySQL, y si el push está configurado.
- **Errores recientes**: las últimas 50 líneas de error del registro de la aplicación
  (`logs/app-AAAA-MM-DD.log`, un archivo por día). Las escribe el manejador global de errores
  de `config/bootstrap.php` cada vez que algo falla.
- La lista de usuarios, paginada y con buscador (`/admin/usuarios`), con el email enmascarado
  (`an•••••z@gmail.com`): rol, fecha de alta y último acceso.
- **Buscador de alimentos**: qué porcentaje de las búsquedas se resuelve sin salir a
  internet (base local o caché de 24h) frente a las que llaman a Open Food Facts.
- **Cola de trabajos**: pendientes por tipo, completados en 24 horas y los fallos
  definitivos (3 intentos agotados), con su mensaje de error.
- **Copias de seguridad**: la lista de las últimas copias de la base de datos, con enlace
  de descarga.
- **Auditoría** (`/admin/auditoria`): quién hizo qué —inicios de sesión, cambios de
  contraseña y de rol, exportaciones, claves de IA, modo entrenador—, con filtros por
  usuario, acción y fecha. Ver [Infraestructura](#infraestructura).

Sobre cada cuenta se puede **cambiar el rol** y **desactivarla** (deja de poder iniciar sesión;
`is_active = 0`). **No se puede borrar**: eso lo hace cada uno desde su propio perfil. Todas las
acciones llevan token CSRF y una confirmación, y no puedes tocarte a ti mismo ni dejar la
instalación sin ningún administrador.

### Cómo hacerte administrador

El rol `admin` no se puede pedir desde la aplicación a propósito. Se pone a mano en la base de
datos. En Hostinger: **phpMyAdmin › tu base de datos › pestaña SQL**, y ejecuta:

```sql
UPDATE users SET role = 'admin' WHERE email = 'tu@email.com';
```

Cierra sesión y vuelve a entrar: te aparecerá **Admin** en el menú. Para quitárselo a alguien,
lo mismo con `'user'` (o desde el propio panel, que es más cómodo).
## Cuerpo: medidas y fotos de progreso

`/cuerpo` (desde **Gym → Peso** y desde **Perfil**) es lo que la báscula no
cuenta: puedes pesar lo mismo en marzo y en junio y tener otro cuerpo.

**Medidas con cinta métrica.** Siete perímetros (cuello, pecho, cintura,
cadera, brazo, muslo y gemelo), todos opcionales: se anota lo que te
midas. Un registro por día; si guardas dos veces el mismo día, lo que
dejes en blanco **no borra** lo que ya hubiera. Debajo, la gráfica de la
medida que elijas (mismo estilo que la del peso) y el histórico completo.

**Porcentaje de grasa estimado.** Con el cuello y la cintura (más la
cadera en mujeres) y la altura del perfil se calcula por la fórmula de la
**Marina de Estados Unidos** (Hodgdon y Beckett, 1984). Se usa el último
valor de cada medida aunque vengan de días distintos. Es una
**estimación**: puede desviarse 3 o 4 puntos frente a un DEXA, y así se
dice en pantalla cada vez que aparece la cifra. Sirve para la tendencia,
no como dato clínico.

**Fotos de progreso, privadas.** Se suben en `/cuerpo/fotos` y se guardan
en `public/uploads/progreso/{user_id}/` con un nombre aleatorio de 32
caracteres y un `.htaccess` que **deniega todo** (ni listado ni acceso
directo). La única forma de verlas es `/cuerpo/fotos/{id}/ver`, que
comprueba la sesión y que la foto sea de quien la pide. Al guardarlas se
reducen a 1600 px de lado mayor y se recomprimen en JPEG al 82 %, lo que
además elimina los metadatos EXIF (incluida la ubicación). El tipo del
archivo se deduce de su contenido, no del nombre.

**Comparar.** En `/cuerpo/comparar` eliges dos fechas y las ves lado a
lado; con JavaScript aparece además un deslizador que funde una sobre
otra. Sin JavaScript la comparación lado a lado sigue funcionando.

Las fotos entran en la exportación de datos (`fotos.csv` como índice y las
imágenes en la carpeta `fotos/` del ZIP) y se borran del disco al borrar
la cuenta.

---

## Tu gasto real

La fórmula de Mifflin-St Jeor por el factor de actividad es una media de
población: no sabe cuánto te mueves fuera del gimnasio ni cómo es tu
metabolismo, así que suele fallar por 200 o 300 kcal. Con cuatro semanas
de datos tuyos se puede medir de verdad:

```
gasto real = calorías medias comidas - (Δpeso kg × 7700 / días)
```

`EnergyBalanceService` lo calcula cuando hay **al menos 21 días con
comidas apuntadas** en las últimas cuatro semanas y **dos pesajes
separados por 21 días o más**. Los pesajes de los extremos se suavizan con
la media de los tres más cercanos, porque el peso de un día suelto se
mueve medio kilo por el agua y la sal de la víspera.

La tarjeta «Tu gasto real» aparece en el **inicio** y en **Perfil**, con
la cifra, la confianza (alta, media o justa, según los días registrados) y
la comparación con la teórica. El botón **«Ajustar mi objetivo»** guarda
esa cifra en `user_profiles.real_tdee_kcal`, marca `use_real_tdee` y
recalcula calorías y macros desde ahí. Se puede volver a la teórica cuando
se quiera. La cifra se vuelve a estimar en el servidor al pulsar el botón:
no se toma del formulario, así que nadie puede fijarse el gasto que le
apetezca mandando un POST a mano.

---

## Mapa de calor anual

En `/gym/progreso`, un cuadrito por día del último año (53 semanas, de
lunes a domingo): cuanto más oscuro, más series hiciste ese día. Se ven de
un vistazo los meses buenos y los parones. Encima, la **racha actual** y
la **mejor racha** de días seguidos entrenando.

Es un SVG generado en PHP (`TrainingHeatmapService`), sin librería ninguna:
unos 370 rectángulos, unos pocos kB y funciona sin JavaScript. El texto de
cada día va en `<title>`, que es lo que enseña el navegador al pasar el
ratón y lo que lee un lector de pantalla. Los cuatro niveles de color
salen de variables CSS derivadas del color principal, así que el modo
oscuro se resuelve solo. En móvil el mapa se desplaza en horizontal y
arranca por los días recientes.

---

## Importar datos de otras aplicaciones

`/perfil/importar` trae tu historial desde fuera. Admite tres orígenes:

| Origen | Qué se lee |
| --- | --- |
| **Apple Salud** (`export.xml` o `export.zip`) | Peso (`HKQuantityTypeIdentifierBodyMass`, con kg, libras, stones o gramos), entrenos de fuerza (`HKWorkout`), que entran **sin series** y con el tipo de actividad como título, **cardio** (los `HKWorkout` de correr, bici, nadar, caminar, remo o HIIT entran en `activities` con distancia y calorías) y **sueño** (`HKCategoryTypeIdentifierSleepAnalysis`, agrupado por noche) |
| **Google Fit** (CSV de Takeout) | La columna de peso medio de cada día |
| **CSV de peso** | Dos columnas: fecha y kilos. Fecha como `2026-03-14` o `14/03/2026`, kilos con coma o con punto |

El XML se lee con `XMLReader`, **nodo a nodo**: el export de Apple de
alguien con años de datos pasa de 500 MB y con SimpleXML se comería toda
la memoria del hosting. Si subes el ZIP, el XML se saca a un temporal en
trozos de 256 kB.

Son **dos pasos**: primero se sube el archivo y se cuenta qué hay dentro
(cuántos pesos nuevos, cuántos ya tienes, de qué fecha a cuál) y solo al
confirmar se guarda. Los días que ya tengas anotados **no se tocan**: tus
datos mandan sobre los que llegan de fuera. Mientras lo revisas, el
archivo espera en `logs/importaciones/` (carpeta privada, fuera de
`public/`) y se borra al confirmar, al cancelar o a las seis horas.

El tamaño máximo se configura con `import.max_mb` en `config.php` (60 MB
por defecto) y **no puede saltarse el límite de PHP**: si necesitas más,
sube también `upload_max_filesize` y `post_max_size` en hPanel.

---

## Experiencia de uso: ejemplo, buscador, gestos y apariencia

Seis detalles que no añaden datos nuevos que registrar, sino que hacen más cómodo lo que ya hay.

### Una semana de datos de ejemplo

Una cuenta recién creada está vacía, y una app de seguimiento vacía no se entiende. Desde la bienvenida (`/bienvenida/datos`) y desde la tarjeta «Empieza bien» del inicio hay un botón **«Cargar una semana de ejemplo»** que rellena la cuenta con una rutina de tres días, cinco entrenos con sus series, siete días de comidas con alimentos reales del catálogo, cuatro pesajes, agua y un ayuno terminado (`DemoDataService`).

Todo lo que crea lleva la columna `is_demo = 1`, y eso significa tres cosas:

- Mientras haya datos de ejemplo, **sale un aviso en todas las páginas** («Estás viendo datos de ejemplo») con el botón **«Borrar los datos de ejemplo»** (`POST /demo/borrar`), que se lleva solo lo suyo y no toca nada de lo que hayas registrado tú.
- **No cuentan para los logros ni para los retos**: `AchievementService` y `ChallengeService` filtran por `is_demo = 0`. Nadie desbloquea «50 entrenos» por pulsar un botón.
- Volver a pulsar «Cargar» no duplica nada: si ya hay ejemplo cargado, no hace nada.

Si un día del ejemplo coincide con un peso que ya habías anotado, se respeta el tuyo (`body_weights` solo admite un peso por día).

### Probar sin cuenta

Debajo del formulario de `/login` hay un botón **«Probar sin cuenta»** (`POST /probar`) que crea al momento una cuenta de invitado ya llena —perfil completo con calorías objetivo, la bienvenida dada por hecha y la semana de ejemplo de arriba— y entra con ella. Sin email ni contraseña que inventar (`GuestAccountService`).

- **Caduca sola.** La columna `users.guest_expires_at` marca cuándo: a las 24 horas por defecto (`guest.hours` en `config.php`; `guest.enabled => false` quita el botón). Mientras dura, un aviso en todas las páginas dice cuánto le queda. Al pasar esa fecha `Auth::user()` ya no la acepta, y el cron de trabajos (`database/cron/trabajos.php` o `public/cron-trabajos.php`) la borra entera en su siguiente pasada, archivos incluidos (`AccountDeletionService`, el mismo que usa «Borrar mi cuenta»).
- **Salir la borra.** La contraseña es aleatoria y nadie la conoce, así que tras «Salir» no se podría volver a entrar: se borra en el acto.
- **Guardar mi cuenta** (`/probar/guardar`) la convierte en una normal con nombre, email y contraseña. Lo registrado se conserva y se elige si los datos de ejemplo se quedan o se borran.
- **Límites.** 5 cuentas por hora y por IP. El email es de un dominio reservado (`invitado.invalid`), así que nunca sale un correo hacia ella (ni el resumen semanal). No usa la clave de IA compartida del servidor (sí la suya, si la pega en el perfil) y no puede hacer nada que llegue a otras personas: solicitudes de amistad, perfil público, grupos, chat, tokens de API, cambiar la contraseña ni borrar la cuenta; todo eso lleva a «Guardar mi cuenta» (`Controller::requireRealAccount()`).

### Buscador global (⌘K / Ctrl+K)

La lupa de la barra superior —o el atajo **⌘K** en Mac y **Ctrl+K** en el resto— abre un cuadro de búsqueda que busca en vivo con `GET /api/buscar?q=`:

- **Pantallas de la app**: un índice estático con título y sinónimos, así que «báscula» o «kilos» llevan a `/gym/peso`, «macros» al reparto de macros del perfil y «acento» a Perfil › Apariencia.
- **Ejercicios** (catálogo y propios), **alimentos** (catálogo y propios), **recetas**, **rutinas**, **plantillas de comida** y **amigos**.

Los resultados salen agrupados por tipo, con un máximo de 6 por grupo, y la comparación pasa por `normalize_text()` (sin tildes ni mayúsculas). Es un `<dialog>` nativo: el navegador atrapa el foco y cierra con Escape; las flechas ↑ ↓ mueven la selección e Intro abre. Sin JavaScript la lupa es un enlace normal al buscador de alimentos.

### Estados de carga y gestos

- **Esqueletos** (`.skeleton`): las partes que se rellenan por `fetch` —los resultados del buscador, la tarjeta «Lo que sueles tomar» del inicio y las gráficas de progreso— enseñan bloques grises animados mientras llegan los datos, en vez de un hueco vacío que da la sensación de que algo ha fallado.
- **Transiciones entre páginas**: `@view-transition { navigation: auto }`. Los navegadores que no lo entienden navegan como siempre, sin error ni aviso.
- **Deslizar para borrar**: en móvil, arrastrar una fila hacia la izquierda descubre un botón rojo «Borrar». Vale para las series del entreno y para las entradas del diario. Es una utilidad genérica (`public/assets/js/gestos.js`): cualquier elemento con `data-swipe-delete="<selector del formulario de borrado>"` la hereda, y el gesto envía ese mismo formulario, con su confirmación y su token CSRF. Solo se activa en pantallas táctiles; con ratón sigue estando el botón de siempre.

### Tarjetas del inicio configurables

El inicio tiene una docena larga de tarjetas y no todo el mundo quiere las mismas arriba. El botón **«Personalizar inicio»** enciende un modo edición: cada tarjeta gana flechas para subirla o bajarla y un ojo para ocultarla, y en escritorio se pueden arrastrar (drag & drop nativo). Se guarda solo, sin botón de guardar, en `user_profiles.dashboard_layout` (JSON con `order` y `hidden`).

Cada tarjeta va envuelta en un `data-widget="<clave>"` y se registra en `DashboardWidgets::WIDGETS`; el interior de cada una lo sigue pintando su propio parcial. Una clave nueva aparece sola al final del orden guardado, así que añadir tarjetas no obliga a nadie a reconfigurar nada. Sin JavaScript, el botón ni se enseña y el inicio sale en su orden por defecto.

### Apariencia personalizable

En **Perfil › Apariencia** se eligen tres cosas, que se guardan en `user_profiles.appearance` (JSON):

| Ajuste | Valores |
|---|---|
| Color de acento | naranja (el de siempre), verde, azul, morado, rosa |
| Tamaño de letra | normal, grande, muy grande |
| Alto contraste | sí / no |

El layout los escribe como `data-accent`, `data-font-size` y `data-contrast` en `<html>` **antes de pintar**, así que no hay parpadeo. Cada acento solo redefine `--color-primary` y sus derivadas (sección 20 de `main.css`), con su versión clara y su versión oscura: botones, enlaces, anillos y gráficas lo siguen solos, porque `charts.js` lee el color primario del tema activo. Con un acento distinto del de serie, el `theme-color` de la barra del navegador también lo sigue.

`theme.js` guarda una copia en `localStorage` para las pantallas sin sesión (login, registro): ahí no hay perfil que consultar y, sin esa copia, la pantalla de entrada se vería con los colores de serie.

### Usabilidad en el móvil

Criterios que sigue la interfaz, por si se añade algo nuevo:

- **Lo de cada día, primero.** El inicio enseña de serie solo las tarjetas del día a día; las demás (`DashboardWidgets::DEFAULT_HIDDEN`: recuperación, cardio, récords, logros…) empiezan ocultas y el pie del inicio dice cuántas hay y abre «Personalizar inicio». En el diario, el resumen va en dos filas (calorías y, debajo, proteína · hidratos · grasa) y las comidas van antes que el agua y la cafeína.
- **Los avisos se ven siempre.** Los mensajes de «hecho» o de error flotan sobre la barra inferior (`.toasts`), porque tras guardar la página suele saltar al ejercicio o a la comida y un aviso arriba del todo no se veía.
- **Una sola fila para lo secundario.** Las herramientas de cada ejercicio del entreno (Cambiar · Técnica · Nota) son botones pequeños en una fila, y los accesos del diario (plan semanal, recetas, plantillas…) se deslizan en una sola línea en el móvil.
- **El botón que más se pulsa, el más grande.** En el móvil, «Añadir serie» va primero y a todo el ancho.
- **Anotar una serie sin teclado.** En pantallas táctiles, peso y repeticiones llevan debajo −2,5 / +2,5 kg y −1 / +1, y «Repetir última serie» aparece en cuanto hay alguna; antes solo se veían en «modo entreno».
- **Sin botones que sobran.** Elegir la fecha del diario ya cambia de día (`data-autosubmit`); «Salir» vive en la hoja «Más» del móvil, no en la barra superior.
- **Añadir comida en un panel inferior.** En el móvil, «Añadir a desayuno» (y al resto de comidas) sube como hoja desde abajo (`details.sheet`, `setupSheets()` en `app.js`): fondo oscurecido, el foco ya en el buscador, se cierra tocando fuera, con su botón o con Escape, y la página no se mueve detrás. En escritorio se despliega en la página. Sin JavaScript sigue funcionando como un desplegable.
- **Deslizar para cambiar de día.** En el diario, un deslizamiento horizontal claro pasa al día anterior o al siguiente (`data-swipe-nav`, `gestos.js`); no cuenta si empieza en una fila de deslizar para borrar, un campo o algo con scroll propio.
- **Lo que se consulta a veces, plegado.** En el entreno, el historial y los récords de cada ejercicio van en «Récords e historial», con el mejor récord a la vista en el propio botón.
- **Un vacío propone el siguiente paso.** «Aún no has registrado ningún entreno» lleva su botón para registrarlo; las comidas vacías no pintan recuadro, porque el botón de añadir ya lo dice.
- **Confirmar con una ventana propia, no la del navegador.** Todo formulario con `data-confirm` abre una ventana de la app (en el móvil, abajo, a mano del pulgar) con el botón diciendo lo que va a pasar («Sí, borrar», «Sí, quitar», «Sí, salir») y el foco en «Cancelar». Funciona también con los formularios que se pintan después por JavaScript; sin `<dialog>`, vuelve a `window.confirm`. `data-confirm-ok` cambia el texto del botón.
- **Deshacer mejor que preguntar.** Borrar una entrada del diario, un peso, unas medidas, una actividad de cardio, una noche de sueño o una serie del entreno no pregunta: el aviso trae «Deshacer» durante 10 minutos y la fila vuelve tal cual era (`UndoService`, `POST /deshacer`). La serie se borra sin recargar y vuelve a su número, corriendo las de detrás; su aviso lo pinta `Fuerzalia.toast()` (app.js), el mismo aviso flotante que los de la página, para cualquier acción hecha con `fetch`. Solo admite las tablas de su lista, solo la fila de quien la borró y una sola vez. Para añadir otro borrado: leer la fila, borrarla y llamar a `UndoService::remember('tabla', $fila)` (con `false` de tercer argumento si la página pinta su propio aviso).
- **El botón que se pulsa dice que está trabajando.** Al enviar, el botón pulsado (no el primero del formulario) se desactiva y muestra una ruedita sin perder su icono; si se vuelve atrás con el navegador, se restaura.
- **Nada pegado ni solapado, en ningún ancho.** `tools/revisar-maquetacion.js` detecta solapes, controles a menos de 4 px, texto que se sale de su caja o queda cortado y páginas que se desplazan de lado. La revisión del 22-11-2026 lo pasó por 35 pantallas a 320, 375, 414, 768 y 1280 px, y además con todos los desplegables abiertos y con la letra «Muy grande», hasta dejarlo a cero; después, 36 pantallas más de detalle (grupo, resumen de entreno, informe, recetas, dietas, fotos, atajos, administración…) y las de sin sesión (entrar, registro, recuperar, perfil público). Reglas que salieron de ahí: columnas de rejilla con `minmax(0, 1fr)` (un `1fr` a secas no encoge por debajo de su texto), `fieldset { min-width: 0 }`, botones que pueden partir su texto, cifras en rejilla `auto-fit` con mínimo y tamaño ajustado a su caja (`cqi`), y en tableta táctil el formulario de serie en dos columnas anchas. Con letra grande: los controles de las barras superior e inferior tienen tamaño fijo (44 px; etiquetas de la barra inferior a 11,5 px, como en iOS/Android) y las rejillas de botones usan un mínimo en `rem`, así que con letra grande pasan a menos columnas en vez de desbordarse.
- **Escribir con el teclado abierto.** En pantallas táctiles, mientras un campo de texto o número tiene el foco, la barra inferior se esconde (`:root.is-typing`, `setupTypingMode()` en `app.js`) para que no quede encima del teclado ni tape el campo; vuelve al salir del campo.
- **Objetivos táctiles.** Las casillas de los interruptores no encogen junto a textos largos y «Discos» tiene 32 px de alto.
- **El alta, sin distracciones.** Durante la bienvenida (`activeNav = 'onboarding'`) solo se ve el logo: sin barra inferior ni buscador, para que nadie se salga a medias. Un indicador de cuatro pasos en una fila (datos → objetivo → pesos → rutina) marca dónde estás, también en el test de fuerza; saludo neutro con el nombre de pila y el sexo no viene marcado de serie. Al terminar, «Empieza bien» enseña primero lo que falta.
- **Móvil en horizontal.** En pantallas bajas tumbadas (≤ 500 px de alto) la barra superior deja de ser fija y la inferior queda en iconos de 44 px: en un móvil de 360 px el contenido gana ~85 px de alto.
- **Nada se sale de la pantalla.** Revisar `document.documentElement.scrollWidth` a 375 px: un solo elemento que desborda hace que toda la página se desplace de lado.
- **Cambiar de página sin esperar.** Cada página anuncia unas reglas de precarga (cabecera `Speculation-Rules` → `public/precarga.php`): en Chrome, la página de un enlace se pide en cuanto el dedo lo toca y al soltar ya está (en local, de ~900 ms a ~20 ms). Solo al tocar (`conservative`), para que nunca se enseñe una copia vieja, y nunca enlaces que hacen algo al abrirse (baja de correos, unirse a un grupo, descargas) ni la API; un enlace se excluye con `data-no-prefetch`. Una precarga no rota la sesión ni gasta los avisos pendientes (`Session::isPrefetch()`, que lee `Sec-Purpose`).
- **Que se sienta como una app.** Al cambiar de apartado en el móvil la pastilla de la barra inferior se desliza al nuevo icono y la cabecera y la barra se quedan quietas (transición entre páginas con `view-transition-name`); las tarjetas entran escalonadas, las barras de macros crecen desde cero y las cifras del día cuentan hasta su valor (`setupCountUp()`; vale cualquier elemento con `data-count-up`); los botones se hunden al pulsarlos y en Android los controles principales dan una vibración muy corta (`setupHaptics()`). Todo se apaga con `prefers-reduced-motion`.
- **Elegir día de un toque.** El diario de comidas lleva arriba la semana como una tira de siete días con un anillo de las calorías de cada uno; el calendario (para saltar más lejos) es un icono que abre el selector del sistema (`[data-date-picker]`). En «Empezar entreno» cada día de rutina es un botón que lo empieza directamente, con el que toca primero; la fecha de un entreno pasado va plegada.
- **Cambiar el entreno que toca.** Debajo de «Empezar entreno», la tarjeta «Hoy» enseña los demás días de la rutina como botones («¿Hoy prefieres otro?»): tocaba empuje y haces tirón con un toque. También «Libre» y «Otra rutina o fecha».

### Diseño «Patio» (diciembre de 2026)

La interfaz sigue el sistema «Patio», diseñado en el lienzo «Fuerzalia · rediseño» de Claude Design (hojas «Sistema · Fundamentos», «Sistema · Componentes» y unas 130 pantallas).

- **CSS en capas.** `main.css` es la base de siempre. `patio.css` se carga detrás y la pisa: tokens, fuentes, componentes comunes y estructura de página. Cada parte de la app tiene su archivo `patio-<parte>.css` (inicio, entreno, comida, acceso, gym, cuerpo, ia-perfil, social), que `layouts/header.php` carga solo con un `glob`.
- **Tokens.** `--bg`, `--sf` (superficie), `--ln`, `--tx`, `--mu`, `--tint`, `--acc` (relleno), `--acc-ink` (acento como texto, 4,5:1), `--acc-strong`, estados (`--ok`, `--warn`, `--err`…), invertidos (`--inv`), radios 10/14/18/22/28 y tiempos 120/220/600 ms. Cambian con `data-theme`, `prefers-color-scheme`, `data-accent` (azul cielo por defecto; naranja, verde, morado y rosa), `data-font-size` y `data-contrast`. Las variables antiguas (`--color-*`) apuntan a los tokens nuevos con `:root:not(#_)`, para ganar a las reglas de tema de `main.css`.
- **Letra.** Bricolage Grotesque (títulos y cifras) y Figtree (texto), en woff2 variable desde `public/assets/fonts` (licencia OFL); la CSP no deja cargar Google Fonts.
- **Estructura.** En el móvil, la cabecera y la barra inferior flotante solo salen en las pantallas principales (`/`, `/gym`, `/nutricion`, `/ia`, `/gym/progreso`, `body.is-tab`). Las demás (`body.is-sub`) traen su propia cabecera con «volver» (`back_link()`, botón de 44 px). El registro del entreno es `body.is-focus`, sin navegación. En escritorio la navegación va en una fila de 72 px con el buscador (Ctrl K) y el contenido mide 1200 px como mucho.
- **Teclado.** Hay `interactive-widget=resizes-content` en la meta viewport. En iOS, `app.js` mide con `visualViewport` lo que tapa el teclado y lo deja en `--kb`; `.patio-dock` (el botón principal de un formulario) sube con él y la barra inferior se esconde.
- **Iconos.** `icon()` usa primero los del diseño (`$patio` en `helpers.php`): línea, 24 × 24 y trazo 1,9.

### Accesibilidad

Lo que la app cuida para que se pueda usar con teclado, lector de pantalla o poca vista:

- **Contraste WCAG AA** (4,5:1 en texto normal) en los dos temas y con los cinco acentos. `tools/revisar-contraste.js` lo comprueba mezclando los fondos semitransparentes como el navegador (pásalo en claro y oscuro, con los desplegables abiertos y con las transiciones desactivadas si la pestaña está en segundo plano). En oscuro, el gris apagado es `#a7b0bc` para aprobar también sobre los fondos tintados de acento, y la explicación de una opción elegida usa el gris secundario. El naranja de los botones y enlaces es `#c2410c`: el naranja vivo de la marca (`#e8590c`) solo daba 3,6:1 con texto blanco, así que se queda en el logo y el icono de la app. El texto sobre color principal o de error usa `--color-primary-text` / `--color-error-text`, que en el tema oscuro es casi negro, nunca un blanco fijo.
- **Formularios**: `app.js` (`linkFieldMessages`) liga a cada campo su error y su ayuda con `aria-describedby`, marca el campo con `aria-invalid` y, si la página vuelve con errores, pone el foco en el primero. Todas las etiquetas están asociadas a su campo.
- **Avisos**: los de error y advertencia usan `role="alert"`; los de «hecho», `role="status"`, que se anuncia sin interrumpir. Estos últimos se van solos a los 6 s, pero no mientras el ratón o el foco estén encima.
- Enlace «Saltar al contenido», foco visible en todo lo que se pulsa, iconos decorativos ocultos al lector, `prefers-reduced-motion` respetado y, en **Perfil › Apariencia**, letra más grande y alto contraste.
## Metas

En `/metas` pones una meta explícita con un asistente sencillo: qué
quieres conseguir (peso, un peso o 1RM en un ejercicio, entrenos por
semana, una racha de días, la cintura o un número personalizado), el
valor objetivo y una fecha límite (directa, o «dentro de N semanas»).

El progreso se calcula solo, con datos que ya existen: para el peso es
la media de los últimos 7 días, para un ejercicio el mejor 1RM o peso
registrado, para entrenos por semana la media móvil de las últimas 4
semanas, y para la racha los días seguidos con un entreno o una comida
registrados. Un número personalizado se actualiza a mano desde la
propia ficha de la meta.

Con las últimas 4 semanas de datos se ajusta una **regresión lineal**
(`LinearRegression`, sin librerías) para proyectar cuándo se llegará al
objetivo al ritmo actual («a este ritmo llegas el 14 de diciembre, 13
días tarde») y un semáforo verde/ámbar/rojo. La ficha de cada meta
(`/metas/{id}`) dibuja una gráfica SVG generada en PHP con la línea
real, la del objetivo y la proyectada. La meta más próxima aparece
también como una tarjeta en el inicio.

Cuando se cumple, se concede el logro «Meta cumplida» y un aviso push;
si te desvías más de un 15 % durante al menos 2 semanas, aparece un
aviso en el inicio con una sugerencia concreta (ajustar las calorías,
añadir un entreno...). Todo esto se revisa una vez al día desde el cron
`avisos.php` (`GoalService::refreshAll()`), que también marca como
falladas las metas cuya fecha límite ya ha pasado sin cumplirse.

## Informes mensuales

`/informes` lista los meses con datos disponibles; `/informes/{aaaa-mm}`
es el informe de ese mes: entrenos, series y volumen, récords
conseguidos, evolución del peso y las medidas, media de calorías y
macros y días registrados, agua, sueño (si la instalación tiene esa
tabla), logros conseguidos y el avance de tus metas. Es una página
aparte, sin el menú de la aplicación, con CSS `@media print` para que
salga limpia al imprimir o guardar como PDF desde el navegador
(Ctrl/Cmd+P).

El botón **Descargar PDF** genera, además, un PDF real en el servidor
con `PdfWriter`: una implementación mínima de PDF 1.4 en PHP puro (sin
librerías), con texto en Helvetica, líneas y rectángulos de color para
las barras de macros, y varias páginas si hace falta.

Si tienes un entrenador activo, el botón **Enviar a mi entrenador**
apunta el informe en `shared_reports`; el entrenador lo ve en la ficha
del cliente (`/entrenador/clientes/{id}`) y puede abrirlo desde ahí. El
resumen semanal por correo enlaza al informe del mes cuando la semana
que resume es también la última del mes.
## Chat con tu entrenador

El entrenador y su cliente hablan en la misma página, cada uno desde su
lado: el entrenador en `/entrenador/clientes/{id}/chat` y el cliente en
`/mi-entrenador`. Es una conversación normal, con burbujas, la fecha
separando los días y un aviso de «leído».

**Solo hablan los dos de una relación activa.** Todo pasa por
`ChatService::relationFor()`, que devuelve la conversación únicamente si
quien pregunta es el entrenador o el cliente de esa relación. Un tercero
recibe un 403 tanto en la página como en el endpoint JSON, y si
cualquiera de los dos corta la relación el chat se cierra al instante
para ambos.

**Funciona sin JavaScript**: el formulario hace POST y recarga. Con
JavaScript, `chat.js` envía por `fetch` y pregunta por mensajes nuevos
cada 15 segundos con `GET /api/chat/{relacion}/desde/{id}`, **solo
mientras la pestaña está a la vista** (nada de sondear una pestaña de
fondo). Al volver a la pestaña se actualiza sin esperar al siguiente
turno.

**Tarjetas adjuntas.** Puedes adjuntar una foto de progreso tuya o un
entreno tuyo; no se copia nada, se guarda el id y se pinta una tarjeta.
Las fotos de progreso siguen siendo privadas: la del chat se sirve por
`/chat/{relacion}/foto/{id}`, que comprueba que esa foto se adjuntó de
verdad en esa conversación. Ver una foto del chat no da acceso a
ninguna otra.

**Avisos.** Cada mensaje avisa al otro por push, pero **como mucho uno
cada 10 minutos por conversación** (`coach_clients.last_push_at`):
escribir cinco frases seguidas no debe convertirse en cinco vibraciones.
Los mensajes sin leer se ven en el menú y en la pantalla de inicio.

---

## Programas de varias semanas y check-in

Un **programa** es un bloque de 4 a 12 semanas del entrenador
(`/entrenador/programas`) en el que decide qué rutina suya toca cada
semana. Puede repetir la misma rutina varias semanas y cambiar solo la
**nota de progresión** («+2,5 kg en básicos»), y marcar en qué semanas
quiere check-in.

Se asigna a un cliente **de golpe**: al asignarlo se le copia ya la
rutina de la semana 1 a su cuenta, marcada como activa. A partir de ahí
manda el calendario: **cada lunes** el cron `database/cron/avisos.php`
llama a `ProgramService::advance()`, que sube la semana, copia la rutina
que toca y le avisa por push con la nota de progresión. Al pasarse de la
última semana el programa se da por terminado; si la relación con el
entrenador se corta, se cancela solo.

Como todo lo del modo entrenador, **lo que llega al cliente son copias
suyas**: puede editarlas y borrarlas, y el entrenador no las toca.

El **check-in semanal** es un formulario de un minuto que el cliente
rellena desde su inicio cuando le toca (`/mi-programa/checkin`): su peso
y cuatro escalas del 1 al 5 (energía, sueño, hambre y adherencia), unas
notas y, si quiere, fotos de progreso que ya tenga. El entrenador los ve
todos en la ficha del cliente, con la tendencia entre el primero y el
último, y contesta por el chat.

`advance()` es **idempotente por fecha** (`last_advanced_on`): da igual
que el cron pase cada hora, solo la primera pasada del lunes hace algo.

---

## Grupos

Un sitio privado para los tuyos: «Los del gym de las 7».

- **Tablón** (`/grupos/{slug}`): publicas un texto y, si quieres, una
  tarjeta con tu último entreno, un récord tuyo o el resumen de tu
  semana. Hay «me gusta».
- **Retos de grupo**: los retos de siempre (`ChallengeService`) con
  `group_id`. Entran todos los miembros automáticamente, sin
  invitaciones que aceptar, y quien llega después se apunta a los que
  estén en marcha.
- **Ranking privado del mes**: entrenos de este mes y racha de días
  seguidos. **Cada uno puede quitarse** con un botón; quien se quita no
  aparece ni con un hueco.
- **Invitación por enlace**: `/grupos/unirse/{code}`. El dueño puede
  generar un código nuevo (el enlace anterior deja de valer) y sacar a
  quien haga falta. Un grupo «privado» no admite entrar por enlace ni
  aunque lo tengas.
- **Moderación mínima**: cada cual borra lo suyo; el dueño y los
  administradores, lo de cualquiera.

**Nada de un grupo se ve sin sesión y sin ser miembro.** No hay ninguna
ruta pública: `GroupController::requireMember()` responde 403 sin
confirmar siquiera que el grupo exista.
## Cardio y actividades

`/gym/cardio` es para lo que se mide en minutos y kilómetros, no en
series: correr, bici, nadar, caminar, remo y HIIT. Va en una tabla
propia (`activities`) a propósito: meter eso en `workout_sessions`
dejaba media tabla vacía en cada fila.

El registro rápido pide lo mínimo (tipo, duración) y admite lo demás
como opcional: distancia, pulso medio, calorías y notas. Con la
distancia se calcula el **ritmo** (min/km) y se afina la estimación de
calorías.

### Cómo se estiman las calorías (tabla de MET)

Si no anotas las calorías, se estiman con la fórmula clásica del
compendio de actividad física:

```
kcal = MET × 3,5 × peso(kg) / 200 × minutos
```

(3,5 ml de oxígeno por kilo y minuto es 1 MET; cada litro de oxígeno son
unas 5 kcal, y 3,5/1000 × 5 = 1/200.) El peso es el último que tengas
anotado; si no hay ninguno, se usan 70 kg y se te avisa en la propia
página.

Los valores salen del **Compendium of Physical Activities** (Ainsworth y
otros, 2011), simplificado a tramos de ritmo. Cuando hay distancia se usa
el tramo que toque; cuando no la hay, el valor medio de la actividad
(`MetCalculator::DEFAULT_MET`).

| Actividad | Ritmo | MET |
| --- | --- | --- |
| **Correr** | < 8 km/h | 8,0 |
| | 8 – 9,7 km/h | 9,8 |
| | 9,7 – 11,3 km/h | 11,0 |
| | 11,3 – 12,9 km/h | 11,8 |
| | 12,9 – 14,5 km/h | 12,8 |
| | > 14,5 km/h | 14,5 |
| **Bici** | < 16 km/h | 4,0 |
| | 16 – 19,3 km/h | 6,8 |
| | 19,3 – 22,5 km/h | 8,0 |
| | 22,5 – 25,7 km/h | 10,0 |
| | > 25,7 km/h | 12,0 |
| **Caminar** | < 4 km/h | 2,8 |
| | 4 – 5,5 km/h | 3,5 |
| | 5,5 – 6,5 km/h | 5,0 |
| | > 6,5 km/h | 7,0 |
| **Nadar** | < 2 km/h | 5,8 |
| | 2 – 3 km/h | 8,3 |
| | > 3 km/h | 10,0 |
| **Remo** | < 9 km/h | 4,8 |
| | 9 – 12 km/h | 7,0 |
| | > 12 km/h | 8,5 |
| **HIIT** | (sin ritmo) | 8,0 |
| **Otra** | (sin ritmo) | 5,0 |

Valores medios cuando no hay distancia: correr 9,8 · bici 8,0 · nadar
8,3 · caminar 3,5 · remo 7,0 · HIIT 8,0 · otra 5,0.

Es una **estimación**: dos personas del mismo peso corriendo lo mismo no
gastan exactamente igual. Si tu reloj te da una cifra, anótala: la tuya
manda sobre la estimada.

### La recomendación de la OMS

La tarjeta del inicio y el resumen de `/gym/cardio` comparan los minutos
de **esta semana** (de lunes a hoy) con los **150 minutos** semanales de
actividad moderada que recomienda la OMS. No es una nota ni un castigo:
el texto lo dice así, y andar deprisa cuenta.

### Deduplicación

`activities.external_id` es único por usuario. Ahí va el identificador
del registro en el origen: el UUID de Health Auto Export, o —cuando el
`export.xml` de Apple no lo trae, que es lo normal— un identificador
estable calculado a partir del tipo y las fechas de inicio y fin. Importar
dos veces el mismo archivo, o que un Atajo se dispare dos veces, no
duplica nada.

---

## Sueño y recuperación

`/salud/sueno` guarda **una fila por noche** (`sleep_logs`). La fecha es
el día en que **termina** la noche: si te acuestas el lunes y te levantas
el martes, la fila es del martes. Es el criterio de Apple Salud y el que
espera cualquiera al mirar «cuánto dormí anoche».

Anotarlo es rápido: la hora a la que te acostaste, la hora a la que te
levantaste y cómo te has levantado (de 1 a 5). De ahí salen los minutos
en la cama, y los minutos dormidos se estiman descontando un 8 % (lo que
se tarda en caer y lo que se pasa despierto sin enterarse). Si tienes un
reloj que lo mide, hay un desplegable para poner los minutos exactos,
el sueño profundo y el REM, y entonces mandan esos.

La **tarjeta de recuperación del inicio** enseña el formulario por la
mañana si esa noche aún no está anotada, y en cuanto lo está, la nota.

### Cómo se calcula la nota de recuperación

`RecoveryService::score()` devuelve un 0-100 con etiqueta y consejo. La
regla es fija y explicable, sin IA:

1. **Nota de sueño**: 0 puntos con 4 horas o menos, 100 con 8 o más,
   lineal en medio.
2. **Nota de sensación**: 1 → 0 puntos, 5 → 100.
3. Si hay las dos, se mezclan **60 % horas y 40 % sensación**: se pueden
   notar bien cinco horas y aun así rendir peor.
4. **Castigo por la carga de ayer**: hasta 20 puntos por las series de
   trabajo (tope en 25 series) y hasta 10 por los minutos de cardio
   (tope en 90 min).

| Nota | Etiqueta |
| --- | --- |
| 75-100 | Buena |
| 50-74 | Normal |
| 25-49 | Justa |
| 0-24 | Baja |

Sin nada anotado **no se inventa una nota**: se dice que falta el dato.

### Qué cambia cuando la recuperación es baja

Por debajo de 50, `StrengthCalculator::applyRecovery()` coge la
sugerencia de carga del entreno y:

- convierte una subida en «repite el peso»;
- recorta un **5 %** la carga sugerida, redondeando al disco de 2,5 kg
  (nunca por debajo de un disco);
- y reescribe el motivo para que se lea por qué:
  «**Has dormido 5,0 h: hoy repite el peso**».

El mismo aviso aparece arriba de la pantalla de entreno. Sin sueño
anotado no se toca nada: no se penaliza a nadie por no rellenar un
formulario.

### Sueño y volumen en Progreso

`/gym/progreso` compara el volumen medio de las semanas en que duermes
**más de 7 h** con el de las semanas en que duermes menos, y lo dice en
una frase: «las semanas que duermes más de 7 h levantas un X % más».

Es una comparación de medias, no una regresión: con diez o quince
semanas de datos, una correlación estadística sería darle una precisión
que no tiene. Hacen falta al menos **dos semanas de cada tipo** para que
aparezca.

---

## Ciclo menstrual (opcional)

Viene **apagado**. Se enciende en **Perfil → Salud**, y solo entonces
aparece `/salud/ciclo` y se guarda algo. Lo único que se guarda son las
fechas de inicio y fin de cada regla (`cycle_logs`).

La fase se estima por calendario, no por análisis: se calcula la
duración media de los últimos ciclos (los días entre el inicio de una
regla y el de la siguiente, descartando los intervalos imposibles y
usando 28 días mientras no haya dos reglas anotadas) y se cuenta desde el
último inicio. La fase lútea son los últimos 14 días, que es la parte
estable de cualquier ciclo; la ovulación, la ventana de ±2 días
alrededor.

| Fase | Cuándo | Qué se dice |
| --- | --- | --- |
| Menstrual | los días de la regla | puedes notar menos energía; moverte suave también cuenta |
| Folicular | hasta unos días antes de ovular | suele ser cuando mejor responde la fuerza |
| Ovulatoria | ±2 días de la ovulación | fuerza en su punto alto, ojo con la técnica |
| Lútea | hasta la siguiente regla | es normal notar menos fuerza y más retención de agua: **la báscula puede subir 1-2 kg y no es grasa** |

Se enseña **discretamente**: una línea en el inicio y otra arriba del
entreno, sin alarmas ni colores de emergencia. En fase lútea, el aviso de
tendencia de peso de `/gym/peso` añade una coletilla explicando que parte
de la subida es agua y que conviene comparar con el mismo momento del
ciclo anterior.

Si hace más de un ciclo y medio de la última regla anotada, **no se
adivina** nada: se pide anotar la siguiente.

Esto no lo ve nadie más: ni tu entrenador, ni el perfil público, ni las
tarjetas que se comparten. Apagar el interruptor no borra lo anotado
(para eso están los botones de borrar de la propia página).

---

## Conectar con Salud de iOS

`Perfil → Conexiones` (`/perfil/conexiones`) crea **tokens personales**
con los que el iPhone manda datos a Fuerzalia sin abrir la aplicación:
desde un **Atajo de iOS** o desde **Health Auto Export**.

### Tokens

- Del token solo se guarda el **SHA-256** (tabla `api_tokens`). El valor
  completo se enseña **una sola vez**, al crearlo. No se usa
  `password_hash()` porque el secreto lo generamos nosotros con 32 bytes
  aleatorios y hace falta poder buscarlo por un índice único; con bcrypt
  habría que probar fila a fila en cada petición.
- Un token solo puede **escribir** estos datos en tu cuenta: no lee nada
  ni toca tu perfil.
- Máximo **10 tokens activos** por persona. Revocar uno corta ese
  dispositivo al instante.
- **«Probar conexión»** comprueba un token pegado: si vale, de quién es,
  cuándo se usó y cuántas peticiones le quedan. Se hace en el propio
  servidor, sin salir a la red (un hosting compartido no se puede llamar
  a sí mismo de forma fiable).
- Límite: **120 peticiones por hora y token**. La ventana se abre con la
  primera petición y se reinicia sola; un 429 trae `Retry-After`.

`/perfil/conexiones/atajos` es una **guía paso a paso** con las capturas
dibujadas en HTML y CSS (no son imágenes: así no pesan, no se quedan
antiguas cuando Apple cambie un color, funcionan en modo oscuro y las
puede leer un lector de pantalla) para montar las dos automatizaciones
típicas, con el JSON exacto y un botón de copiar.

### Endpoints

Todos exigen `Authorization: Bearer <token>`, **sin sesión ni CSRF**.

| Endpoint | Qué guarda |
| --- | --- |
| `POST /api/v1/salud/actividades` | Cardio (`activities`) |
| `POST /api/v1/salud/entrenos` | Entrenos de fuerza (`workout_sessions`, sin series); lo que sea cardio se guarda como actividad |
| `POST /api/v1/salud/sueno` | Una noche (`sleep_logs`) |
| `POST /api/v1/salud/peso` | Pesajes (`body_weights`) |
| `GET\|POST /api/v1/salud/ping` | Solo comprueba que el token vale |

La respuesta es siempre corta:

```json
{"ok": true, "creados": 1, "omitidos": 0, "restantes": 118}
```

`omitidos` son los registros que ya tenías: mandar dos veces lo mismo no
duplica nada. Los errores vienen como
`{"ok": false, "error": "..."}` con 400 (JSON inválido), 401 (token que
falta, no existe o está revocado), 403 (cuenta desactivada) o 429
(límite).

### El JSON sencillo

Cada endpoint acepta **un objeto suelto** (lo típico de un Atajo) o una
lista bajo la clave del recurso (`actividades`, `entrenos`, `suenos`,
`pesos`). Las claves van en español, pero también se entienden las
inglesas (`date`, `kind`, `minutes`, `distance_km`…).

**Actividad** (`/api/v1/salud/actividades`):

```json
{
  "tipo": "run",
  "fecha": "2026-09-11",
  "minutos": 32,
  "km": 5.4,
  "fc_media": 148,
  "kcal": 410,
  "id": "identificador-del-reloj",
  "notas": "Serie de cuestas"
}
```

`tipo` admite `run`, `bike`, `swim`, `walk`, `row`, `hiit` y `other`. Lo
único obligatorio es la duración; sin `fecha` se usa hoy y sin `kcal` se
estiman por MET. Con `id` no se duplica aunque el Atajo se dispare dos
veces.

**Sueño** (`/api/v1/salud/sueno`):

```json
{
  "fecha": "2026-09-11",
  "acostado": "23:30",
  "levantado": "07:00",
  "sensacion": 4
}
```

También admite `dormido_min`, `en_cama_min`, `profundo_min` y `rem_min`
si los tienes medidos. `fecha` es la noche que **termina** ese día.

**Peso** (`/api/v1/salud/peso`):

```json
{"fecha": "2026-09-11", "kg": 80.4}
```

**Entreno de gimnasio** (`/api/v1/salud/entrenos`):

```json
{"fecha": "2026-09-11", "titulo": "Pesas", "minutos": 60}
```

### El formato de Health Auto Export

Si el cuerpo trae `data.workouts` o `data.metrics`, se entiende como un
envío de **Health Auto Export** y lo lee `HealthAutoExportParser` tal
cual, sin tocar nada. En la app: **Automations → REST API**, URL
`https://tu-dominio/api/v1/salud/actividades`, método POST, formato
**JSON** (no CSV) y cabecera `Authorization: Bearer TU_TOKEN`.

El lector es deliberadamente tolerante, porque esa app ha cambiado de
formato varias veces: los números pueden venir sueltos o dentro de
`{qty, units}`, las distancias en km, metros o millas, la energía en
kcal o kJ, el sueño en horas decimales o en minutos, y el identificador
como `id`, `uuid` o `workoutId`. Lo que no se entiende se descarta en
vez de reventar la petición.

### Hostinger: la cabecera Authorization

En Apache con CGI/FastCGI (el caso de Hostinger) la cabecera
`Authorization` **no llega a PHP** por defecto: se pierde por el camino y
la API respondería 401 a todo. El `.htaccess` de `public/` la copia a
`HTTP_AUTHORIZATION` con una regla de `mod_rewrite`. Si tu hosting no
tiene `mod_rewrite`, el trait `ApiTokenAuth` prueba también
`REDIRECT_HTTP_AUTHORIZATION` y `apache_request_headers()`.
## Planes de progresión por ejercicio

Decidir con cuánto peso entrar hoy es la parte que más gente falla: se
queda corta durante meses o se pasa y acaba fallando series. En el editor
de la rutina (`/gym/rutinas/{id}`, dentro de «Editar objetivos») cada
ejercicio elige su **plan de progresión**, y a partir de ahí la pantalla
del entreno te dice qué toca y **por qué**, con una frase en castellano.

| Plan | Qué hace |
|------|----------|
| **Sin plan** | La sugerencia de siempre: mira la última sesión y propone repetir o subir. |
| **Progresión lineal** | Cuando completas todas las series dentro del rango, subes 2,5 kg (5 kg en pierna, glúteo e isquiotibiales). Si alguna se quedó corta, repites peso. |
| **Doble progresión** | Primero subes repeticiones hasta el máximo del rango; cuando las sacas todas, subes el peso y vuelves al mínimo. |
| **Ciclo 5/3/1** | Cuatro semanas sobre un «máximo de trabajo» que es el 90 % de tu 1RM: 65/75/85 % a 5 reps, 70/80/90 % a 3, 75/85/95 % a 5-3-1 y una cuarta semana de descarga (40/50/60 %). La última serie de las tres primeras semanas va **a tope**. Al cerrar el ciclo, el máximo de trabajo sube un escalón. |

Ejemplo de lo que se lee en el entreno:

> **Ciclo 5/3/1 · semana 2 de 4** — Semana 2 de 5/3/1: 3 series de 3
> (70 %, 80 %, 90 %), la última a 82,5 kg y a tope (haz todas las
> repeticiones que puedas). Máximo de trabajo: 92,5 kg.

**Descarga automática.** Si fallas **dos sesiones seguidas** el mismo
ejercicio (alguna serie por debajo del mínimo del rango), el plan deja de
insistir: propone bajar un 10 % y lo explica. En el 5/3/1 lo que baja un
10 % es el máximo de trabajo.

Todo esto es aritmética, no IA: la regla está escrita en
`app/services/ProgressionService.php`, se explica sola y se puede probar
(`php tests/run.php Progression`). El esquema se guarda en
`routine_exercises.progression` y lo que hay que recordar entre sesiones
(semana del ciclo, máximo de trabajo, peso de arranque) en
`routine_exercises.progression_state`, en JSON. Al cerrar el entreno,
`ProgressionService::advanceSession()` avanza el estado de los ejercicios
que se hayan entrenado de verdad.

### Semana de descarga

La descarga automática de arriba mira un ejercicio. Esta mira el conjunto:
tras **6 semanas seguidas con al menos 2 entrenos** (o **4** si el RPE
medio de las dos últimas semanas es de 8,5 o más), la portada del
gimnasio propone una semana suave y explica por qué. Los datos de
ejemplo no cuentan, y la semana en curso solo cuenta si ya llega a los
dos entrenos.

- **«Empezar la descarga»** la activa siete días. Mientras dura, la carga
  sugerida y el plan de progresión bajan al **90 % del peso**, el plan se
  queda en **la mitad de series** (sin series «a tope») y, al cerrar el
  entreno, **el plan no avanza**: una semana suave no cuenta como subida
  ni como fallo. Si el plan ya era de descarga (semana 4 del 5/3/1), se
  deja como está. El aviso sale en la portada y dentro del entreno, con
  un botón para terminarla antes.
- **«Ahora no»** esconde la propuesta una semana sin reiniciar la cuenta.
- La cuenta vuelve a cero cuando termina una descarga hecha.

La regla vive en `app/services/DeloadService.php` (`evaluate()` y
`apply*()` son puras, con sus tests); los datos, en la tabla
`deload_weeks` (`database/migrations/2026-11-17-semana-de-descarga.sql`).

---

## Historial y récords dentro del entreno

Debajo de cada ejercicio, mientras entrenas, aparecen dos cosas que antes
había que ir a buscar a la pantalla de progreso:

**Mini-gráfica de las últimas 8 sesiones.** Un punto por sesión con la
mejor serie del día, medida en 1RM estimado. Es un **SVG generado en PHP**
(`app/services/SparklineService.php`): se ve aunque el JavaScript falle,
no carga ninguna librería y no hace ninguna petición más.

**Récords por rango de repeticiones.** 1RM, 3RM, 5RM y 10RM **reales**: el
mejor peso que has levantado de verdad a ese número de repeticiones **o
más**. Si hiciste 100 kg × 6, eso cuenta para tu 5RM, tu 3RM y tu 1RM,
pero no para tu 10RM. No hay fórmula de por medio, y por eso es la marca
que se entiende sin explicaciones («mi cinco de press banca son 90 kg»).

Se calculan desde `workout_sets` y se guardan en `personal_records` con
`kind` ampliado a `rm1`, `rm3`, `rm5` y `rm10`. Al cerrar el entreno, el
resumen los detecta y los celebra junto a los demás récords, y en el
catálogo de ejercicios (`/gym/ejercicios`) cada ejercicio entrenado tiene
su **ficha de récords** desplegable.

---

## Test de fuerza inicial

El primer día nadie sabe con cuánto peso empezar. El test lo resuelve con
una pregunta que cualquiera sabe contestar: **«¿cuánto peso puedes
levantar y cuántas veces?»**.

Está en dos sitios, con la misma pantalla:

- `/bienvenida/fuerza` — paso **opcional** de la bienvenida, entre el
  objetivo y la primera rutina (se puede saltar);
- `/gym/maximos` — «Calcular mis máximos», desde el gimnasio, para
  repetirlo cuando quieras.

Eliges de 3 a 5 ejercicios básicos (sentadilla, press banca, peso muerto,
press militar, remo, hip thrust…), pones un peso cómodo y las
repeticiones que puedes hacer con él, y la app:

1. estima tu 1RM con la fórmula de Epley y lo guarda en
   `personal_records` con `kind = 'e1rm'` y `source = 'test'`;
2. calcula el **peso de arranque** de cada ejercicio (el 70 % del 1RM, que
   son unas 10-12 repeticiones cómodas, redondeado al disco de 2,5 kg);
3. **rellena la rutina activa** con esos pesos, y también la rutina que
   genere la IA a partir de ese momento (`RoutineService::createFromPlan()`
   acepta `startingLoads`).

No pide una prueba de máximos ni anima a arriesgarse: con un peso que
puedas mover entre 3 y 12 veces basta, y por encima de 15 repeticiones el
cálculo deja de ser fiable y no se usa. Los pesos de arranque se guardan
en `progression_state` y **no pisan** lo que ya venías levantando.

---

## Movilidad y estiramientos

Cuatro rutinas guiadas, en `/gym/movilidad`:

| Rutina | Cuándo | Duración |
|--------|--------|----------|
| Calentamiento general | Antes de entrenar | ~8 min, 9 posturas |
| Movilidad de cadera | Cuando quieras | ~9 min, 8 posturas |
| Hombros y columna | Cuando quieras | ~10 min, 9 posturas |
| Estiramientos post-entreno | Al terminar | ~11 min, 9 posturas |

Cada postura trae su duración (por lado cuando toca) y una explicación
clara de cómo se hace, sin jerga. **Sin JavaScript** la página ya es útil:
es la lista completa, para hacerla con un reloj al lado. **Con
JavaScript** (`public/assets/js/mobility.js`) esa misma lista se convierte
en un **temporizador guiado**: cuenta atrás por postura y por lado, aviso
al cambiar con un pitido corto (Web Audio, sin archivos de sonido) y una
vibración (`navigator.vibrate`), y botones de siguiente, anterior y pausa.
Si el ejercicio existe en el catálogo con imagen o GIF, se enseña; si no,
un icono.

Al terminar se registra como una sesión con `title` «Movilidad: …» y
`workout_sessions.kind = 'mobility'`. **Las cifras de fuerza la ignoran**
(entrenos de la semana, total de sesiones y la comparación con el entreno
anterior cuentan solo las de tipo `strength`), así que hacer movilidad no
te descuadra las estadísticas ni las gráficas de volumen.

Desde el entreno se ofrecen las dos que tienen momento: **«Calentar
antes»** arriba de la pantalla de registro y **«Estirar»** al cerrarlo y en
el resumen. Al terminar la rutina de movilidad vuelves al entreno.

El catálogo vive en las tablas `mobility_routines` y `mobility_poses` y es
global (sin `user_id`): las mismas cuatro rutinas para todo el mundo.
## Comer mejor sin pensar tanto

Cinco cosas que quitan decisiones del día a día: planificar la semana de
una vez, cocinar una tanda y que la aplicación lleve la cuenta, registrar
en porciones en vez de en gramos, repartir las calorías por semana en vez
de por día, y apuntar café y alcohol sin sermones.

### Planificador semanal (`/nutricion/plan-semanal`)

Un calendario de lunes a domingo por cuatro comidas (desayuno, comida,
cena, snack). En cada casilla se coloca **una receta**, **una plantilla de
comida** o **un alimento** con sus gramos. En el móvil se ve como una lista
de días y se usa el botón **«Añadir aquí»** de cada hueco, que lleva al
formulario de abajo con el día y la comida ya puestos; en escritorio es una
rejilla de siete columnas y además se pueden **arrastrar las fichas** de una
casilla a otra (arrastrar y soltar nativo, sin librerías: `plan-semanal.js`
llama a la misma ruta que usaría el formulario). Sin JavaScript funciona
todo igual salvo el arrastrar.

Las casillas viven en `meal_plan_slots` (`user_id`, `plan_date`,
`meal_type`, uno de `recipe_id` / `template_id` / `food_id`, `servings` o
`quantity_g`, `position` y `sent_on`). Como mucho ocho por casilla.

Tres botones:

- **«Lista de la compra de la semana»** (`/nutricion/plan-semanal/compra`).
  Reutiliza `ShoppingListService` tal cual: `MealPlanService::shoppingList()`
  arma un «plan» con la misma forma que el de la IA (días → comidas →
  ingredientes en gramos, expandiendo recetas y plantillas hasta sus
  alimentos) y el servicio suma por alimento y agrupa por pasillos de
  supermercado. Lo que ya pasó al diario se deja fuera; con `?todo=1` sale
  la semana entera. Las casillas marcadas en la lista se recuerdan en el
  navegador, igual que en la lista de un plan de dieta.
- **«Copiar semana anterior»**: duplica las casillas de los siete días
  anteriores sobre la semana que estés viendo.
- **Precarga automática**: cada mañana, las casillas de HOY aparecen en el
  diario como entradas **«planificado»** (`meal_entries.status = 'planned'`).
  **No cuentan** en ningún total hasta que pulses «Lo he comido» (o cambies
  la cantidad, que también las da por comidas). Lo hace el cron
  `database/cron/avisos.php` en su pasada, y también el primer acceso del
  día al diario o al planificador — así funciona igual en un hosting sin
  cron. Cada casilla se vuelca una sola vez (`sent_on`).

Los planes de dieta de la IA tienen un botón **«Enviar al planificador»**
(`POST /ia/dietas/{id}/al-planificador`): busca cada ingrediente del plan
por nombre en la base de alimentos, coloca los que encuentra y te dice
cuántos se han quedado fuera.

### Batch cooking

En el listado de recetas, «Marcar como cocinada» apunta *N raciones el día
X* en `recipe_batches`. A partir de ahí, cada vez que registras esa receta
en el diario se descuentan raciones del lote **más antiguo** que siga vivo
(`RecipeBatch::distribute()`, probado en `tests/Unit/RecipeBatchTest.php`),
y el listado muestra «Quedan 3 raciones (cocinada el lunes)». A los cuatro
días el aviso cambia de tono para que le eches un ojo antes de comértela.
Un lote que llega a cero se borra solo.

### Porciones reales

Nadie pesa un huevo. `food_portions` guarda a cuántos gramos equivale cada
porción de un alimento («1 huevo M» = 60 g, «1 rebanada» = 30 g):

- Para los alimentos de **Open Food Facts** se precarga la ración que trae
  el envase (`serving_size` / `serving_quantity`) al cachearlos.
- Para los **propios**, el usuario las define en el formulario de crear el
  alimento y en «Porciones de tus alimentos» (`/nutricion/alimentos`).
- La migración trae un **catálogo inicial** para los alimentos genéricos:
  huevo, rebanada de pan, cucharada de aceite, plátano, yogur, vaso de
  leche, lata de atún, puñado de frutos secos…

En el diario, al elegir un alimento aparece el selector **«Cantidad en:
gramos | porción»** con multiplicadores rápidos (×0,5, ×1, ×2). Por dentro
**siempre se guardan gramos** (`FoodPortion::toGrams()`); la porción viaja
aparte (`meal_entries.portion_label` / `portion_units`) solo para poder
mostrarla y repetirla. Las sugerencias de «sueles tomar a esta hora» y las
plantillas recuerdan la porción que usaste.

### Objetivo semanal (día flexible)

En **Perfil → Repartir calorías por semana** el objetivo diario fijo se
sustituye por un **presupuesto semanal** (objetivo × 7, de lunes a
domingo). El diario y el inicio muestran «Te quedan X kcal esta semana» y
el objetivo del día se recalcula con lo comido en los días anteriores:

```
objetivo de hoy = (objetivo × 7 − lo comido los días ya cerrados) / días que quedan
```

acotado a **±25 %** del objetivo base, para que una comilona del sábado no
deje el domingo en 600 kcal. Es `WeeklyBudgetService`, probado con casos de
déficit y de exceso en `tests/Unit/WeeklyBudgetServiceTest.php`.

**Comida estimada**: un plato de restaurante se apunta con **un solo
número** (las calorías y, si la sabes, la proteína) desde cualquier comida
del diario. Queda con el origen `estimate` y la etiqueta «estimación», para
que dentro de un mes sepas que esa cifra era a ojo.

### Cafeína y alcohol

En el diario, una tarjeta con botones de un toque: café solo, café con
leche, té, energética, refresco de cola; caña, tercio, copa de vino, copa,
vermut. Se guardan en `stimulant_logs` (mg de cafeína o gramos de alcohol
puro, más las calorías). **El alcohol suma calorías al diario**: crea
además su entrada, unida por `meal_entry_id`, así que borrar el registro
borra también las calorías.

Los avisos son informativos, con su fuente y sin moralizar:

- Cafeína después de las 16:00 → «puede acortar tu sueño profundo esta
  noche» (Journal of Clinical Sleep Medicine, 2013).
- Más de 400 mg de cafeína en el día (EFSA, 2015).
- Alcohol → «esta noche recuperas peor; mañana el peso puede subir por
  agua, no es grasa».

El resumen semanal (`/nutricion/semana`) añade una tabla con la cafeína y
el alcohol de cada día.
## Infraestructura

Cuatro mejoras internas, pensadas para que la aplicación aguante más
usuarios sin depender de nada que no venga de serie en un hosting
compartido: ni colas externas (Redis, RabbitMQ...), ni `mysqldump`, ni
ningún servicio que tenga que estar siempre encendido.

### Buscador de alimentos: caché y menos llamadas a Open Food Facts

El buscador (`/nutricion/alimentos` y `GET /api/nutricion/alimentos`)
consulta **siempre primero la base local**, con el índice `FULLTEXT` de
`foods(name, brand)` (`MATCH … AGAINST … IN BOOLEAN MODE`, y si el motor
no encuentra nada por ser palabras muy cortas, cae a `LIKE`). Con **5 o
más resultados locales** no se sale a internet; con menos, se consulta
también Open Food Facts (límite de **3 segundos**: `food_api.search_timeout`
en `config.php`) y cada producto que llega se guarda en `foods` con
`source = 'off'`, cachéado **30 días** (`food_api.cache_days`). Con 5 o
más resultados aparece el botón **«Buscar más en Open Food Facts»** para
pedirlo a propósito.

La misma consulta de texto repetida en menos de 24 horas no vuelve a
salir a la red: se guarda en `food_search_cache` (`query_hash` = sha1 del
texto normalizado). `/admin` muestra el **% de búsquedas resueltas sin
red** de los últimos 30 días (tabla `food_search_stats`, agregada por
día).

### Cola de trabajos en segundo plano

La tabla `jobs` (`JobQueue::push()`/`reserve()`/`work()`) hace de cola
sencilla, con bloqueo optimista (`UPDATE ... WHERE reserved_at IS NULL`)
y hasta 3 intentos con espera exponencial (2, 8 y 32 minutos) antes de
darse por vencida. `database/cron/trabajos.php` (o su versión web
`public/cron-trabajos.php?token=...`) procesa lo pendiente de cuatro
tipos de trabajo:

- **`share_card`**: la tarjeta PNG de «Compartir tu semana», cacheada una
  hora en `storage/share-cards/`. Si no está o ha caducado, se encola y
  se procesa en el momento para no hacer esperar a quien la pidió.
- **`data_export_zip`**: la exportación completa de datos (con las fotos
  de progreso). Ya no se genera dentro de la petición: se encola, y en
  cuanto está lista se avisa por correo (y por aviso push, si los tiene
  activados) con un enlace de descarga en `storage/exports/` válido
  **48 horas** (`/perfil/exportar/descargar?token=...`).
- **`weekly_email`**: el resumen semanal por correo. `resumen-semanal.php`
  encola un trabajo por usuario pendiente y los procesa en la misma
  pasada; lo que no se complete (un fallo puntual de SMTP) lo recoge la
  siguiente pasada de `trabajos.php`, con sus reintentos.
- **`db_backup`**: la copia de seguridad diaria (ver debajo).

Los fallos definitivos (3 intentos agotados) quedan visibles en `/admin`.

### Copia de seguridad diaria de la base de datos

`BackupService` vuelca cada tabla en **PHP puro** (`SHOW CREATE TABLE` +
`SELECT` fila a fila → `INSERT`, sin `mysqldump`) y lo comprime con la
extensión zlib en `storage/backups/`, **fuera de `/public`** y con su
propio `.htaccess` (`Require all denied`). Se conservan **7 días**; las
más antiguas se borran solas. Se descargan desde `/admin` (solo
administradores). La genera `database/cron/copia-seguridad.php` (o
`public/cron-copia-seguridad.php?token=...`), una vez al día.

### Registro de auditoría

La tabla `audit_log` (`Audit::log()`) anota quién hizo qué: inicios de
sesión (correctos y fallidos, enlazados con `login_attempts`), cambios de
contraseña, cambios de rol, borrado de cuenta, exportaciones, altas y
bajas de claves de IA, y todo lo del modo entrenador (asignaciones,
aceptar/revocar). `/admin/auditoria` lo lista con filtros por usuario,
acción y fecha; en **Perfil → Seguridad** cada usuario ve sus propios
últimos 20 eventos («Sesiones e inicios recientes») con un dispositivo
aproximado a partir del user-agent (SO + navegador, sin librerías).

### Límites de peticiones y cabeceras

`RateLimiter` (tabla `rate_limits`, una fila por intento) frena por IP:
**10 peticiones cada 15 minutos** en `/login` y `/registro`, **5 por
hora** en `/recuperar`, y **120 por hora** en toda la API JSON (`/api/*`)
y los perfiles públicos (`/u/{slug}`) — esto último se aplica de forma
centralizada en `Router::dispatch()`, antes de llegar a ningún
controlador. Al superarse responde **429** con `Retry-After` y una
página amable (`errors/429.php`); complementa (no sustituye) al freno de
fuerza bruta que ya tenía `Auth::isLockedOut()` contra el login por
email+IP.

`public/.htaccess` añade `Cross-Origin-Opener-Policy: same-origin` a las
cabeceras que ya había (HSTS —sin `preload`, documentado por qué—,
`X-Content-Type-Options`, `Referrer-Policy`, CSP compatible con
cdn.jsdelivr.net para el escáner de códigos de barras y con `blob:`/`data:`
para las vistas previas de imágenes). `database/diagnostico.php` puede
comprobar estas cabeceras contra una URL real: `--url=https://...` por
SSH, o `&url=https://...` por la versión web (el servidor de desarrollo
de PHP no aplica `.htaccess`, así que esto solo tiene sentido contra un
Apache de verdad).

---

## Vídeos de los ejercicios

Cada ejercicio puede llevar un **vídeo de la técnica** (enlace de YouTube o Vimeo). Se ve en el catálogo (`/gym/ejercicios`, desplegable «Ver cómo se hace») y dentro del entreno, bajo el nombre de cada ejercicio.

- **No alojamos vídeo**: solo el enlace. El reproductor se incrusta desde `youtube-nocookie.com` (modo de privacidad) o `player.vimeo.com` con `dnt=1`, y **solo se carga cuando la persona pulsa**: hasta entonces se ve la imagen del ejercicio con un botón de reproducir, y el navegador no habla con Google ni Vimeo. Sin JavaScript, el botón abre el vídeo en una pestaña nueva.
- Los ejercicios sin vídeo muestran «Buscar vídeo en YouTube» (abre la búsqueda con el nombre del ejercicio).
- **Quién lo cambia**: cada persona en sus ejercicios propios; un **administrador** también en los del catálogo (para todo el mundo). Formulario en el propio desplegable: pega la dirección (`youtube.com/watch?v=…`, `youtu.be/…`, `youtube.com/shorts/…` o `vimeo.com/…`) y guarda; vacío = quitar.
- Fuentes valoradas: los vídeos de **wger** (CC-BY-SA) son pocos (78) y pesan 30 MB cada uno en HEVC, inviables en un hosting compartido sin transcodificar; **Free Exercise DB** (dominio público) es lo que ya usamos para las imágenes; los conjuntos con GIF «con permiso» no permiten redistribuir. Por eso se enlaza a YouTube en lugar de alojar.
- La CSP de `public/.htaccess` incluye `frame-src https://www.youtube-nocookie.com https://player.vimeo.com`; si la editas a mano, conserva esa parte.
- Datos: columna `exercises.video_url` (`database/migrations/2026-09-13-videos-ejercicios.sql`); los 88 vídeos del catálogo (canales en español, verificados con oEmbed) se cargan con `2026-09-13-videos-ejercicios-datos.sql`; la lista con título y canal está en `database/datos/videos-ejercicios.json`.

---

## Estructura del proyecto

```
fuerzalia/
├── public/              Única carpeta pública (raíz del dominio)
│   ├── index.php        Front controller: todas las peticiones pasan por aquí
│   ├── cron.php         Resumen semanal por URL, con token
│   ├── cron-avisos.php  Avisos push por URL, con token
│   ├── .htaccess        Rutas amigables + cabeceras de seguridad
│   ├── manifest.webmanifest  Para instalarla en el móvil como app
│   ├── uploads/         Imágenes de los ejercicios (con su propio .htaccess)
│   └── assets/
│       ├── css/main.css     Estilos, mobile-first, tema claro y oscuro
│       ├── img/             Icono de la app (SVG y PNG)
│       ├── fonts/           Inter (SIL OFL), para la tarjeta de compartir
│       └── js/              app.js, theme.js, offline.js, push.js, workout.js,
│                            exercises.js, nutrition.js, photo.js, barcode-scanner.js,
│                            charts.js, ai-chat.js, shopping-list.js, compartir.js
│   ├── sw.js            Service worker: estáticos en caché, cola sin conexión y push
├── app/
│   ├── core/            Router, Database, Auth, Session, Csrf, Validator, Logger, helpers
│   ├── controllers/     Un controlador por módulo
│   ├── models/          Acceso a datos, un modelo por tabla principal
│   ├── services/        MailService, NutritionCalculator, StrengthCalculator,
│   │                    FoodApiService, AIService, ExerciseMediaService,
│   │                    RoutineService, ShoppingListService, DataExportService,
│   │                    OnboardingChecklist, RoutineTemplateService, WeeklyReportService,
│   │                    AchievementService, ShareCardService, PushService, PushReminderService
│   └── views/           Plantillas PHP con layout común
├── config/
│   ├── config.example.php   Plantilla de configuración
│   ├── config.php           Tu configuración real (no versionada)
│   └── bootstrap.php        Autoloader, errores y arranque de sesión
├── database/
│   ├── schema.sql       67 tablas con claves foráneas e índices
│   ├── seeds.sql        Ejercicios y alimentos iniciales
│   ├── migrations/      Cambios de esquema para instalaciones ya existentes
│   ├── cron/            Tareas programadas por SSH (resumen-semanal.php, avisos.php)
│   ├── generar-vapid.php  Crea las claves de los avisos push
│   ├── importar-medios-ejercicios.php  Baja las imágenes del catálogo
│   └── diagnostico.php  Comprueba que el servidor tiene todo lo necesario
└── logs/                Registro de errores (no accesible por HTTP)
```

### Cómo funciona el router

`public/index.php` registra las rutas y `Router` las resuelve. Soporta dos formatos, para no depender del hosting:

- **Rutas amigables:** `https://tudominio.com/perfil` (necesita `mod_rewrite`)
- **Parámetro `r`:** `https://tudominio.com/index.php?r=perfil` (funciona siempre)

Si `mod_rewrite` no estuviera disponible, basta con usar el segundo formato: no hay que tocar el código.

---

## Mapa de rutas

### Cuenta

| Ruta | Qué hace |
|---|---|
| `/login`, `/registro` | Acceso y alta |
| `/probar` | (POST) Probar sin cuenta: entra con una cuenta de invitado de 24 horas; `/probar/guardar` la convierte en normal |
| `/recuperar`, `/restablecer` | Recuperación de contraseña |
| `/perfil/exportar` | Descarga el ZIP (o el CSV de `?tabla=...`) con todos tus datos |
| `/perfil/borrar` | (POST) Borra tu cuenta y todos tus datos, para siempre |
| `/bienvenida` | Los tres pasos de la bienvenida tras registrarte (o saltarlos) |
| `/` | Inicio: entreno de hoy, calorías restantes, peso, récords y la checklist «Empieza bien» |
| `/perfil` | Datos, objetivo (incluido el de agua), macros, protocolo de ayuno intermitente, clave y modelo de IA, avisos (email y push), exportar tus datos, borrar la cuenta y contraseña |
| `/offline` | Página que muestra el service worker cuando no hay conexión |
| `/api/push/suscribir`, `/api/push/baja`, `/api/push/prueba` | (POST) Alta, baja y aviso de prueba de las notificaciones push |
| `/` | Inicio: entreno de hoy, calorías restantes, peso, récords y logros |
| `/logros` | Catálogo completo de logros, conseguidos y pendientes |
| `/compartir` | Vista previa de la tarjeta de la semana, descargar o compartir |
| `/compartir/semana.png` | La tarjeta en sí, generada al vuelo con GD |
| `/email/baja` | Enlace de baja del resumen semanal (llega desde el propio correo, sin sesión) |

### Gimnasio

| Ruta | Qué hace |
|---|---|
| `/gym` | Portada del módulo |
| `/gym/ejercicios/{id}/video` | (POST) Guardar o quitar el vídeo de la técnica |
| `/gym/ejercicios` | Catálogo global + tus ejercicios propios, con su imagen |
| `/gym/rutinas` | Listado y creación de rutinas |
| `/gym/rutinas/ia` | Generar una rutina con IA: objetivo, días, tiempo, nivel y material |
| `/gym/rutinas/{id}` | Editor: días, ejercicios y objetivos |
| `/gym/entrenar` | Elegir día de rutina o entreno libre |
| `/gym/entrenos/{id}` | Registrar series con peso, reps y RPE |
| `/gym/entrenos/{id}/resumen` | Resumen al cerrar: cifras, comparación con el anterior y récords |
| `/gym/entrenos/{id}` | Registrar series con peso, reps y RPE (con micrófono para dictarlas, si el navegador lo soporta) |
| `/gym/historial` | Todas las sesiones, paginadas |
| `/gym/progreso` | Gráficas de 1RM, volumen semanal y PRs |
| `/gym/peso` | Registro y evolución del peso corporal |
| `/gym/maximos` | Test de fuerza: estima tu 1RM y rellena los pesos de arranque |
| `/bienvenida/fuerza` | El mismo test como paso opcional de la bienvenida |
| `/gym/rutina-ejercicios/{id}/progresion` | (POST) Plan de progresión del ejercicio (sin plan, lineal, doble o 5/3/1) |
| `/gym/movilidad` | Las cuatro rutinas de movilidad y estiramientos |
| `/gym/movilidad/{id}` | Una rutina con su temporizador guiado |
| `/gym/movilidad/{id}/terminar` | (POST) Registrarla como sesión de movilidad |
| `/gym/descarga` | (POST) Empezar la semana de descarga; `/posponer` la esconde una semana y `/terminar` la acaba antes |
| `/gym/biblioteca` | Biblioteca de rutinas: plantillas de Fuerzalia y rutinas publicadas, con filtros |
| `/deshacer` | (POST) Recupera lo último que se ha borrado (entrada del diario, peso, medidas, actividad, noche de sueño o serie del entreno), durante 10 minutos |
| `/gym/entrenos/{id}/cambiar` | (POST) Cambiar un ejercicio de la rutina por otro, hoy o también en la rutina; `/cambiar/deshacer` vuelve al original |
| `/gym/biblioteca/{id}` | Una rutina publicada en solo lectura; `/copiar` (POST) la copia y `/retirar` (POST, administración) la saca |
| `/gym/biblioteca/plantillas/{key}` | (POST) Copiar una de las plantillas de Fuerzalia |
| `/gym/rutinas/{id}/publicar` | (POST) Publicar la rutina o cambiar su nivel; `/despublicar` la quita |
| `/gym/progreso` | Además de las gráficas, el mapa de calor anual con la racha actual y la mejor |
| `/cuerpo` | Medidas con cinta métrica, grasa estimada y acceso a las fotos |
| `/cuerpo/medidas` | (POST) Guardar las medidas de un día |
| `/cuerpo/medidas/{id}/borrar` | (POST) Borrar las medidas de un día |
| `/cuerpo/fotos` | Subir, ver y borrar tus fotos de progreso |
| `/cuerpo/fotos/{id}/ver` | La foto en sí: única puerta, comprueba sesión y propiedad |
| `/cuerpo/fotos/{id}/borrar` | (POST) Borrar una foto (archivo incluido) |
| `/cuerpo/comparar` | Dos fotos lado a lado, con deslizador de fundido |
| `/api/cuerpo/medidas` | JSON de una medida para la gráfica |
| `/perfil/gasto-real` | (POST) Ajustar el objetivo calórico al gasto real medido |
| `/perfil/gasto-real/quitar` | (POST) Volver a la cifra teórica |
| `/perfil/importar` | Importar peso y entrenos de Apple Salud, Google Fit o un CSV |
| `/perfil/importar/confirmar` | (POST) Guardar de verdad lo previsualizado |
| `/perfil/importar/cancelar` | (POST) Descartar el archivo subido |
| `/gym/cardio` | Cardio: registro rápido, minutos de la semana frente a la OMS, ritmo, gráfica e historial |
| `/gym/cardio/{id}/borrar` | (POST) Borrar una actividad |
| `/api/gym/cardio/semanas` | JSON de minutos de cardio por semana para la gráfica |
| `/salud/sueno` | Sueño: registro rápido, gráfica de 30 días, media y nota de recuperación |
| `/salud/sueno/{id}/borrar` | (POST) Borrar una noche |
| `/api/salud/sueno` | JSON de horas dormidas para la gráfica |
| `/salud/ciclo` | Ciclo menstrual: inicio y fin de la regla y fase estimada (solo si está activado) |
| `/salud/ciclo/empezar`, `/salud/ciclo/terminar` | (POST) Anotar el inicio o el final de una regla |
| `/salud/ciclo/{id}/borrar` | (POST) Borrar un registro del ciclo |
| `/perfil/salud` | (POST) El interruptor del seguimiento del ciclo |
| `/perfil/conexiones` | Tokens personales para Atajos de iOS y Health Auto Export: crear, revocar y probar |
| `/perfil/conexiones/atajos` | Guía paso a paso para montar las dos automatizaciones de Atajos |
| `/perfil/conexiones/tokens` | (POST) Crear un token (se enseña una sola vez) |
| `/perfil/conexiones/tokens/{id}/revocar` | (POST) Revocar un token |
| `/perfil/conexiones/probar` | (POST) Comprobar que un token sigue valiendo |
| `/api/v1/salud/actividades` | (POST) Cardio desde el iPhone, con token Bearer |
| `/api/v1/salud/entrenos` | (POST) Entrenos desde el iPhone, con token Bearer |
| `/api/v1/salud/sueno` | (POST) El sueño de una noche, con token Bearer |
| `/api/v1/salud/peso` | (POST) Pesajes, con token Bearer |
| `/api/v1/salud/ping` | Comprueba que un token vale (no guarda nada) |

### Amigos

| Ruta | Qué hace |
|---|---|
| `/amigos` | Añadir por email, solicitudes y lista de amigos |
| `/rutinas-compartidas` | Las que te han pasado y las que has pasado tú |
| `/rutinas-compartidas/{id}` | Ver una rutina compartida, en solo lectura |
| `/retos` | Crear retos con amigos (plantillas o a medida), invitaciones, ranking de los activos y ganador de los terminados |
| `/perfil/privacidad` | (POST) Activar el perfil público, elegir el slug y qué se enseña |
| `/gym/dias/{id}/compartir`, `/gym/entrenos/{id}/compartir` | (POST) Crea el QR y el enlace de un día de rutina o del entreno en marcha |
| `/r/{token}` | Entreno compartido, sin sesión: hacerlo ahora (`/empezar`) o guardarlo (`/guardar`). Para quien lo comparte: `/qr`, `/nombre` y `/dejar` |
| `/u/{slug}` | Perfil público de solo lectura, sin sesión |
| `/u/{slug}/tarjeta.png` | Tarjeta en PNG del perfil público, para la vista previa al compartir el enlace |

### Nutrición

| Ruta | Qué hace |
|---|---|
| `/nutricion` | Diario del día, con barras de progreso |
| `/nutricion?fecha=AAAA-MM-DD` | Diario de otro día (hasta 7 días vista) |
| `/nutricion/semana` | Media diaria y gráfica de 14 días |
| `/nutricion/foto` | Foto de una comida: la IA estima alimentos y macros, tú revisas |
| `/nutricion/texto` | (POST) Comida descrita con palabras: se revisa en la misma tabla que la foto |
| `/nutricion/comidas/estimada` | (POST) Vuelca al diario las filas de la foto o del texto, o una entrada rápida |
| `/nutricion/alimentos` | Buscador y creación de alimentos propios |
| `/nutricion/alimentos/etiqueta` | (POST) Foto de la tabla nutricional: rellena el formulario de crear alimento |
| `/nutricion/recetas` | Listado de recetas y buscador «¿qué tienes en la nevera?» (`?tengo=huevo,arroz`) |
| `/nutricion/recetas/ideas` | (POST) Pide a la IA tres recetas con esos ingredientes y tu objetivo |
| `/nutricion/recetas/guardar-idea` | (POST) Guarda una propuesta como receta propia, creando los alimentos que falten |
| `/nutricion/recetas/{id}` | Editor: ingredientes y macros por ración |
| `/nutricion/recetas/{id}/al-diario` | (POST) Añade la receta entera al día, con raciones decimales |
| `/nutricion/plantillas` | Gestionar plantillas: contenido, renombrar, borrar |
| `/nutricion/plantillas` | (POST) Guardar una comida del diario como plantilla |
| `/nutricion/plantillas/{id}` | (POST) Renombrar y cambiar la comida por defecto |
| `/nutricion/plantillas/{id}/aplicar` | (POST) Volcar la plantilla al diario |
| `/nutricion/plantillas/{id}/borrar` | (POST) Borrar la plantilla |
| `/nutricion/plantilla-items/{id}/borrar` | (POST) Quitar una fila suelta de una plantilla |
| `/nutricion/agua` | (POST) Sumar 250 o 500 ml a la tarjeta de agua de hoy |
| `/nutricion/agua/deshacer` | (POST) Deshacer el último registro de agua de hoy |
| `/nutricion/ayuno` | Temporizador del ayuno abierto e historial de los últimos 14 |
| `/nutricion/ayuno/empezar` | (POST) Empezar un ayuno con el protocolo elegido en el perfil |
| `/nutricion/ayuno/terminar` | (POST) Terminar el ayuno abierto |
| `/nutricion/plan-semanal` | Planificador semanal: calendario lunes-domingo × 4 comidas |
| `/nutricion/plan-semanal/compra` | Lista de la compra de la semana planificada |
| `/nutricion/plan-semanal/casillas` | (POST) Colocar una receta, plantilla o alimento en una casilla |
| `/nutricion/plan-semanal/casillas/{id}/mover` | (POST) Mover una casilla de día o comida (arrastrar y soltar) |
| `/nutricion/plan-semanal/casillas/{id}/borrar` | (POST) Quitar una casilla del plan |
| `/nutricion/plan-semanal/copiar` | (POST) Copiar la semana anterior |
| `/nutricion/plan-semanal/vaciar` | (POST) Vaciar la semana |
| `/nutricion/plan-semanal/al-diario` | (POST) Pasar el plan de un día al diario como «planificado» |
| `/nutricion/comidas/{id}/comido` | (POST) «Lo he comido»: una entrada planificada pasa a contar |
| `/nutricion/planificadas/borrar` | (POST) Quitar de golpe lo planificado de un día |
| `/nutricion/estimacion` | (POST) Comida estimada de restaurante, con un solo número |
| `/nutricion/recetas/{id}/cocinada` | (POST) Batch cooking: N raciones cocinadas el día X |
| `/nutricion/lotes/{id}/borrar` | (POST) Tirar una tanda cocinada |
| `/nutricion/alimentos/{id}/porciones` | (POST) Añadir una porción a un alimento propio |
| `/nutricion/porciones/{id}/borrar` | (POST) Borrar una porción |
| `/nutricion/estimulantes` | (POST) Apuntar cafeína o alcohol |
| `/nutricion/estimulantes/{id}/borrar` | (POST) Borrar un registro de cafeína o alcohol |
| `/api/nutricion/porciones` | Porciones de un alimento (selector gramos/porción) |
| `/perfil/objetivo-semanal` | (POST) Activar o quitar el presupuesto semanal de calorías |
| `/ia/dietas/{id}/al-planificador` | (POST) Colocar las comidas de un plan de la IA en la semana |

### Asistente de IA

| Ruta | Qué hace |
|---|---|
| `/ia` | Portada: qué puede hacer, cuota restante, planes y conversaciones |
| `/ia/chat` | Chat con el asistente: consulta tus rutinas, entrenos, récords, comidas y peso (solo lectura, `ChatDataService`) |
| `/ia/alternativas` | Tres alternativas a una comida concreta |
| `/ia/coach` | Coach semanal: último análisis y botón para pedir uno nuevo |
| `/ia/dietas` | Generar un plan y listado de los guardados |
| `/ia/dietas/{id}` | Plan día a día, con botón de volcarlo al diario |
| `/ia/dietas/{id}/compra` | Lista de la compra del plan, agrupada por categorías |

### Entrenador y administración

| Ruta | Qué hace |
|---|---|
| `/entrenador` | Lista de clientes con el semáforo de adherencia, y formulario para invitar |
| `/entrenador/invitar` | (POST) Invitar a un cliente por su email |
| `/entrenador/invitaciones/{id}/aceptar` | (POST) El cliente acepta: a partir de aquí se comparte |
| `/entrenador/invitaciones/{id}/rechazar` | (POST) El cliente dice que no; no se comparte nada |
| `/entrenador/clientes/{id}` | Ficha del cliente: entrenos, nutrición de la semana y peso |
| `/entrenador/clientes/{id}/rutina` | (POST) Copiar una rutina tuya a su cuenta |
| `/entrenador/clientes/{id}/dieta` | (POST) Copiar un plan de dieta tuyo a su cuenta |
| `/entrenador/clientes/{id}/nota` | (POST) Dejarle una nota que verá en su inicio |
| `/entrenador/clientes/{id}/apuntes` | (POST) Guardar tus notas privadas sobre esa persona |
| `/entrenador/clientes/{id}/terminar` | (POST) Cerrar la relación desde el lado del entrenador |
| `/perfil/entrenador` | (POST) El interruptor «Soy entrenador» |
| `/perfil/entrenadores/{id}/revocar` | (POST) El cliente corta el acceso a sus datos |
| `/entrenador/clientes/{id}/chat` | Chat con ese cliente (burbujas, adjuntos y sondeo cada 15 s) |
| `/mi-entrenador` | El chat visto por el cliente (y sus programas) |
| `/mi-entrenador/{relacion}` | Un entrenador concreto, si tienes más de uno |
| `/chat/{relacion}/enviar` | (POST) Enviar un mensaje (formulario o JSON) |
| `/chat/{relacion}/foto/{id}` | Foto de progreso adjunta en esa conversación |
| `/api/chat/{relacion}/desde/{id}` | (JSON) Mensajes posteriores a uno dado |
| `/entrenador/programas` | Tus programas de 4 a 12 semanas |
| `/entrenador/programas/{id}` | Editor: qué rutina y qué nota toca cada semana |
| `/entrenador/programas/{id}/semana` | (POST) Guardar una semana del programa |
| `/entrenador/programas/{id}/asignar` | (POST) Asignar el programa entero a un cliente |
| `/entrenador/programas/{id}/borrar` | (POST) Borrar el programa |
| `/entrenador/asignaciones/{id}/parar` | (POST) Parar un programa en marcha |
| `/entrenador/checkins/{id}/foto/{fotoId}` | Foto adjunta a un check-in de tu cliente |
| `/mi-programa/checkin` | Check-in semanal del cliente (un minuto) |
| `/grupos` | Tus grupos y el formulario para crear uno |
| `/grupos/unirse/{code}` | Entrar en un grupo con el enlace de invitación |
| `/grupos/{slug}` | El grupo: tablón, ranking del mes, retos y gente |
| `/grupos/{slug}/publicar` | (POST) Publicar en el tablón |
| `/grupos/{slug}/reto` | (POST) Crear un reto para todo el grupo |
| `/grupos/{slug}/ranking` | (POST) Salir del ranking del grupo, o volver |
| `/grupos/{slug}/ajustes` | (POST) Nombre, descripción y visibilidad (solo el dueño) |
| `/grupos/{slug}/codigo` | (POST) Enlace de invitación nuevo (solo el dueño) |
| `/grupos/{slug}/expulsar` | (POST) Sacar a alguien del grupo (solo el dueño) |
| `/grupos/{slug}/salir` | (POST) Salir del grupo |
| `/grupos/{slug}/borrar` | (POST) Borrar el grupo entero (solo el dueño) |
| `/grupos/publicaciones/{id}/gusta` | (POST) Poner o quitar el «me gusta» |
| `/grupos/publicaciones/{id}/borrar` | (POST) Borrar una publicación |
| `/admin` | Panel: uso, altas por semana, IA, instalación y errores recientes |
| `/admin/usuarios` | Lista de usuarios paginada, con buscador |
| `/admin/usuarios/{id}/rol` | (POST) Cambiar el rol de una cuenta |
| `/admin/usuarios/{id}/estado` | (POST) Activar o desactivar una cuenta |
| `/metas` | Tus metas activas, con progreso y proyección, y el asistente para crear una nueva |
| `/metas/{id}` | Detalle de una meta: gráfica de evolución, objetivo y proyección |
| `/metas/{id}/progreso` | (POST) Anotar el valor de hoy (solo metas de número personalizado) |
| `/metas/{id}/abandonar` | (POST) Abandonar una meta activa |
| `/informes` | Lista de meses con informe disponible |
| `/informes/{aaaa-mm}` | Informe de ese mes, pensado para imprimir o guardar como PDF |
| `/informes/{aaaa-mm}/pdf` | El mismo informe como PDF de verdad, generado con `PdfWriter` |
| `/informes/{aaaa-mm}/entrenador` | (POST) Compartir ese informe con tu entrenador activo |
| `/entrenador/clientes/{id}/informes/{aaaa-mm}` | El entrenador ve un informe que ese cliente le ha compartido |

### Experiencia de uso

| Ruta | Qué hace |
|---|---|
| `/demo/cargar` | (POST) Carga una semana de datos de ejemplo (`is_demo = 1`) |
| `/demo/borrar` | (POST) Borra todos los datos de ejemplo y nada más |
| `/api/buscar?q=` | Buscador global: pantallas, ejercicios, alimentos, recetas, rutinas, plantillas y amigos |
| `/inicio/tarjetas` | (POST) Guarda el orden y las tarjetas ocultas del inicio |
| `/perfil/apariencia` | (POST) Guarda el acento, el tamaño de letra y el alto contraste |
| `/admin` | Panel: uso, altas por semana, IA, instalación, buscador de alimentos, cola de trabajos, copias de seguridad y errores recientes |
| `/admin/usuarios` | Lista de usuarios paginada, con buscador |
| `/admin/usuarios/{id}/rol` | (POST) Cambiar el rol de una cuenta |
| `/admin/usuarios/{id}/estado` | (POST) Activar o desactivar una cuenta |
| `/admin/auditoria` | Registro de auditoría, con filtros por usuario, acción y fecha |
| `/admin/copias/{archivo}` | Descarga una copia de seguridad de la base de datos |
| `/perfil/exportar/descargar` | El enlace temporal (48 h) de una exportación completa encolada |

### Endpoints JSON

`GET /api/buscar?q=` devuelve los resultados del buscador global agrupados por tipo (6 como mucho por grupo).

`GET /api/nutricion/sugerencias?tipo=` devuelve lo que sueles tomar en esa comida (6 como mucho) con la cantidad habitual.

`/api/gym/...` y `/api/nutricion/...` devuelven solo datos del usuario con sesión iniciada. Se consumen con `fetch` desde el JavaScript propio. Todos exigen sesión; los POST, además, token CSRF por cabecera.

`/api/v1/salud/...` es la excepción y va aparte: no usa sesión ni CSRF, sino un **token personal** en la cabecera `Authorization: Bearer ...`, porque al otro lado hay un Atajo de iOS, no un navegador. Ver «Conectar con Salud de iOS».

---

## Decisiones de diseño

**Los macros de cada comida se guardan congelados.** Cuando registras una comida, `meal_entries` almacena las calorías y macros calculados en ese momento. Si más adelante corriges los datos del alimento, tu historial no cambia retroactivamente, y los resúmenes se calculan con un simple `SUM()`.

**El peso corporal tiene una única fuente de verdad.** No hay campo "peso" en el perfil: el peso actual es siempre la última fila de `body_weights`.

**El 1RM estimado se calcula al guardar la serie.** `workout_sets.estimated_1rm` se rellena con la fórmula de Epley al insertar, y solo para series de hasta 15 repeticiones, porque por encima la fórmula sobreestima. Las gráficas y los récords no tienen que recalcular nada.

**La proteína tiene un tope del 40 % de las calorías.** Sin él, una persona con mucho peso en déficit se quedaba con casi todas sus calorías en proteína y apenas hidratos.

**La caché de alimentos es compartida.** Los productos de Open Food Facts se guardan con `user_id = NULL`, así que benefician a todos los usuarios y solo se consulta la API una vez por producto.

**Casi todo funciona sin JavaScript.** El editor de rutinas, el diario y el chat usan formularios POST normales. Donde el JS aporta (añadir series, buscar alimentos, enviar mensajes) intercepta el envío y llama por `fetch` a la misma ruta: el controlador detecta cómo llega la petición y responde con JSON o con una redirección.

**El acceso a datos ajenos se corta en el modelo, no en el controlador.** Las tablas sin `user_id` propio (`routine_days`, `routine_exercises`, `recipe_items`, `diet_plan_meals`) comprueban la propiedad subiendo por la jerarquía con un `JOIN`. Un `id` manipulado en la URL devuelve «no existe», no los datos de otro.

**Las entradas estimadas son entradas normales.** Lo que viene de una foto o de una entrada rápida se guarda en `meal_entries` con `food_id` y `recipe_id` a NULL y un `source` que lo identifica (`ai_photo`, `quick`), igual que ya hacían las comidas de un plan (`diet_plan`). Los resúmenes no distinguen y el diario las etiqueta. Si ajustas los gramos de una de ellas, los macros congelados se reescalan proporcionalmente.

**Los ejercicios se crean donde se necesitan.** El selector de ejercicios del editor de rutinas y del registro de entreno lleva debajo un mini formulario para crear uno nuevo sin salir de la página. Con JavaScript, el ejercicio aparece en el desplegable ya elegido; sin él, se crea y se vuelve a la misma página. Es el mismo `POST /gym/ejercicios` del catálogo, que responde JSON cuando la petición llega por `fetch`.

**El tema oscuro son solo variables.** Toda la paleta vive en variables CSS en `:root`; el bloque oscuro las redefine y nada más. Se activa por la preferencia del sistema o con el botón de la barra superior, que guarda la elección en `localStorage`. `theme.js` la aplica antes del primer pintado para que no haya destello, y por eso es el único script que se carga sin `defer`.

**Iconos SVG en línea, no emoji.** Los emoji se dibujan distintos en cada sistema y desentonan en una interfaz. El helper `icon()` devuelve un SVG de trazo que hereda el color del texto y no necesita ninguna petición ni permiso en la CSP.

**El entreno de hoy se deduce, no se programa.** No hay calendario: el dashboard mira cuál fue tu último día de rutina y propone el siguiente, volviendo al principio al terminar la vuelta.

---

## Seguridad

- Contraseñas con `password_hash()` / `password_verify()` (bcrypt) y rehash automático si cambia el coste.
- **Todas** las consultas usan PDO con sentencias preparadas reales (`ATTR_EMULATE_PREPARES = false`). Lo único que se interpola en SQL son enteros acotados con `max()`/`min()` y literales `ASC`/`DESC` elegidos por un ternario.
- Token CSRF obligatorio en todo POST, tanto en formularios como en las llamadas `fetch`. Lo valida el constructor de `Controller`, así que no hay forma de olvidarlo en un controlador nuevo.
- Toda salida se escapa con `htmlspecialchars()` a través del helper `e()`.
- Sesiones con cookies `HttpOnly`, `SameSite=Lax` y `Secure` bajo HTTPS. El identificador se regenera al iniciar sesión y cada 30 minutos.
- Bloqueo temporal tras 5 intentos fallidos por cuenta y 30 por IP en 15 minutos: lo primero frena la fuerza bruta contra alguien concreto, lo segundo el probar una contraseña común contra miles de cuentas.
- Cuando el email no existe se calcula igualmente un hash bcrypt real y se descarta, para que el tiempo de respuesta no delate qué correos están registrados. (Un hash inventado no sirve: `password_verify()` lo rechaza al instante.)
- Cambiar la contraseña cierra las sesiones abiertas en otros dispositivos: cada sesión guarda con qué contraseña se abrió y deja de valer si esa marca cambia.
- El límite diario de la IA vive en su propia tabla `ai_usage_daily`, no se deduce del historial. Si se contara el historial, bastaría con borrar una conversación para reiniciar la cuota y seguir gastando la clave de la API.
- Los tokens de recuperación se guardan hasheados con HMAC-SHA256; el enlace caduca en 60 minutos, solo se puede usar una vez y hay un límite de 3 peticiones por cuenta y hora.
- El formulario de recuperación responde siempre lo mismo, exista o no la cuenta.
- Las redirecciones internas validan la ruta con `is_safe_internal_path()`, que rechaza `//otro-dominio.com`, las URLs con esquema y los saltos de línea. El «volver atrás» compara el host exacto del referer.
- Los mensajes que van al log se pasan a una sola línea y se recortan, para que nadie pueda falsificar entradas.
- Cabeceras `Content-Security-Policy` (sin `unsafe-inline` en scripts), `Strict-Transport-Security`, `X-Content-Type-Options`, `Referrer-Policy` y `Permissions-Policy`. Solo danieldiaz.es (danielOS) puede mostrar la app dentro de un iframe, con `frame-ancestors`; no se envía `X-Frame-Options`.
- El JavaScript escapa a mano los cinco caracteres peligrosos antes de construir HTML. El truco de `textContent` + `innerHTML` **no** vale: no escapa las comillas, y un nombre de producto de Open Food Facts con `"` podría salirse de un atributo.
- Las claves de API (Anthropic, Open Food Facts) viven solo en `config/config.php`. El navegador nunca las ve: siempre llama a endpoints PHP propios.
- El enlace de recuperación se construye con `app.url` de la configuración, no con la cabecera `Host`, así que no se puede envenenar.
- Las claves de API de los usuarios se guardan cifradas con AES-256-GCM; en la interfaz solo se ven sus últimos cuatro caracteres, y no se envían nunca al navegador.
- Las fotos de comida se validan por contenido (`getimagesizefromstring()`), se limitan a 3 MB y no se guardan en ningún sitio: viajan a la API dentro de la petición y se descartan.
- El `return_to` del formulario de crear ejercicio pasa por `is_safe_internal_path()`: un valor como `//otro-dominio.com` acaba en el catálogo, no fuera de la aplicación.
- **Borrar la cuenta** (`/perfil/borrar`, RGPD) exige la contraseña actual y una casilla de confirmación. Borra primero los archivos de las imágenes de tus ejercicios propios y después la fila de `users`: todas las tablas con `user_id` (incluidas las de amigos y rutinas compartidas) tienen `ON DELETE CASCADE`, así que una única sentencia arrastra el resto. El registro del borrado en `/logs` guarda el ID, nunca el email. El registro de auditoría (`audit_log`) también anota el borrado, pero ANTES de ejecutarlo: su `user_id` pasa a NULL (`ON DELETE SET NULL`), así que el hecho sobrevive a la cuenta.
- **Límite de peticiones** (`RateLimiter`) por IP: 10/15 min en login y registro, 5/hora en recuperar contraseña, 120/hora en toda la API JSON y en los perfiles públicos (`/u/{slug}`). Responde 429 con `Retry-After`. Complementa, no sustituye, al bloqueo por email+IP de más arriba.
- **Registro de auditoría** (`audit_log`, sección [Infraestructura](#infraestructura)): inicios de sesión, cambios de contraseña y de rol, exportaciones, claves de IA y modo entrenador, visible en `/admin/auditoria` y, para cada usuario, en Perfil → Seguridad.
- Cabecera `Cross-Origin-Opener-Policy: same-origin`, además de las que ya había.

**Limitación conocida:** el formulario de registro sí dice si un email ya está en uso. Es un compromiso deliberado — la alternativa (registrar en silencio y avisar por correo) complica bastante el alta para lo que aporta en una aplicación personal. Si vas a abrirla a mucha gente, conviene reconsiderarlo.

---

## Velocidad

- **Servidor:** las pantallas principales responden en 3–25 ms en local (medido con `curl` sobre inicio, gimnasio, entreno, diario y progreso).
- **Compresión:** `public/.htaccess` comprime HTML, CSS, JavaScript, JSON y SVG (Brotli si el servidor lo tiene, si no gzip). `main.css` pasa de ~200 KB a ~40 KB por la red y `app.js` de ~26 KB a ~8 KB. Se declaran `text/javascript` y `application/javascript` porque cada servidor usa uno.
- **Caché:** el CSS y el JavaScript van siempre con `?v=<fecha del archivo>` (helper `asset()`), así que se guardan un año con `immutable` y el navegador ni pregunta; al cambiar un archivo cambia su URL. `sw.js` y `manifest.webmanifest` van con `no-cache` para que las actualizaciones lleguen siempre.
- Comprobado con un Apache 2.4 local con el `.htaccess` real (cabeceras `Content-Encoding`, `Cache-Control` y `Expires`).

## Mantenimiento

**Copias de seguridad.** Desde esta versión ya no hace falta hacerlo a mano: `database/cron/copia-seguridad.php` genera una copia diaria (SQL comprimido en `storage/backups/`, 7 días de retención) y se descarga desde `/admin`. Sigue siendo buena idea exportar también desde phpMyAdmin de vez en cuando (**Exportar → Rápido → SQL**) como copia adicional fuera del propio hosting.

**Tres crons nuevos para hPanel (sección "infraestructura").** En **hPanel → Avanzado → Cron Jobs**, además de los que ya hubiera (avisos y resumen semanal):

| Tarea | Frecuencia | Comando (con SSH) | Sin SSH (por URL) |
|---|---|---|---|
| Cola de trabajos | cada 10 minutos | `php /ruta/al/proyecto/database/cron/trabajos.php` | `https://tudominio.com/cron-trabajos.php?token=...` |
| Copia de seguridad | 1 vez al día (madrugada) | `php /ruta/al/proyecto/database/cron/copia-seguridad.php` | `https://tudominio.com/cron-copia-seguridad.php?token=...` |
| Resumen semanal *(ya existía, cambia por dentro)* | domingos 18:00 | `php /ruta/al/proyecto/database/cron/resumen-semanal.php` | `https://tudominio.com/cron.php?tarea=resumen-semanal&token=...` |

El resumen semanal sigue programándose igual que antes; por dentro ahora encola un trabajo por usuario en vez de mandar los correos uno detrás de otro, así que si SMTP falla a mitad, se reintenta solo (hasta 3 veces) sin repetir todo el envío. El token (`security.cron_token` en `config.php`) es el mismo que ya usan `cron.php` y `cron-avisos.php`.

**Límites de PHP en hPanel.** Ninguno de los cuatro puntos de esta versión necesita subir `max_execution_time` ni `memory_limit` para una instalación normal: la copia de seguridad va tabla a tabla con un cursor (sin cargar nada entero en memoria) y la exportación ZIP y el resumen semanal ya se procesaban así. Si tu base de datos es muy grande (varios GB) y `copia-seguridad.php` se queda corto de tiempo, sube `max_execution_time` en **hPanel → PHP → Configuración de PHP** solo para ese cron.

**Logs.** `/logs` acumula un archivo por día. Bórralos de vez en cuando o añade una tarea programada. No crecen mucho: solo se registran avisos y errores.

**Limpieza automática.** Los intentos de acceso de más de 7 días se borran solos (una de cada 50 peticiones dispara la limpieza).

**Actualizar el catálogo de alimentos.** Los productos de Open Food Facts se refrescan solos a los 90 días. Si quieres forzarlo:

```sql
UPDATE foods SET last_synced_at = NULL WHERE source = 'off';
```

**Actualizar a una versión nueva.** Sube los archivos por FTP encima de los anteriores (`config/config.php` no se toca) e importa desde phpMyAdmin los archivos de `database/migrations/` que sean posteriores a tu última actualización. Si añadiste claves nuevas a `config.example.php`, cópialas a tu `config.php` (por ejemplo `ai.daily_photo_limit`, `ai.daily_text_limit` o `ai.daily_label_limit`; sin ellas se usan los valores por defecto).

**Migración `2026-09-11-bienvenida-y-checklist.sql`.** Añade a `user_profiles` las columnas `onboarded_at` (cuándo terminaste o saltaste la bienvenida) y `hide_checklist` (si ocultaste la tarjeta «Empieza bien»). Se puede ejecutar más de una vez sin problema: cada `ALTER TABLE` se prepara solo si la columna todavía no existe (consulta a `information_schema`, no hay procedimientos almacenados). A quien ya tuviera cuenta se le marca `onboarded_at` con su fecha de alta la primera vez que se aplica, así no le aparece la bienvenida.

**Cambiar de modelo de IA.** Cada usuario lo cambia en **Perfil → Asistente de IA** sin tocar nada del servidor. Para el chat, un modelo pequeño (Claude Haiku 4.5, GPT-5 mini) suele bastar y es bastante más barato; para las fotos y los planes compensa uno intermedio.

---

## Resolución de problemas

**«Falta la configuración»**
No has copiado `config.example.php` como `config.php`, o está en la carpeta equivocada. Debe estar en `/config/config.php`.

**«No se pudo conectar a la base de datos»**
Revisa nombre, usuario y contraseña en `config.php`. En Hostinger llevan prefijo (`u123456789_`). El `host` casi siempre es `localhost`.

**Error 500 sin más información**
Pon `'env' => 'development'` temporalmente en `config.php` para ver la traza en pantalla, o mira `/logs/app-AAAA-MM-DD.log`. **Vuelve a `production` en cuanto lo arregles.**

**Las rutas dan 404**
Falta `mod_rewrite` o el `.htaccess` no se está leyendo. Usa el formato `index.php?r=perfil` para comprobarlo. Si así funciona, es cosa del rewrite.

**Se ven las carpetas /app o /config desde el navegador**
El dominio no apunta a `/public` y falta el `.htaccess` de la raíz (o el de esa carpeta): los clientes FTP a veces no suben los archivos ocultos. Súbelos de nuevo con «mostrar archivos ocultos» activado, o apunta el dominio a `/public` en hPanel.

**El buscador de alimentos no encuentra nada de Open Food Facts**
Ejecuta `database/diagnostico.php`. Suele ser falta de cURL o conexiones salientes bloqueadas. La aplicación sigue funcionando con la base local.

**El correo de recuperación no llega**
Con el driver `mail` es lo normal: mira la carpeta de spam y, mejor, cambia a `smtp` con un buzón de tu dominio.

**La IA responde «La clave de API no es válida o no tiene permisos»**
Entra en **Perfil → Asistente de IA**, vuelve a pegar la clave entera y pulsa **Probar la conexión**. Si el proveedor la ha revocado o la cuenta no tiene saldo, genera una nueva en su consola.

**«El modelo elegido no existe o no está disponible para esta clave»**
El identificador está mal escrito o esa cuenta no tiene acceso a ese modelo. Elige uno de la lista o corrige el identificador en el perfil.

**Nadie puede usar la IA tras cambiar `encryption_key` o la contraseña de la base de datos**
Es lo esperado: las claves guardadas se cifraron con la clave anterior. Cada usuario tiene que pegar la suya de nuevo en su perfil.

**La foto no se sube o da error de tamaño**
Con JavaScript la foto se reduce en el navegador y pesa unos cientos de KB, así que esto casi siempre significa que el navegador tiene JavaScript desactivado o que el archivo no es una imagen. Sin JavaScript el límite es de 3 MB y además manda `upload_max_filesize` de PHP (en hPanel → Avanzado → Configuración PHP).

**«La IA no devolvió un análisis con el formato esperado»**
Igual que con los planes: el modelo se salió del JSON. Vuelve a intentarlo o prueba con otra foto. Si pasa siempre, mira `/logs`: si aparece `output_config` en el error, el modelo configurado no admite salida estructurada y la aplicación ya reintenta sin ella.

**«La IA no devolvió un plan con el formato esperado»**
Ocasionalmente el modelo se sale del JSON pedido. Vuelve a intentarlo; si pasa siempre, prueba con menos días o con otro modelo.

---

## Vista previa sin instalar nada

La carpeta `preview/` tiene veinticuatro pantallas. Abre `preview/index.html` en el navegador y las ves todas.

Son **el HTML que devolvió la aplicación funcionando de verdad**: se registró un usuario, se completó el perfil, se creó una rutina, se apuntó un entreno, se registraron comidas (una de ellas estimada por foto), se guardó un plan de dieta y se configuró la clave de IA. Los números que se ven (TMB, objetivo de calorías, 1RM estimado, volumen) los calculó el código. Siguen el tema claro u oscuro del sistema.

Se les ha quitado el JavaScript, así que los formularios, el buscador de alimentos y las gráficas no responden en la captura.

---

## Tests

Suite propia en `tests/`, sin Composer ni PHPUnit: un runner casero (`tests/run.php`) que
descubre los archivos `*Test.php` y ejecuta sus métodos `test*()`.

```bash
./tests.sh              # todo: unitarios + integración + HTTP
./tests.sh Unit          # solo los que no tocan la base de datos
./tests.sh Integration   # modelos contra una BD "fuerzalia_test" separada
./tests.sh Strength      # cualquier test cuyo nombre contenga "Strength"
```

- **Unitarios** (`tests/Unit`): `StrengthCalculator`, `NutritionCalculator`, `Validator`,
  `Crypto`, `PushService` (validado contra el vector del RFC 8291), `Router`, los helpers y
  el parser de JSON de `AIService`; y de cardio-y-salud, la estimación de calorías por MET
  (`MetCalculator`), el lector del JSON de Health Auto Export, la nota de recuperación
  (`RecoveryService::evaluate`) y la estimación de fase del ciclo (`CycleService`). No tocan MySQL.
- **Integración** (`tests/Integration`): `User`, `Routine`, `WorkoutSet`, `MealEntry`,
  `UserAiSettings`, `Friendship` y `ApiToken` (autenticación por token de la API de salud:
  válido, revocado, inexistente, ausente y límite de peticiones por hora), contra una base
  de datos de test (`fuerzalia_test` por defecto; cambiable con `FUERZALIA_TEST_DB`) que se
  trunca entera antes de cada test. Si hay varias copias del proyecto ejecutando la suite a
  la vez, dale a cada una su propia base (`FUERZALIA_TEST_DB=fuerzalia_test_loquesea`): si no,
  se pisan los `TRUNCATE` unas a otras y salen fallos que no son del código.
- **HTTP** (`tests/Http`): levanta su propio `php -S` en un puerto libre y recorre todas
  las rutas GET de `public/index.php` comprobando que no hay errores de PHP colados en el
  HTML, más una comprobación de que un token CSRF inválido responde 419.

Detalles y cómo escribir un test nuevo en [`tests/README.md`](tests/README.md).

---

## Desarrollo en local

### Lo más rápido: `./arrancar.sh`

Necesitas PHP 8 y MySQL. En macOS, con [Homebrew](https://brew.sh):

```bash
brew install php mysql
brew services start mysql
```

Y ya:

```bash
./arrancar.sh
```

El script comprueba las extensiones de PHP, crea la base de datos, importa el esquema
y los datos iniciales, genera un `config/config.php` de desarrollo, pasa el diagnóstico
y levanta el servidor en **http://localhost:8000**. Se puede ejecutar las veces que
haga falta: si algo ya existe, no lo toca.

Puedes cambiar los valores por defecto sin editar nada:

```bash
DB_USER=miusuario DB_PASS=micontraseña PUERTO=8080 ./arrancar.sh
```

Para empezar de cero con la base de datos vacía:

```bash
mysql -u root -e 'DROP DATABASE fuerzalia' && ./arrancar.sh
```

### Sin instalar PHP ni MySQL: Docker

```bash
docker compose up
```

Levanta PHP y MySQL en contenedores e importa el esquema en el primer arranque.
Después, **http://localhost:8080**. Para reiniciar la base de datos:
`docker compose down -v && docker compose up`.

### A mano

```bash
mysql -u root -e "CREATE DATABASE fuerzalia CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root fuerzalia < database/schema.sql
mysql -u root fuerzalia < database/seeds.sql

# Configuración: copia la plantilla y pon user 'root', pass '' y name 'fuerzalia'
cp config/config.example.php config/config.php

php -S localhost:8000 -t public
```

Después, `php database/diagnostico.php` confirma que todo está en su sitio.

Con `'env' => 'development'` se muestran los errores con su traza. Con `'driver' => 'log'` en el correo, los emails se escriben en `/logs` en vez de enviarse.

**Antes de subir a Hostinger**, vuelve a `'env' => 'production'` y pon la `app.url` de tu dominio.

---

## Aviso

Fuerzalia es una herramienta de seguimiento personal. Los cálculos de calorías y macronutrientes son estimaciones orientativas, y las propuestas del asistente las genera un modelo de lenguaje que puede equivocarse. **Nada de esto sustituye el consejo de un profesional sanitario o de un dietista-nutricionista colegiado.**
