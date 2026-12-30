# Manual de usuario - Plataforma NEP

## 1. Para qué sirve este sistema

La plataforma NEP ayuda a registrar y dar seguimiento a los servicios que una empresa solicita a NEP.

En palabras simples, el sistema permite:

- Ver los servicios disponibles en el catálogo.
- Enviar una solicitud de servicio cuando una empresa necesita apoyo.
- Revisar el estado de las solicitudes enviadas.
- Revisar ofertas (cotizaciones OP03), imprimirlas y registrar la aceptación, el rechazo o cambios.
- Consultar y dar seguimiento a los casos de trabajo.
- Gestionar empresas, usuarios y catálogo (según el rol/permisos).
- Dejar una huella clara de lo que se ha pedido, revisado y atendido.

Este manual está pensado para personas con manejo básico de computador e internet.

## 2. Conceptos básicos

Antes de usar el sistema, conviene conocer estos términos:

- **Empresa activa**: es la empresa con la que estás trabajando en ese momento. Lo que ves y registras se asocia a esa empresa.
- **Catálogo**: lista de servicios que NEP ofrece, organizada por familias y módulos.
- **Módulo**: parte de una familia de servicios. Actualmente están disponibles los módulos **01-01 Gestión de Calidad**, **01-02 Gestión Ambiental**, **01-03 Seguridad y Salud en el Trabajo** y **01-04 Sistemas Integrados de Gestión**.
- **Servicio**: apoyo concreto del catálogo que NEP ofrece (por ejemplo, «Diagnóstico ISO 9001», «Diseño e implementación SGA» o «Auditoría SST»). Es una opción que se puede seleccionar al describir una necesidad; por sí solo no inicia ningún trabajo.
- **Solicitud**: pedido o requerimiento que envía la empresa desde el catálogo. Es la forma de registrar «necesitamos apoyo con esto». Enviar una solicitud no crea un contrato ni asigna a nadie: primero NEP la revisa. Puede incluir uno o varios servicios seleccionados, texto libre, filtros y archivos de apoyo.
- **Cotización / oferta (OP03)**: propuesta técnica y económica que prepara NEP cuando una solicitud requiere cotizar. Incluye alcance, entregables, cronograma, precio y condiciones. La empresa la revisa y decide si la acepta, la rechaza o pide cambios.
- **Contrato**: documento que NEP formaliza automáticamente cuando la empresa acepta una oferta OP03. Vincula la versión aceptada y habilita la conversión de la solicitud en caso.
- **Caso**: seguimiento del trabajo ya en marcha. Un caso puede nacer de una solicitud (cuando NEP la convierte) o crearse directamente. Tiene estado, responsable asignado, historial y archivos adjuntos (entregables).
- **Estado**: indica en qué momento va una solicitud, una cotización o un caso.
- **Adjunto**: archivo que se sube junto con una solicitud o con un caso (por ejemplo, un documento PDF, un informe o una imagen).
- **Administrador**: usuario con acceso a funciones de administración (usuarios, empresas, solicitudes administrativas y catálogo administrativo).
- **Tipo de usuario**: se define al crear la cuenta (**Empresa**, **Freelancer** o **Administrador**) y determina qué casos puede ver y si puede asignar trabajo.
- **Rol por empresa**: permisos que el administrador asigna a un usuario **dentro de una empresa específica** (`empresa`, `freelancer` o `freelancer-senior`). Se explica en detalle en la sección 5.1.

### Diferencia entre solicitud, caso y servicio

Estas tres palabras se usan seguido, pero significan cosas distintas:

| Concepto | Qué es | Quién lo crea | Dónde se sigue | Ejemplo |
| --- | --- | --- | --- | --- |
| **Servicio** | Una opción concreta del catálogo; describe un tipo de apoyo que NEP ofrece | NEP (configuración del catálogo) | Catálogo | «Diagnóstico de aspectos e impactos ambientales» |
| **Solicitud** | El pedido de la empresa cuando necesita apoyo; puede mencionar uno o varios servicios | Usuario de la empresa | **Solicitudes** | «Queremos revisar ISO 9001 y ordenar los documentos» |
| **Caso** | El seguimiento del trabajo que se va a ejecutar, con estado, responsable e historial | NEP al convertir una solicitud, o usuario con permiso directamente | **Casos** | «Diagnóstico ISO 9001 Empresa Alfa», asignado a un freelancer |

En secuencia: usted elige o describe lo que necesita y **envía una solicitud** (los **servicios** son ayudas para precisar ese pedido); NEP la revisa. Si la solicitud requiere oferta comercial, NEP prepara una **cotización OP03** y la empresa la **acepta** (con contrato formalizado) antes de que la solicitud se **convierta en caso**. Si no requiere cotización, NEP puede convertirla directamente. A partir del caso, el trabajo se sigue y se documenta en **Casos**.

> Navegar el catálogo o marcar servicios **no crea** ni solicitud ni caso. Solo se registra algo cuando se pulsa **Enviar requerimiento**.

### Términos comunes de calidad, ambiente y SST (ISO)

- **ISO 9001**: norma internacional con requisitos para un sistema de gestión de la calidad.
- **ISO 14001**: norma internacional con requisitos para un sistema de gestión ambiental.
- **ISO 45001**: norma internacional con requisitos para un sistema de gestión de la seguridad y salud en el trabajo.
- **SGC**: Sistema de Gestión de la Calidad.
- **SGA**: Sistema de Gestión Ambiental.
- **SGSST / SST**: Sistema de Gestión de Seguridad y Salud en el Trabajo.
- **SIG**: Sistema Integrado de Gestión (integra dos o más sistemas).
- **Cláusula**: parte o sección de una norma.
- **Diagnóstico**: revisión inicial para saber cómo está la empresa frente a una norma o requisito.
- **Aspecto ambiental**: elemento de las actividades de la empresa que puede interactuar con el ambiente.
- **Impacto ambiental**: cambio en el ambiente que puede ocurrir como resultado de un aspecto ambiental.
- **No conformidad**: cuando algo no cumple un requisito.
- **Acción correctiva**: acción para corregir un problema y evitar que se repita.

