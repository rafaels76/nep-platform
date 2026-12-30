# Guía paso a paso para empezar a usar la plataforma NEP

## 1. Objetivo de esta guía

Esta guía explica, paso a paso, cómo dejar la plataforma lista para empezar a trabajar.

Está pensada para una persona con conocimientos básicos de computador e internet. Aquí aprenderá a:

- Entrar como administrador.
- Registrar una empresa (desde administración o por registro público).
- Registrar usuarios (empresa, freelancer o administrador).
- Verificar accesos y la empresa activa.
- Empezar el seguimiento de una empresa según los módulos del catálogo (01-01 al 01-04).
- Gestionar la cotización OP03 y la aceptación de la oferta antes de iniciar el caso.

> **Nota:** La configuración inicial (empresas, usuarios y permisos) normalmente la realiza un usuario con rol **Administrador**.

## 2. Antes de empezar

Tenga a mano esta información:

- **Datos de la empresa:** nombre comercial, razón social (si aplica), identificación fiscal (RIF / EIN), código interno (opcional) y ubicación (dirección, ciudad, estado, país) si desea registrarla.
- **Datos del freelancer:** nombre y correo electrónico.
- **Datos del usuario de la empresa (cliente):** nombre y correo electrónico.
- **Una contraseña temporal** para cada usuario nuevo (luego cada persona puede cambiarla desde su perfil).

También confirme que:

- Tiene un usuario administrador activo.
- Ya puede entrar al sistema.

## 3. Paso 1: Entrar al sistema

1. Abra el navegador (Chrome, Edge o similar).
2. Ingrese a la dirección de la plataforma NEP.
3. Haga clic en **Iniciar sesión**.
4. Escriba su correo y contraseña.
5. Haga clic en **Log in**.

Si ingresó correctamente, verá el panel principal (**Dashboard**).

### Opciones de registro desde la pantalla de inicio

En la pantalla de inicio o de inicio de sesión también puede haber enlaces para:

- **Registrarme como freelancer**: crea una cuenta de freelancer. Un administrador deberá asignarle empresa y rol después.
- **Registrar mi empresa**: crea la empresa y su usuario principal (rol de empresa) en un solo paso.

En ambos casos, al registrarse se envía un correo de confirmación: **debe abrir el enlace de verificación antes de poder entrar a la plataforma**. Si el correo no llega, revise la carpeta de correo no deseado o solicite al administrador que revise la configuración de correo del sistema. Por seguridad, los registros públicos tienen un límite de intentos por dirección de internet (máximo 3 por hora) y controles automáticos contra registros falsos.

> Estas opciones son útiles para altas rápidas, pero la guía siguiente se enfoca en el alta controlada por administración.

## 4. Paso 2: Registrar una empresa

Este paso crea la empresa dentro del sistema. Al crearla, la plataforma prepara automáticamente los roles internos de esa empresa: **empresa**, **freelancer** y **freelancer-senior**.

Además, a nivel global de NEP existen roles internos para el equipo comercial: **admin**, **op03** (prepara y emite cotizaciones) y **dirección** (aprueba y administra tarifas). Estos roles no se asignan por empresa: se configuran para el personal interno de NEP.

1. En el menú superior, haga clic en **Empresas** (sección de administración).
2. Haga clic en el botón **Nueva empresa**.
3. Complete el formulario:
   - **ID / Código**: opcional (ejemplo: EMP-0001).
   - **Nombre comercial**: nombre por el que se conoce la empresa.
   - **Razón social**: nombre legal (opcional).
   - **Identificación fiscal (RIF / EIN)**: dato obligatorio.
   - **Dirección / Ciudad / Estado / País**: opcionales (por ahora el catálogo geográfico disponible es Venezuela).
   - **Estatus**: deje **Activa** para poder trabajar con ella.
4. Haga clic en **Crear empresa**.

### Qué debe ver al finalizar

- Un mensaje indicando que la empresa fue creada.
- La empresa aparecerá en la lista de **Empresas**.