## 3. Cómo ingresar al sistema

1. Abra el navegador de internet (Chrome, Edge o similar).
2. Escriba la dirección del sistema que le entregó NEP.
3. En la pantalla de inicio, haga clic en **Iniciar sesión**.
4. Escriba su correo y su contraseña.
5. Haga clic en **Log in**.

### Si olvidó su contraseña

1. En la pantalla de inicio de sesión, haga clic en **Forgot your password?** (Olvidé mi contraseña).
2. Escriba su correo.
3. Revise su correo electrónico y siga las instrucciones para crear una nueva contraseña.

### Registro desde la pantalla de inicio (si está habilitado)

Dependiendo de la configuración, puede ver estas opciones:

- **Registrarme como freelancer**: crea su cuenta como especialista. Luego un administrador debe asignarle empresa y rol.
- **Registrar mi empresa**: crea la empresa y el usuario principal de la empresa.

Después de registrarse, recibirá un correo para confirmar su dirección. **Debe hacer clic en el enlace de verificación para poder entrar al sistema**; si no llega el correo, revise la carpeta de spam o correo no deseado. Por seguridad, el registro público permite máximo 3 intentos por hora desde la misma conexión e incluye controles automáticos contra registros falsos.

Si usted es cliente de una empresa que ya usa NEP, normalmente el administrador le creará su usuario.

### Si no puede entrar

Revise lo siguiente:

- Que el correo esté bien escrito.
- Que la contraseña no tenga mayúsculas activadas por error.
- Que su usuario esté activo (no deshabilitado).
- Si el problema continúa, contacte al administrador de NEP.

## 4. Pantalla principal (Dashboard)

Al entrar verá el **Panel de inicio**. Esta pantalla muestra un resumen según su rol y la empresa activa.

Puede encontrar:

- El nombre de la empresa con la que está trabajando.
- Cantidad de casos por estado: **Nuevo**, **En análisis**, **En ejecución** y **Cerrado**.
- Casos abiertos.
- Casos cerrados recientes.
- Actividad reciente (o casos abiertos asignados, según el perfil).
- Indicadores de carga por especialista (para perfiles con permiso de gestión).

Si el usuario es administrador, también puede ver un resumen global del ecosistema (empresas, usuarios y casos).

### Cómo usar el panel

- Haga clic en una tarjeta o número para ir al listado de casos filtrado.
- Use el menú superior para moverse a **Casos**, **Catálogo** o **Solicitudes**.
- Si ve un aviso de que no tiene empresa asignada, pida al administrador que lo vincule a una empresa.

## 5. Menú principal y permisos

Las opciones que verá dependen de su usuario y permisos.

### Opciones comunes (usuarios de empresa / especialistas)

- **Dashboard**: resumen general.
- **Casos**: seguimiento de trabajos.
- **Catálogo**: servicios disponibles (si tiene permiso).
- **Solicitudes**: requerimientos enviados por la empresa (si tiene permiso).
- **Cotizaciones**: ofertas emitidas por NEP para la empresa activa (rol `empresa` y personal interno NEP).
- **Profile**: datos de su cuenta.

### Opciones de administración (solo administradores)

- **Administración**: gestión de usuarios.
- **Empresas**: gestión de empresas.
- **Solicitudes OP04**: gestión administrativa de solicitudes.
- **Cotizaciones OP03**: gestión interna de cotizaciones y ofertas; desde allí se accede a **Tarifas y parámetros**.
- **Catálogo** (admin): administración del catálogo (familias/módulos/componentes/servicios), normas y opciones.

### Empresa activa (selector)

En la parte superior puede aparecer el selector de **empresa activa**.

- Si trabaja con más de una empresa, elija la correcta antes de crear una solicitud o revisar casos.
- Si solo tiene una empresa, el sistema la muestra como referencia.
- Un mismo usuario puede estar vinculado a varias empresas y tener un rol distinto en cada una.

### 5.1. Tipos de usuario y roles por empresa

Para entender por qué dos personas ven cosas distintas en la plataforma, hay que separar **dos conceptos que no son lo mismo**:

1. **Tipo de usuario** (se elige al crear la cuenta; no cambia cuando se asigna un rol):
   - **Empresa** (`company_user`): coordina el trabajo de la empresa.
   - **Freelancer** (`specialist`): ejecuta los casos que se le asignan.
   - **Administrador** (`ecosystem_admin`): gestiona toda la plataforma.
2. **Rol por empresa** (lo asigna el administrador en **Administración > Usuarios > Asignar rol**, eligiendo primero la empresa y luego el rol):
   - `empresa`
   - `freelancer`
   - `freelancer-senior`

Además, para el **personal interno de NEP** existen roles globales (no se asignan por empresa): `admin` (acceso completo), `op03` (prepara, gestiona y emite cotizaciones) y `direccion` (aprueba ofertas y administra tarifas). Desde la pantalla de administración los nuevos usuarios de tipo **Administrador** reciben el rol `admin`; los roles `op03` y `direccion` se asignan a nivel interno por el equipo técnico.

**Regla clave:** el **Tipo** controla la *visibilidad de los casos* y la *capacidad de asignar*; el **Rol** controla los *permisos* (crear casos, enviar solicitudes, ver y aceptar cotizaciones, etc.). El rol por empresa se define **por empresa**, así que una persona puede ser `freelancer` en una empresa y `freelancer-senior` o `empresa` en otra.

#### Permisos de cada rol dentro de una empresa

| Acción | `freelancer` | `freelancer-senior` | `empresa` |
| --- | :---: | :---: | :---: |
| Ver el panel de inicio y el catálogo | Sí | Sí | Sí |
| Ver casos y cambiar su estado | Sí | Sí | Sí |
| Subir y descargar adjuntos del caso (y eliminar los propios) | Sí | Sí | Sí |
| Crear un caso manualmente | No | No | Sí |
| Enviar solicitudes desde el catálogo | No | No | Sí |
| Ver solicitudes de la empresa y sus adjuntos | No | No | Sí |
| Ver cotizaciones y aceptar, rechazar o pedir cambios en ofertas | No | No | Sí |
| Ver datos de la empresa | Sí | Sí | Sí |
| Consultar especialistas (`especialistas.ver`) | No | Sí | Sí |

#### Diferencia entre `freelancer` y `freelancer-senior`

En el trabajo diario **son equivalentes**: ambos pueden ver y gestionar sus casos asignados, moverlos de estado y subir entregables. La única diferencia es que `freelancer-senior` tiene el permiso adicional `especialistas.ver` (consultar el listado de especialistas), que **todavía no está conectado a ninguna pantalla**. Por ahora, elegir uno u otro no cambia lo que el freelancer ve o hace.

#### Diferencia entre `freelancer` y `empresa` para un mismo freelancer

Si un usuario **Tipo Freelancer** recibe el rol `empresa` en una empresa, queda con un perfil mixto:

- **Gana** los permisos del rol: puede crear casos manualmente, enviar requerimientos desde el catálogo, consultar las solicitudes de esa empresa y sus adjuntos.
- **Sigue limitado por su Tipo Freelancer**:
  - Solo ve **los casos asignados a él**, no todos los de la empresa.
  - **No puede asignar** casos a otros freelancers.
  - Su panel sigue mostrando **Mis casos abiertos** (los más antiguos primero), sin contador de *Sin asignar* ni indicadores de carga por especialista, y no puede usar el filtro **Asignado**.

En cambio, un usuario **Tipo Empresa + rol `empresa`** ve **todos los casos de la empresa**, puede **asignarlos** a freelancers activos y vinculados, crear casos y enviar solicitudes.

#### Configuración recomendada

| Para qué | Tipo de usuario | Rol por empresa |
| --- | --- | --- |
| Coordinar, asignar casos y enviar solicitudes | **Empresa** | `empresa` |
| Ejecutar los casos asignados y entregar archivos | **Freelancer** | `freelancer` (o `freelancer-senior`) |
| Administrar usuarios, empresas, solicitudes y catálogo | **Administrador** | No requiere rol por empresa |

> Asignar el rol `empresa` a un freelancer solo para que pueda enviar solicitudes funciona, pero **no lo convierte en coordinador**: seguirá viendo únicamente sus propios casos y no podrá distribuir trabajo.

#### Roles internos de NEP para cotizaciones OP03

| Rol global | Qué puede hacer en OP03 |
| --- | --- |
| `op03` | Iniciar y editar cotizaciones, recalcular, enviar a revisión y aprobación, emitir ofertas, crear nuevas versiones, cancelar y consultar tarifas. |
| `direccion` | Aprobar o devolver a borrador, emitir ofertas, consultar y actualizar **Tarifas y parámetros**. |
| `admin` | Todas las funciones anteriores, además de administrar empresas, usuarios y catálogo. |

## 6. Catálogo de servicios

El catálogo permite conocer qué servicios ofrece NEP y, si su usuario tiene permiso, enviar solicitudes.

### 6.1. Cómo entrar al catálogo

1. En el menú superior, haga clic en **Catálogo**.
2. Verá las familias de servicios.
3. Busque la familia **01 - Sistemas de Gestión, Normas y Cumplimiento**.
4. Dentro de esa familia, ubique el módulo que necesita:
   - **01-01 Gestión de Calidad**
   - **01-02 Gestión Ambiental**
   - **01-03 Seguridad y Salud en el Trabajo**
   - **01-04 Sistemas Integrados de Gestión**

Los módulos disponibles para consulta y solicitud pueden cambiar con el tiempo. Los módulos marcados como **Próximamente** no están habilitados para solicitudes.

### 6.2. Qué contiene el módulo 01-01 Gestión de Calidad

Este módulo está orientado a temas de calidad y a la norma ISO 9001. Está organizado en componentes:

- **A. Diagnóstico y Evaluación**
- **B. Diseño, Desarrollo e Implementación**
- **C. Gestión y Control Operacional**
- **D. Auditorías, Desempeño y Mejora**
- **E. Consultoría, Capacitación, Mantenimiento y Servicios Especializados**

Ejemplos de servicios:

- Diagnóstico ISO 9001 completo o por cláusula.
- Evaluación de brechas de calidad.
- Diseño e implementación SGC.
- Manual de calidad cuando se contrate.
- PQP y planes de inspección y ensayo (ITP).
- Auditorías internas o a proveedores.
- Consultoría y formación de calidad.

### 6.3. Qué contiene el módulo 01-02 Gestión Ambiental

Este módulo está orientado a temas ambientales y a la norma ISO 14001. Componentes:

- **A. Diagnóstico y Evaluación**
- **B. Diseño, Desarrollo e Implementación**
- **C. Gestión y Control Operacional**
- **D. Auditorías, Desempeño y Mejora**
- **E. Consultoría, Capacitación, Mantenimiento y Servicios Especializados**