### Recomendaciones

- Use el estado **Activa** cuando la empresa ya va a operar en el sistema.
- Una empresa **Inactiva** o **Suspendida** no puede recibir casos nuevos.
- Si se equivocó en un dato, entre a **Empresas**, busque la empresa y haga clic en **Editar**.
- Puede buscar empresas por código, nombre, razón social o identificación fiscal.

## 5. Paso 3: Registrar un freelancer

Un freelancer es el especialista que atiende o da seguimiento a los casos.

### Opción A: Crear un freelancer nuevo desde administración (recomendado)

1. Vaya a **Administración** > (Usuarios) o haga clic en **Administración** en el menú.
2. Haga clic en **Nuevo usuario**.
3. Complete los datos:
   - **Nombre**.
   - **Correo electrónico** (será su usuario de acceso).
   - **Contraseña** y **Confirmar contraseña** (contraseña temporal).
4. En **Tipo de usuario**, seleccione **Freelancer**.
5. En **Empresa**, seleccione la empresa a la que quedará vinculado.
6. En **Rol**, seleccione el rol que corresponda:
   - **freelancer**: especialista que trabaja en los casos asignados.
   - **freelancer-senior**: especialista con acceso operativo y visibilidad según permisos configurados.
7. Haga clic en **Crear usuario**.

### Opción B: Vincular un usuario existente como freelancer

Use esta opción si la persona ya tiene usuario en el sistema (por ejemplo, se registró como freelancer desde la web).

1. Vaya a **Administración** (Usuarios).
2. Busque al usuario en la lista.
3. Haga clic en **Asignar rol**.
4. Seleccione la **Empresa**.
5. Seleccione el **Rol** (por ejemplo, **freelancer**).
6. Haga clic en **Guardar**.

### Cómo comprobar que quedó bien

- En la lista de usuarios, la fila del freelancer debe mostrar la empresa y el rol asignado.
- El freelancer podrá iniciar sesión y ver los casos que tenga asignados (según sus permisos).

## 6. Paso 4: Registrar un usuario de empresa (cliente)

Este usuario representa a la empresa cliente. Es quien puede entrar al catálogo y enviar solicitudes.

1. Vaya a **Administración** > **Nuevo usuario**.
2. Complete nombre, correo y contraseña temporal.
3. En **Tipo de usuario**, seleccione **Empresa**.
4. En **Empresa**, seleccione la empresa correspondiente.
5. En **Rol**, seleccione **empresa**.
6. Haga clic en **Crear usuario**.

### Importante

- Un usuario de empresa debe quedar vinculado a una empresa para poder usar el catálogo y enviar solicitudes.
- Si trabaja con más de una empresa, el administrador puede asignarle otra empresa con el botón **Asignar rol**.
- Un usuario puede tener distintos roles en distintas empresas.

## 7. Paso 5: Revisar accesos y empresa activa

Antes de empezar a cargar solicitudes, revise lo siguiente.

### Como administrador

- La empresa existe y está **Activa**.
- El usuario de la empresa tiene el rol **empresa** en la empresa correcta (ese rol incluye ver y aceptar cotizaciones en el menú **Cotizaciones**).
- El freelancer tiene el rol **freelancer** (o **freelancer-senior**) en la empresa correcta.
- El personal interno que gestiona ofertas cuenta con el rol global **op03**, **dirección** o **admin** según sus funciones.
- Si un usuario no debe acceder temporalmente, se puede deshabilitar (un usuario deshabilitado no podrá mantener la sesión).

### Como usuario de empresa (cliente)

1. Pida al usuario cliente que inicie sesión.
2. Verifique que en la parte superior aparezca la **empresa activa** correcta.
3. Si tiene más de una empresa, debe seleccionar la empresa correcta en el selector superior antes de crear una solicitud.

Esto evita registrar solicitudes o casos en la empresa equivocada.

## 8. Paso 6: Empezar a hacer seguimiento de una empresa según los módulos