Ejemplos de servicios:

- Diagnóstico ISO 14001 completo o parcial.
- Diagnóstico de aspectos e impactos y cumplimiento ambiental.
- Diseño e implementación SGA.
- Matrices, procedimientos, planes y formatos ambientales.
- Gestión de residuos, emisiones, efluentes y monitoreo.
- Auditorías SGA, indicadores y acciones correctivas.
- Consultoría, capacitación y apoyo a certificación ISO 14001.

### 6.4. Qué contiene el módulo 01-03 Seguridad y Salud en el Trabajo

Este módulo está orientado a seguridad, higiene, salud ocupacional e ISO 45001. Componentes:

- **A. Diagnóstico y Evaluación**
- **B. Diseño, Desarrollo e Implementación**
- **C. Gestión y Control Operacional**
- **D. Auditorías, Desempeño y Mejora**
- **E. Consultoría, Capacitación, Mantenimiento y Servicios Especializados**

Ejemplos de servicios:

- Diagnóstico ISO 45001 completo o parcial.
- Evaluación de brechas y diagnóstico de peligros/riesgos.
- Diseño e implementación SGSST.
- Identificación de peligros y evaluación de riesgos.
- Inspecciones, investigación de incidentes y acciones preventivas.
- Higiene industrial y vigilancia preventiva.
- Auditorías SST, indicadores y acciones correctivas.
- Consultoría, formación y apoyo a certificación ISO 45001.

### 6.5. Qué contiene el módulo 01-04 Sistemas Integrados de Gestión

Este módulo está orientado a integrar dos o más sistemas de gestión (calidad, ambiente, SST u otros aplicables). Componentes:

- **A. Diagnóstico y Evaluación**
- **B. Diseño, Desarrollo e Implementación**
- **C. Gestión y Control Operacional**
- **D. Auditorías, Desempeño y Mejora**
- **E. Consultoría, Capacitación, Mantenimiento y Servicios Especializados**

Ejemplos de servicios:

- Diagnóstico conjunto de sistemas.
- Evaluación de brechas e integración de requisitos.
- Diseño e implementación de SIG.
- Manual/políticas/objetivos y matrices integradas.
- Controles y registros integrados por especialidad.
- Auditorías integradas e indicadores.
- Consultoría y apoyo a certificaciones integradas.

### 6.6. Importante

- Navegar por el catálogo **no crea** solicitudes, casos ni contratos.
- Solo se crea una solicitud cuando usted completa el formulario y pulsa **Enviar requerimiento**.
- Los módulos que aparecen como **Próximamente** no están habilitados para solicitudes.

## 7. Cómo enviar una solicitud de servicio (módulos 01-01 a 01-04)

Esta es la tarea principal para registrar una necesidad de la empresa.

### Paso 1: Entrar al módulo

1. Vaya a **Catálogo**.
2. Haga clic en el módulo que corresponda:
   - **01-01 Gestión de Calidad**
   - **01-02 Gestión Ambiental**
   - **01-03 Seguridad y Salud en el Trabajo**
   - **01-04 Sistemas Integrados de Gestión**

### Paso 2: Describir la necesidad

En el campo **Cuéntanos qué necesitas**, explique con palabras sencillas lo que necesita la empresa.

Ejemplo (calidad):

> "Necesitamos revisar si la empresa cumple con ISO 9001 y ordenar los documentos básicos del sistema de calidad."

Ejemplo (ambiental):

> "Necesitamos identificar los aspectos e impactos ambientales y definir controles para residuos y emisiones."

Ejemplo (SST):

> "Necesitamos evaluar los peligros y riesgos de la operación y definir controles para prevenir incidentes."

Ejemplo (SIG):

> "Queremos integrar nuestro sistema de calidad y de ambiente en un SIG y preparar una auditoría integrada."

No se preocupe por usar términos técnicos. Lo importante es que se entienda la necesidad.

### Paso 3: Seleccionar servicios (opcional, pero recomendado)

Marque uno o varios servicios que se parezcan a lo que necesita.

- Puede seleccionar servicios de distintos componentes del mismo módulo.
- Si un servicio necesita aclaración, escriba el detalle en el campo correspondiente.

### Paso 4: Completar filtros o contexto (opcional)

Estos campos ayudan a NEP a entender mejor la solicitud:

- **Alcance**: sistema completo, componente, documento, servicio puntual, etc.
- **Norma**: por ejemplo ISO 9001, ISO 14001 o ISO 45001.
- **Edición**: por ejemplo ISO 9001:2015, ISO 14001:2015 o ISO 45001:2018.
- **Cláusula**: la sección de la norma, si aplica.
- **Tipo de asistencia**: consultoría, auditoría, formación, inspección, etc.
- **Clase de documento**: manual, procedimiento, formato, plan, informe, etc.

Si no sabe qué elegir, déjelo en blanco o en **Por definir**.

### Paso 5: Adjuntar archivos (opcional)

Puede subir archivos de apoyo, como documentos PDF, Word, Excel, imágenes o ZIP.

Reglas:

- Máximo **5** archivos.
- Cada archivo puede pesar hasta **10 MB**.
- Formatos permitidos: `pdf, doc, docx, xls, xlsx, jpg, jpeg, png, webp, zip`.

### Paso 6: Revisar

1. Haga clic en **Revisar solicitud**.
2. Verifique la información: texto, servicios seleccionados y archivos.
3. Si necesita cambiar algo, haga clic en **Volver a editar**.

### Paso 7: Enviar