El seguimiento normalmente se inicia desde el **Catálogo**. Actualmente los módulos disponibles son:

- **01-01 Gestión de Calidad** (ISO 9001 / calidad).
- **01-02 Gestión Ambiental** (ISO 14001 / ambiente).
- **01-03 Seguridad y Salud en el Trabajo** (ISO 45001 / SST).
- **01-04 Sistemas Integrados de Gestión** (SIG).

El flujo recomendado es: **solicitud (cliente) -> revisión (administración/operación) -> cotización OP03 y aceptación de la oferta (cuando corresponda) -> caso (seguimiento) -> asignación a freelancer -> cierre**.

> Algunos requerimientos se atienden sin cotización y siguen la ruta directa de conversión en caso. Cuando NEP prepara una oferta OP03, la solicitud pasa por **En cotización OP03** y la conversión en caso queda bloqueada hasta que el cliente acepte la oferta y NEP formalice el contrato.

### 8.1. Crear la primera solicitud desde el módulo (usuario de empresa)

1. El usuario de la empresa inicia sesión.
2. Confirma la **empresa activa**.
3. Va a **Catálogo**.
4. Abre el módulo que corresponda (01-01, 01-02, 01-03 o 01-04).
5. Escribe la necesidad en el campo **Cuéntanos qué necesitas**.
6. Selecciona los servicios que apliquen (opcional, pero recomendado).
7. Completa filtros opcionales si los conoce (alcance, norma, edición, cláusula, tipo de asistencia, clase de documento).
8. Adjunta archivos si hacen falta (máximo 5 archivos, hasta 10 MB cada uno; formatos permitidos: PDF, Word, Excel, imágenes o ZIP).
9. Hace clic en **Revisar solicitud**.
10. Verifica el resumen y hace clic en **Enviar requerimiento**.

> **Nota:** Al hacer clic en **Cancelar** se limpia el borrador y no se guarda ningún registro.

Resultado: la solicitud queda registrada con estado **Recibido** y una referencia propia.

### 8.2. Revisar la solicitud (administrador / equipo NEP)

1. El administrador entra a **Solicitudes OP04** (menú de administración) o al listado administrativo de solicitudes.
2. Abre la solicitud recibida.
3. Revisa el detalle y define la acción según corresponda:
   - **Poner en revisión**: cuando se empieza a analizar.
   - **Clasificar**: cuando ya se entendió y organizó la necesidad.
   - **Iniciar cotización OP03**: cuando hay que aclarar el alcance comercial, costear y emitir una oferta para que la empresa la acepte.
   - **Convertir en caso**: cuando la solicitud pasa a ejecución/seguimiento operativo (solo disponible si no hay una cotización OP03 pendiente de aceptación).
   - **Descartar**: cuando no se va a atender (se debe indicar motivo).

Estas acciones dejan registro en el historial de la solicitud. Los estados de la solicitud incluyen **Recibido**, **En revisión**, **Clasificado**, **En cotización OP03**, **Cotización aceptada**, **Cotización rechazada**, **Convertido en caso** y **Descartado**.

### 8.3. Gestionar la cotización OP03 (de la oferta al contrato)

Cuando la solicitud requiere oferta comercial, el equipo NEP y la empresa siguen estos pasos:

**1. Preparar la cotización (personal OP03 / administración)**

1. Desde el detalle de la solicitud, haga clic en **Iniciar cotización OP03** (también puede entrar a **Cotizaciones OP03** y usar **Iniciar expediente de cotización**).
2. El sistema precarga la empresa, el título, el alcance preliminar y los servicios seleccionados; la solicitud pasa a **En cotización OP03**.
3. Complete el expediente: **ruta comercial** (Oferta directa, Diagnóstico inicial contratado, Continuidad o Cambio de alcance), alcance y entregables, líneas de recursos y HH, costos directos e indirectos, cronograma y condiciones comerciales.
4. Haga clic en **Guardar borrador y recalcular**. Si el control aritmético indica **REVISAR**, corrija las observaciones antes de continuar.
5. Pulse **Enviar a revisión** (si aplica) y luego **Enviar a aprobación**.