1. Haga clic en **Enviar requerimiento**.
2. El sistema guardará la solicitud y mostrará un mensaje de confirmación.
3. Podrá ver la solicitud creada con su referencia.

### Cancelar una solicitud

Si hace clic en **Cancelar**, el sistema le pedirá confirmación. Si confirma, limpia el borrador y no guarda ningún registro.

## 8. Consultar solicitudes (usuarios)

En el menú **Solicitudes** puede ver los requerimientos enviados.

### Qué puede hacer

- Ver la referencia, título, estado y fecha.
- Filtrar por estado.
- Buscar por referencia, título o texto.
- Abrir una solicitud para ver el detalle.

### Estados de una solicitud

- **Recibido**: NEP ya recibió la solicitud.
- **En revisión**: NEP la está revisando.
- **Clasificado**: NEP la revisó y la dejó organizada e identificada para decidir el siguiente paso; todavía no es un caso.
- **En cotización OP03**: NEP está preparando, aprobando o esperando la decisión sobre la oferta.
- **Cotización aceptada**: la empresa aceptó la oferta y NEP formalizó el contrato; ya puede convertirse en caso.
- **Cotización rechazada**: la empresa rechazó la oferta; OP03 puede preparar una nueva versión o la solicitud puede clasificarse/descartarse.
- **Convertido en caso**: la solicitud pasó a seguimiento como caso.
- **Descartado**: no se continuará con esa solicitud (con motivo registrado).

### Qué significa que una solicitud se marque como «Clasificada»

Que una solicitud aparezca como **Clasificada** significa que un administrador de NEP la **revisó y la reconoció como una solicitud válida y entendible**, dejando registro de quién la revisó y cuándo. Es un paso de organización interna, **no un trabajo iniciado**:

- **No crea un caso todavía** ni asigna a un freelancer.
- **No cambia lo que usted envió**: se conservan el texto, los servicios seleccionados, los filtros y los archivos adjuntos de la solicitud.
- El objetivo es que NEP tenga claro de qué se trata y pueda definir el siguiente paso: **iniciar una cotización OP03**, **convertirla en caso** (donde se ajustan el título y la descripción del trabajo) o, si no procede, **descartarla** con motivo.
- El seguimiento sigue en **Solicitudes**. Solo cuando el estado cambia a **Convertido en caso** aparece el trabajo en **Casos**, con responsable, estado de ejecución e historial.
- Una vez **Clasificada**, la solicitud ya no vuelve a **Recibido** ni a **En revisión**: desde ese estado puede pasar a **En cotización OP03**, **Convertido en caso** o **Descartado**.

En palabras sencillas: **Clasificada = «NEP ya la leyó, la entendió y está listo para decidir el siguiente paso»**. Si ve ese estado y aún no aparece en **Casos**, significa que todavía falta la cotización o la conversión al caso.

## 9. Gestión administrativa de solicitudes (administradores)

Los administradores pueden gestionar solicitudes desde **Solicitudes OP04** (administración).

### Qué puede hacer un administrador

- Ver todas las solicitudes.
- Filtrar por estado, empresa y búsqueda.
- Abrir el detalle de una solicitud.
- Cambiar estado (según transiciones permitidas):
  - **Poner en revisión**
  - **Clasificar**
  - **Descartar** (requiere motivo)
- **Iniciar cotización OP03** para preparar una oferta (si no existe una cotización previa para esa solicitud).
- Convertir una solicitud en caso (según las reglas de la sección 16).

En la ficha administrativa aparece una tarjeta **Cotización OP03**: si ya existe una oferta, muestra su referencia, versión, estado, total cliente, contrato (si lo hay) y el botón **Abrir cotización**; si todavía no existe, permite **Iniciar cotización OP03** (según permisos).

### Convertir una solicitud en caso

En el detalle administrativo de la solicitud:

1. Revise o ajuste el **Título del caso**.
2. Revise o ajuste la **Descripción / alcance para el caso**.
3. Haga clic en **Convertir en caso**.

El sistema crea el caso y vincula la solicitud con ese caso. Si la solicitud tiene una cotización OP03, el botón solo está habilitado cuando la oferta vigente fue **aceptada por el cliente** y NEP formalizó el contrato; de lo contrario se muestra un aviso explicando el bloqueo.

## 10. Consultar y gestionar casos

En el menú **Casos** puede ver el trabajo en seguimiento.

### Qué puede hacer

- Ver la lista de casos de la empresa activa.
- Filtrar por estado.
- Filtrar por asignado (según permisos/rol).
- Ver casos cerrados recientes (filtro de 30 días cuando aplica).
- Abrir un caso para ver su detalle, archivos adjuntos e historial.
- Crear un caso manualmente (si tiene permiso).
- Asignar un caso a un especialista (si tiene permiso).
- Cambiar el estado del caso (si tiene permiso).
- Adjuntar y descargar documentos del caso (si tiene permiso).

### Estados de un caso

- **Nuevo**: el caso fue creado.
- **En análisis**: se está revisando la información.
- **En ejecución**: se está trabajando en la solución.
- **Cerrado**: el caso terminó.

### Nota sobre permisos

Algunos usuarios pueden crear casos, asignarlos o cambiar estados, según el **tipo de usuario** y el **rol por empresa**. Si no ve un botón, es normal: su usuario puede tener acceso solo de consulta o estar limitado por su tipo. Consulte la tabla de la **sección 5.1** para saber qué puede hacer cada perfil.

### 10.1. Adjuntar documentos durante el caso (entregables)

Dentro de la ficha del caso puede subir archivos relacionados con el trabajo: diagnósticos, matrices, procedimientos, informes u otros entregables generados por el freelancer o por el equipo de la empresa.

#### En qué momento se hace

- Se puede adjuntar mientras el caso esté abierto (**Nuevo**, **En análisis** o **En ejecución**).
- Lo habitual es subir los entregables durante **En ejecución**, antes de mover el caso a **Cerrado**.
- Una vez cerrado el caso, ya no se pueden agregar ni eliminar archivos, para conservar la huella.

#### Paso a paso

1. Abra el caso desde **Casos**.
2. En la sección **Archivos adjuntos**, haga clic en **Elegir archivo** (o arrastre los archivos).
3. Seleccione uno o varios archivos y haga clic en **Adjuntar archivos**.
4. Verifique que aparezcan en la lista con su nombre, tamaño, quién los subió y la fecha.

#### Reglas

- Hasta 5 archivos por carga; 10 MB por archivo.
- Formatos permitidos: PDF, Word, Excel, imágenes (JPG, PNG, WEBP) o ZIP.
- Cada archivo se puede descargar haciendo clic en su nombre.
- Quien subió el archivo (o un administrador) puede eliminarlo mientras el caso siga abierto.
- Cada subida o eliminación queda registrada en el **Historial** del caso con el nombre del usuario y la fecha.

## 11. Administración (solo administradores)

### 11.1. Empresas

Desde **Empresas** el administrador puede:

- Crear empresas.
- Editar empresas.
- Buscar por código, nombre, razón social o identificación fiscal.
- Ver estado, ubicación, cantidad de usuarios y cantidad de casos.

Campos de empresa:

- Código (opcional)
- Nombre comercial
- Razón social (opcional)
- Identificación fiscal (RIF / EIN)
- Dirección, ciudad, estado, país (opcionales)
- Estatus: Activa / Inactiva / Suspendida

### 11.2. Usuarios

Desde **Administración** (usuarios) el administrador puede:

- Crear usuarios (empresa, freelancer o administrador).
- Editar usuarios.
- Asignar roles por empresa.
- Quitar acceso de un usuario a una empresa.

Tipos de usuario:

- **Empresa** (`company_user`)
- **Freelancer** (`specialist`)
- **Administrador** (`ecosystem_admin`)

Roles disponibles al asignar acceso por empresa: `empresa`, `freelancer` y `freelancer-senior`. Un usuario puede tener acceso a varias empresas con un rol distinto en cada una; para retirar el acceso a una empresa, use la **X** junto a la etiqueta de esa empresa.

Para conocer la diferencia exacta entre tipos y roles, y la tabla de permisos, vea la **sección 5.1**.

### 11.3. Catálogo administrativo

Desde **Catálogo** (admin) se puede administrar la configuración del catálogo (según permisos), incluyendo:

- Servicios (offerings)
- Normas y ediciones/cláusulas
- Opciones de catálogo

> Esta sección es técnica/administrativa. Los cambios aquí afectan cómo se muestran y clasifican las solicitudes.

## 12. Perfil de usuario

En **Profile** puede revisar o actualizar datos de su cuenta, según las opciones disponibles.

Use esta sección para mantener su información correcta y cambiar su contraseña cuando sea necesario.

### Curriculum vitae (CV) para freelancers

Si su usuario es **Freelancer**, en el perfil encontrará la sección **Curriculum vitae (CV)**:

- Puede subir un **archivo PDF de hasta 10 MB** con **Subir CV (PDF)** o reemplazarlo con **Reemplazar CV (PDF)**.
- El enlace **Ver CV actual** permite abrir el archivo subido; también se muestra la fecha de carga.
- El CV se guarda de forma privada: solo usted y el administrador pueden consultarlo (el administrador ve el enlace **Ver CV** al editar el usuario).

Tener el CV actualizado ayuda a NEP a verificar la capacidad del especialista al preparar cotizaciones OP03.

## 13. Buenas prácticas para dejar una buena huella

- Escriba solicitudes claras y concretas.
- Indique si la necesidad es urgente o tiene una fecha importante.
- Adjunte documentos útiles, pero no archivos innecesarios.
- Suba los entregables al caso antes de cerrarlo, para dejar evidencia dentro del sistema.
- Revise que la **empresa activa** sea la correcta antes de enviar.
- No comparta su contraseña.
- Cierre sesión si usa un computador compartido.
- Cuando reciba apoyo, revise el estado de la solicitud o caso para saber cómo va.

## 14. Problemas comunes

### No veo el catálogo o no puedo enviar solicitudes

- Su usuario puede no tener permiso.
- Puede faltar la empresa activa.
- Consulte al administrador.

### No veo mi empresa

- El administrador debe vincular su usuario a la empresa.

### No puedo adjuntar un archivo

- Revise que pese 10 MB o menos.
- Revise que el formato sea permitido.
- Revise que no esté subiendo más de 5 archivos.

### No puedo subir archivos a un caso

- Revise que el caso no esté **Cerrado** (ya cerrado no admite cambios).
- Revise que su usuario tenga permiso para gestionar casos.
- Revise el tamaño, la cantidad y el formato de los archivos.

### No sé qué servicio elegir

- Describa su necesidad en el texto.
- Seleccione la opción **Otro / No estoy seguro** si aparece.
- NEP puede clasificar la solicitud después de recibirla.

### El sistema no guarda mi borrador al cancelar

- Esto es normal. El botón **Cancelar** limpia el formulario a propósito para no dejar registros incompletos.

### No recibí el correo de verificación al registrarme

- Revise la carpeta de correo no deseado (spam).
- Si superó 3 intentos de registro en menos de una hora desde la misma conexión, espere antes de volver a intentar.
- Si el correo sigue sin llegar, pida al administrador que revise la configuración de correo.