**2. Aprobar y emitir la oferta (Dirección / administración)**

1. En la sección **Aprobación interna · OPS-0019**, marque los cinco controles requeridos e indique la **Autoridad / delegación**.
2. Haga clic en **Aprobar internamente** (o **Devolver a borrador** si falta información).
3. Defina la **Vigencia de la oferta** y haga clic en **Emitir oferta al cliente**. La versión queda congelada y la empresa ya puede verla en **Cotizaciones**.

**3. Revisar y decidir (empresa cliente)**

1. Entre a **Cotizaciones**, abra la oferta y, si lo desea, pulse **Ver / imprimir oferta** para revisar o guardar la propuesta en PDF.
2. En **Decisión de la empresa sobre la oferta** elija una opción:
   - **Aceptar oferta**: indique nombre y cargo del representante, marque la confirmación de facultades y, si quiere, adjunte la oferta firmada y la fecha estimada de inicio.
   - **Solicitar cambios**: escriba los cambios requeridos; OP03 preparará una nueva versión (**Crear nueva versión**).
   - **Rechazar oferta**: indique el motivo.
3. Si la oferta está vencida, no puede aceptarse: pida a NEP una nueva versión.

La aceptación del cliente queda registrada sobre una versión específica y NEP formaliza el **contrato** (`CTR-…`). Solo con esa aceptación y contrato se habilita la conversión en caso. La oferta que recibe el cliente no incluye costos internos, honorarios de especialistas ni márgenes de NEP.

### 8.4. Convertir la solicitud en caso (inicio del seguimiento operativo)

Cuando la solicitud debe atenderse y no tiene una cotización OP03 pendiente de aceptación, se convierte en caso:

1. Dentro de la solicitud (vista administrativa), ubique la sección **Convertir en Caso Operacional**.
2. Revise o ajuste el **Título del caso**.
3. Revise o ajuste la **Descripción / alcance para el caso**.
4. Haga clic en **Convertir en caso**.

Resultado: se crea un caso operativo vinculado a la solicitud y la solicitud queda como **Convertido en caso**. Si existe una cotización OP03 sin aceptación del cliente, el sistema muestra un aviso y bloquea este botón.

### 8.5. Asignar el caso a un freelancer

1. Vaya a **Casos**.
2. Abra el caso o ubíquelo en la lista.
3. En la columna **Asignado a**, seleccione el freelancer responsable.
4. Confirme que el caso quedó asignado.

El freelancer podrá ver el caso asignado cuando inicie sesión.

### 8.6. Dar seguimiento al caso

Use la pantalla de **Casos** y el **Dashboard** para el seguimiento.

Estados del caso:

- **Nuevo**: caso recién creado.
- **En análisis**: se está revisando la información.
- **En ejecución**: se está trabajando la solución.
- **Cerrado**: el trabajo terminó.

Acciones recomendadas:

- Actualizar el estado del caso a medida que avanza.
- Revisar casos abiertos y cerrados recientes en el Dashboard.
- Filtrar por estado, por asignado o por casos cerrados recientes.
- Abrir el detalle del caso para ver su historial/timeline.

> También es posible crear un caso manualmente desde **Casos** (si el usuario tiene permiso), pero para solicitudes del catálogo se recomienda el flujo solicitud -> caso.

### 8.7. Seguimiento según el módulo

Para llevar un seguimiento ordenado por tipo de servicio, use el módulo como referencia:

- **01-01 (Calidad):** ISO 9001, diagnóstico de calidad, documentos SGC, auditorías, indicadores, acciones correctivas, etc.
- **01-02 (Ambiental):** ISO 14001, aspectos e impactos, controles ambientales, residuos/emisiones/efluentes, permisos, auditorías ambientales, etc.
- **01-03 (SST):** ISO 45001, peligros y riesgos, controles operacionales, higiene industrial, incidentes, auditorías SST, etc.
- **01-04 (SIG):** integración de sistemas (calidad, ambiente, SST), documentos/controles integrados, auditorías integradas, etc.