### No veo ofertas en Cotizaciones

- Solo se muestran ofertas **emitidas** (o ya decididas) de la **empresa activa**. Los borradores y las cotizaciones en aprobación interna no son visibles para la empresa.
- Confirme que seleccionó la empresa correcta en el selector superior.
- Si la oferta está **vencida**, pida a OP03 una nueva versión.

### No puedo aceptar una oferta

- Debe indicar **Nombre del representante**, **Cargo** y confirmar que tiene facultades para aceptar en nombre de la empresa.
- La oferta debe estar vigente y en estado **Emitida al cliente**.
- La aceptación se registra sobre una versión específica; si hubo cambios, debe aceptar la versión nueva.

### No puedo convertir una solicitud en caso

- Si la solicitud está **En cotización OP03** o **Cotización rechazada**, primero debe existir una oferta **aceptada por el cliente** y un contrato formalizado.
- Si la empresa pidió cambios o rechazó la oferta, OP03 debe crear una **nueva versión** y obtener una nueva aceptación.

### Mi cuenta fue deshabilitada

- Contacte al administrador para revisar su acceso.

## 15. Resumen rápido

1. Entrar al sistema.
2. Confirmar la empresa activa.
3. Ir a **Catálogo**.
4. Abrir el módulo 01-01, 01-02, 01-03 o 01-04.
5. Describir la necesidad y seleccionar servicios.
6. Revisar y enviar el requerimiento.
7. Hacer seguimiento en **Solicitudes** y **Casos**.
8. Si NEP emite una oferta, revisarla y aceptarla, rechazarla o solicitar cambios en **Cotizaciones**.

## 16. Cotizaciones y ofertas (OP03)

La plataforma permite gestionar la etapa comercial OP03 entre la revisión de una solicitud y la creación de un caso operativo:
aclaración comercial, costeo, aprobación interna, emisión de la oferta y aceptación expresa del cliente.

Cada cotización tiene una referencia (por ejemplo `COT-20261230-XXXXXX`) y un número de versión (`v1`, `v2`, …). Si la oferta
cambia, se crea una **nueva versión** conservando la misma referencia; la aceptación del cliente siempre se registra sobre
una versión concreta.

### 16.1. Para empresas (clientes)

1. En el menú **Cotizaciones** verá **Cotizaciones y ofertas recibidas**: el listado de ofertas de la **empresa activa**
   (columnas **Oferta**, **Servicio**, **Estado**, **Total** y **Vigencia**). También puede volver a sus solicitudes con
   **Mis solicitudes**.
2. Haga clic en la referencia de la oferta (`REF · vN`) para abrir **Propuesta técnica y económica**. Allí puede revisar
   **Datos de la oferta**, **Alcance y resultados**, **Entregables y aceptación**, **Cronograma** y **Precio y condiciones
   comerciales**.
3. Pulse **Ver / imprimir oferta** para abrir la vista de impresión y usar **Imprimir / Guardar PDF**.
4. Si la oferta está **Emitida al cliente** y dentro de su vigencia, encontrará **Decisión de la empresa sobre la oferta**:
   - **Aceptar oferta**: indique **Nombre del representante** y **Cargo**, marque la casilla *«Confirmo que tengo facultades
     para aceptar esta oferta en nombre de la empresa»* y, si lo desea, adjunte **Evidencia firmada** (PDF, Word o imagen,
     hasta 10 MB) y una **Fecha estimada de inicio**. Al confirmar, se registra la aceptación y NEP formaliza el contrato
     (`CTR-…`).
   - **Solicitar cambios**: escriba el detalle en **Comentarios / cambios solicitados**. La oferta queda en
     **Cambios solicitados** y OP03 preparará una nueva versión.
   - **Rechazar oferta**: indique el motivo en **Comentarios / cambios solicitados**. La oferta queda en
     **Rechazada por el cliente** y la solicitud pasa a **Cotización rechazada**.

La empresa no ve costos internos, honorarios de especialistas ni márgenes de NEP. En la ficha queda un **Historial de
decisiones del cliente** con la versión, la persona que decidió, la fecha y los comentarios.

La **aprobación interna** de NEP y la **aceptación del cliente** son dos eventos distintos: aceptar la oferta no inicia los
trabajos por sí solo; NEP formaliza el contrato y habilita la conversión de la solicitud en caso. Una oferta **vencida** no
puede aceptarse: solicite a NEP una nueva versión.

### 16.2. Para el equipo interno de NEP (Admin / OP03 / Dirección)

**Dónde se gestiona**

- **Solicitudes OP04**: en el detalle de una solicitud aparece la tarjeta **Cotización OP03**, con el botón
  **Iniciar cotización OP03** (si aún no tiene cotización, no está convertida ni descartada) o con el enlace
  **Abrir cotización** y el contrato asociado (si ya existe).
- **Cotizaciones OP03**: listado interno con filtros por **Estado**, **Empresa** y **Buscar**, y el bloque
  **Iniciar expediente de cotización** para elegir una solicitud recibida, en revisión o clasificada.
- **Tarifas y parámetros**: acceso desde el listado de **Cotizaciones OP03** (vea más abajo).

> El enlace **Cotizaciones OP03** del menú aparece para administradores; el personal con roles `op03` o `dirección`
> accede a las pantallas internas según sus permisos y además ve **Cotizaciones** en el menú general.

**Paso 1: Abrir el expediente**

Al pulsar **Iniciar cotización OP03**, el sistema crea la versión 1 en **Borrador** y precarga cliente, contacto, título,
necesidad, alcance preliminar y servicios seleccionados. La solicitud pasa al estado **En cotización OP03**. En
**Ruta comercial** puede elegir: **Oferta directa**, **Diagnóstico inicial contratado**, **Continuidad** o
**Cambio de alcance**.

**Paso 2: Completar el expediente y recalcular**

El expediente reúne siete secciones:

1. **Cliente, origen y ruta comercial**: título del servicio, ruta comercial e interlocutor (nombre, cargo, correo, teléfono).
2. **Alcance y entregables**: necesidad y objetivo, alcance, exclusiones, resultados esperados, aportes del cliente,
   dependencias y supuestos, controles y equipo. Permite hasta **4 entregables** con su **Criterio de aceptación**.
3. **Recursos profesionales y HH**: hasta **20 líneas** con especialidad, categoría (**Junior**, **Intermedio**,
   **Senior**, **Crítico**), horas, honorario y tarifa por HH, y evidencia de disponibilidad. Al elegir categoría, los
   valores de referencia se completan automáticamente.
4. **Costos directos e indirectos / contingencias**: hasta **30 líneas** con concepto, justificación y valor; evite duplicar
   la coordinación (5 %) y otras cargas (2 %).
5. **Costeo y precio · USO INTERNO**: cálculo de honorarios, precio base, precio neto, cargas, costo total, resultado,
   margen sobre venta, mark-up, impuesto, total cliente, anticipo y saldo. El **Control aritmético** indica **OK** o
   **REVISAR**; si hay observaciones (por ejemplo, falta de líneas HH o falta de justificación al cambiar el precio), no
   se puede enviar a aprobación.
6. **Cronograma y condiciones comerciales**: condición de inicio, duración, **Vigencia de la oferta**, modalidad
   (*Precio fijo* o *Por HH con límite y excedentes*), moneda, plazo de cobro (1 a 60 días), anticipo, impuesto,
   condiciones de pago, fiscalidad, confidencialidad y hasta **6 hitos**.
7. **Aprobación interna · OPS-0019**: cinco controles y **Autoridad / delegación**; más abajo se muestra la
   **Aceptación del cliente · OPS-0020** y el contrato cuando existan.

Pulse **Guardar borrador y recalcular** para guardar y validar los cálculos.

**Paso 3: Enviar, aprobar y emitir**

- **Enviar a revisión** (desde **Borrador**) y **Enviar a aprobación** (desde **Borrador** o **En revisión**): requieren
  que el control aritmético esté **OK** y que el alcance esté definido. La cotización pasa a **Pendiente de aprobación**.
- **Aprobación interna** (Dirección / Admin): en la sección **Aprobación interna · OPS-0019** marque los cinco controles
  (base técnica y alcance; capacidad; parámetros, costos y no duplicidad; fiscalidad, liquidez y margen; condiciones
  contractuales), indique la **Autoridad / delegación** y pulse **Aprobar internamente**. Si falta información, use
  **Devolver a borrador** indicando el motivo.
- **Emisión** (Dirección / OP03 / Admin): una vez **Aprobada internamente**, defina la **Vigencia de la oferta** (no puede
  ser anterior a hoy) y pulse **Emitir oferta al cliente**. La versión queda congelada y aparece para la empresa en
  **Cotizaciones**. El botón **Imprimir oferta** genera la propuesta para el cliente sin costos internos, honorarios ni
  márgenes.

**Paso 4: Atender cambios, rechazos o vencimiento**

Desde una cotización **Aprobada**, **Emitida**, **Rechazada**, con **Cambios solicitados**, **Vencida** o **Cancelada**, el
personal con permiso puede pulsar **Crear nueva versión**: se copian líneas, costos, entregables e hitos en un nuevo
**Borrador** (`v2`, `v3`, …), la versión anterior pasa a **Reemplazada por nueva versión** y se requiere nueva aprobación
interna, nueva emisión y nueva aceptación del cliente. También existe **Cancelar cotización**; si la solicitud estaba
**En cotización OP03**, vuelve a **Clasificado**.

**Tarifas y parámetros**

En **Tarifas y parámetros** se consultan y administran los valores de referencia F4 Control 045: honorario y tarifa por
categoría (Junior, Intermedio, Senior, Crítico), **Coordinación OP04/OP05 (5 %)**, **Otras cargas (2 %)** y
**Anticipo de referencia (50 %)**. Cada valor tiene un estado: **Referencia (no autorizada)**, **Vigente** o
**No autorizado**:

- Mientras estén en **Referencia** o **No autorizado**, la pantalla muestra una advertencia: Administración/Dirección
  deben validarlos y pasarlos a **Vigente** antes de emitir ofertas vinculantes (el sistema no bloquea técnicamente la
  emisión).
- Solo **Administración** y **Dirección** pueden editar valores y estados (**Guardar parámetros**); OP03 solo los consulta.
- Los cambios no alteran cotizaciones ya creadas: cada cotización conserva los valores copiados en sus líneas y un
  registro congelado al aprobar o emitir.

**Estados de una cotización**

**Borrador**, **En revisión**, **Pendiente de aprobación**, **Aprobada internamente**, **Emitida al cliente**,
**Aceptada por el cliente**, **Rechazada por el cliente**, **Cambios solicitados**, **Vencida**, **Cancelada** y
**Reemplazada por nueva versión**.

**Relación con el caso operativo**

Mientras exista una cotización OP03 sin aceptación del cliente, **Convertir en caso** está bloqueado en la solicitud. Una
vez aceptada la oferta, NEP crea el contrato (`CTR-…`) y habilita la conversión; el caso y la solicitud conservan la
trazabilidad de la cotización y del contrato. Los requerimientos sin cotización mantienen la ruta directa previa de
conversión manual por OP04.