Buenas prácticas:

- Cree una solicitud por necesidad principal.
- Si una misma necesidad incluye varios servicios del mismo módulo, selecciónelos en la misma solicitud.
- Use el campo de descripción para indicar contexto, sede, fecha objetivo o urgencia.
- Adjunte evidencia útil (documentos actuales, reportes, requisitos del cliente, etc.).

## 9. Resumen rápido (checklist)

- [ ] Entré como administrador.
- [ ] Creé la empresa (estado Activa).
- [ ] Creé el usuario de la empresa (tipo Empresa, rol empresa).
- [ ] Creé o vinculé el freelancer (tipo Freelancer, rol freelancer/freelancer-senior).
- [ ] Verifiqué que cada usuario está vinculado a la empresa correcta.
- [ ] El usuario de empresa inició sesión y confirmó la empresa activa.
- [ ] Se creó una solicitud desde el módulo 01-01, 01-02, 01-03 o 01-04.
- [ ] El administrador revisó la solicitud.
- [ ] Si corresponde, se inició la cotización OP03, se aprobó y se emitió la oferta.
- [ ] La empresa revisó la oferta en **Cotizaciones** y registró su aceptación (o solicitud de cambios / rechazo).
- [ ] La solicitud se convirtió en caso (con oferta aceptada y contrato formalizado si hubo cotización OP03).
- [ ] El caso se asignó a un freelancer.
- [ ] El equipo da seguimiento en Casos y Dashboard.

## 10. Problemas comunes

### No puedo crear empresas o usuarios

- Debe ingresar con un usuario **Administrador**.

### No aparece el rol al crear un usuario

- Primero verifique que la empresa fue creada correctamente.
- Al crear la empresa, el sistema genera los roles automáticamente. Si la empresa es antigua, pida soporte técnico para revisar la configuración.

### El usuario de empresa no puede enviar solicitudes

- Verifique que tenga una empresa asignada.
- Verifique que tenga el rol correcto en esa empresa.
- Verifique que esté seleccionada la empresa activa.
- Verifique que su usuario tenga permiso para ver catálogo y crear solicitudes.

### El freelancer no ve casos

- Verifique que esté vinculado a la empresa correcta.
- Verifique que el caso le haya sido asignado.
- Verifique que su usuario esté activo.

### No puedo crear un caso o mover su estado

- Su usuario puede no tener permisos para esa acción. Esto es normal según el rol asignado.

### Creé la solicitud en la empresa equivocada

- Revise siempre la **empresa activa** antes de enviar. Si ya se envió, contacte al administrador para revisar la solicitud.

### No recibí el correo para verificar mi cuenta

- Revise la carpeta de correo no deseado (spam) y que el correo esté bien escrito.
- Si sigue sin llegar, pida al administrador que revise la configuración de correo del sistema.
- Si superó 3 intentos de registro desde la misma conexión, espere aproximadamente una hora antes de intentar de nuevo.

### No puedo convertir una solicitud en caso

- Si la solicitud tiene una cotización OP03, primero la empresa debe **aceptar la oferta** en **Cotizaciones** y NEP debe formalizar el contrato.
- Si la oferta fue rechazada o requiere cambios, OP03 debe crear una **nueva versión** y obtener una nueva aceptación.

### La oferta aparece como vencida

- Una oferta vencida no puede aceptarse. Solicite a OP03 que cree una **nueva versión** con una vigencia actualizada.

### No veo el menú Cotizaciones o Cotizaciones OP03

- El menú **Cotizaciones** aparece para usuarios con permiso (rol **empresa** y personal interno NEP).
- **Cotizaciones OP03** y **Tarifas y parámetros** son opciones internas de NEP; consulte al administrador si no las ve.

### Mi cuenta fue deshabilitada

- Si el sistema indica que la cuenta fue deshabilitada, contacte al administrador para revisar su acceso.
