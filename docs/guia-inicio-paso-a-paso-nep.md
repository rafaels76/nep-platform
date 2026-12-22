# Guía paso a paso para empezar a usar la plataforma NEP

## 1. Objetivo de esta guía

Esta guía explica, paso a paso, cómo dejar la plataforma lista para empezar a trabajar.

Está pensada para una persona con conocimientos básicos de computador e internet. Aquí aprenderá a:

- Registrar una empresa.
- Registrar un freelancer (especialista).
- Registrar un usuario de empresa (cliente).
- Empezar el seguimiento de una empresa según los módulos del catálogo (01-01 y 01-02).

> **Nota:** La configuración inicial (empresas y usuarios) la realiza un usuario con rol **Administrador**.

## 2. Antes de empezar

Tenga a mano esta información:

- **Datos de la empresa:** nombre comercial, razón social (si aplica) e identificación fiscal (RIF / EIN).
- **Datos del freelancer:** nombre y correo electrónico.
- **Datos del usuario de la empresa (cliente):** nombre y correo electrónico.
- **Una contraseña temporal** para cada usuario nuevo (luego cada persona puede cambiarla desde su perfil).

También confirme que:

- Tiene un usuario administrador activo.
- Ya puede entrar al sistema.

## 3. Paso 1: Entrar como administrador

1. Abra el navegador (Chrome, Edge o similar).
2. Ingrese a la dirección de la plataforma NEP.
3. Haga clic en **Iniciar sesión**.
4. Escriba su correo y contraseña de administrador.
5. Haga clic en el botón para entrar.

Si ingresó correctamente, verá el panel principal (Dashboard).

## 4. Paso 2: Registrar una empresa

Este paso crea la empresa dentro del sistema. Al crearla, la plataforma prepara automáticamente los roles internos de esa empresa: **empresa**, **freelancer** y **freelancer-senior**.

1. En el menú superior, haga clic en **Admin**.
2. Haga clic en **Empresas**.
3. Haga clic en el botón **Nueva empresa**.
4. Complete el formulario:
   - **Nombre comercial**: nombre por el que se conoce la empresa.
   - **Razón social**: nombre legal (opcional).
   - **Identificación fiscal (RIF / EIN)**: dato obligatorio.
   - **Estado**: deje **Activa** para poder trabajar con ella.
5. Haga clic en **Crear empresa**.

### Qué debe ver al finalizar

- Un mensaje indicando que la empresa fue creada.
- La empresa aparecerá en la lista de **Empresas**.

### Recomendaciones

- Use el estado **Activa** cuando la empresa ya va a operar en el sistema.
- Una empresa **Inactiva** o **Suspendida** no puede recibir casos nuevos.
- Si se equivocó en un dato, entre a **Empresas**, busque la empresa y haga clic en **Editar**.

## 5. Paso 3: Registrar un freelancer

Un freelancer es el especialista que atiende o da seguimiento a los casos.

### Opción A: Crear un freelancer nuevo (recomendado)

1. Vaya a **Admin** > **Usuarios**.
2. Haga clic en **Nuevo usuario**.
3. Complete los datos:
   - **Nombre**: nombre del freelancer.
   - **Correo electrónico**: correo que usará para iniciar sesión.
   - **Contraseña** y **Confirmar contraseña**: escriba una contraseña temporal.
4. En **Tipo de usuario**, seleccione **Freelancer**.
5. En **Empresa**, seleccione la empresa a la que quedará vinculado.
6. En **Rol**, seleccione el rol que corresponda:
   - **freelancer**: especialista que trabaja en los casos asignados.
   - **freelancer-senior**: especialista con el mismo acceso operativo base y visibilidad de especialistas.
7. Haga clic en **Crear usuario**.

### Opción B: Vincular un usuario existente como freelancer

Use esta opción si la persona ya tiene usuario en el sistema.

1. Vaya a **Admin** > **Usuarios**.
2. Busque al usuario en la lista.
3. Haga clic en **Asignar rol**.
4. Seleccione la **Empresa**.
5. Seleccione el **Rol** (por ejemplo, **freelancer**).
6. Haga clic en **Guardar**.

### Cómo comprobar que quedó bien

- En la lista de usuarios, la fila del freelancer debe mostrar la empresa y el rol asignado.
- El freelancer podrá iniciar sesión y ver los casos que tenga asignados.

## 6. Paso 4: Registrar un usuario de empresa (cliente)

Este usuario representa a la empresa cliente. Es quien puede entrar al catálogo y enviar solicitudes.

1. Vaya a **Admin** > **Usuarios**.
2. Haga clic en **Nuevo usuario**.
3. Complete nombre, correo y contraseña temporal.
4. En **Tipo de usuario**, seleccione **Empresa**.
5. En **Empresa**, seleccione la empresa correspondiente.
6. En **Rol**, seleccione **empresa**.
7. Haga clic en **Crear usuario**.

### Importante

- Un usuario de empresa debe quedar vinculado a una empresa para poder usar el catálogo y enviar solicitudes.
- Si trabaja con más de una empresa, el administrador puede asignarle otra empresa con el botón **Asignar rol**.

## 7. Paso 5: Revisar accesos y empresa activa

Antes de empezar a cargar solicitudes, revise lo siguiente:

### Como administrador

- La empresa existe y está **Activa**.
- El usuario de la empresa tiene el rol **empresa** en la empresa correcta.
- El freelancer tiene el rol **freelancer** (o **freelancer-senior**) en la empresa correcta.

### Como usuario de empresa (cliente)

1. Pida al usuario cliente que inicie sesión.
2. Verifique que en la parte superior aparezca la **empresa activa** correcta.
3. Si tiene más de una empresa, debe seleccionar la empresa correcta antes de crear una solicitud.

Esto evita registrar solicitudes o casos en la empresa equivocada.

## 8. Paso 6: Empezar a hacer seguimiento de una empresa según los módulos

El seguimiento se inicia desde el **Catálogo**. Actualmente los módulos disponibles son:

- **01-01 Gestión de Calidad** (ISO 9001 / calidad).
- **01-02 Gestión Ambiental** (ISO 14001 / ambiente).

El flujo recomendado es: **solicitud (cliente) → revisión (administración/operación) → caso (seguimiento) → asignación a freelancer → cierre**.

### 8.1. Crear la primera solicitud desde el módulo (usuario de empresa)

1. El usuario de la empresa inicia sesión.
2. Confirma la **empresa activa**.
3. Va a **Catálogo**.
4. Abre el módulo que corresponda:
   - **01-01 Gestión de Calidad**, o
   - **01-02 Gestión Ambiental**.
5. Escribe la necesidad en el campo **Cuéntanos qué necesitas**.
6. Selecciona los servicios que apliquen (opcional, pero recomendado).
7. Completa filtros opcionales si los conoce (norma, edición, alcance, tipo de asistencia, etc.).
8. Adjunta archivos si hacen falta.
9. Hace clic en **Revisar solicitud** y luego en **Enviar requerimiento**.

Resultado: la solicitud queda registrada con estado **Recibido** y referencia propia.

### 8.2. Revisar la solicitud (administrador / equipo NEP)

1. El administrador entra a **Admin** > **Solicitudes**.
2. Abre la solicitud recibida.
3. Revisa el detalle y define la acción:
   - **Poner en revisión**: cuando se empieza a analizar.
   - **Clasificar**: cuando ya se entendió y organizó la necesidad.
   - **Descartar**: cuando no se va a atender (se debe indicar motivo).

Estas acciones dejan huella del estado de la solicitud.

### 8.3. Convertir la solicitud en caso (inicio del seguimiento operativo)

Cuando la solicitud debe atenderse, se convierte en caso:

1. Dentro de la solicitud, en la sección **Convertir en Caso Operacional**.
2. Revise o ajuste el **Título del caso**.
3. Revise o ajuste la **Descripción / alcance para el caso**.
4. Haga clic en **Convertir en caso**.

Resultado: se crea un caso operativo vinculado a la solicitud y la solicitud queda como **Convertido en caso**.

### 8.4. Asignar el caso a un freelancer

1. Vaya a **Casos**.
2. Abra el caso o ubíquelo en la lista.
3. En la columna **Asignado a**, seleccione el freelancer responsable.
4. Confirme que el caso quedó asignado.

El freelancer podrá ver el caso asignado cuando inicie sesión.

### 8.5. Dar seguimiento al caso

Use la pantalla de **Casos** y el **Dashboard** para el seguimiento:

- **Nuevo**: caso recién creado.
- **En análisis**: se está revisando la información.
- **En ejecución**: se está trabajando la solución.
- **Cerrado**: el trabajo terminó.

Acciones recomendadas:

- Actualizar el estado del caso a medida que avanza.
- Revisar casos abiertos y cerrados recientes en el Dashboard.
- Filtrar por estado o por freelancer en la lista de casos.
- Mantener comentarios/acuerdos importantes en los canales definidos por el equipo (y reflejar el avance en el estado del caso).

### 8.6. Seguimiento según el módulo

Para llevar un seguimiento ordenado por tipo de servicio, use el módulo como referencia:

- **Módulo 01-01 (Calidad):** solicitudes y casos relacionados con ISO 9001, diagnóstico de calidad, documentos SGC, auditorías, indicadores, acciones correctivas, etc.
- **Módulo 01-02 (Ambiental):** solicitudes y casos relacionados con ISO 14001, aspectos e impactos, controles ambientales, residuos/emisiones/efluentes, permisos, auditorías ambientales, etc.

Buenas prácticas:

- Cree una solicitud por necesidad principal (por ejemplo, “diagnóstico ISO 14001” o “plan de manejo de residuos”).
- Si una misma necesidad incluye varios servicios del mismo módulo, selecciónelos en la misma solicitud.
- Use el campo de descripción para indicar contexto, sede, fecha objetivo o urgencia.
- Adjunte evidencia útil (documentos actuales, reportes, requisitos del cliente, etc.).

## 9. Resumen rápido (checklist)

- [ ] Entré como administrador.
- [ ] Creé la empresa (estado Activa).
- [ ] Creé el usuario de la empresa (tipo Empresa, rol empresa).
- [ ] Creé el freelancer (tipo Freelancer, rol freelancer/freelancer-senior).
- [ ] Verifiqué que cada usuario está vinculado a la empresa correcta.
- [ ] El usuario de empresa inició sesión y confirmó la empresa activa.
- [ ] Se creó una solicitud desde el módulo 01-01 o 01-02.
- [ ] El administrador revisó la solicitud.
- [ ] La solicitud se convirtió en caso.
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

### El freelancer no ve casos

- Verifique que esté vinculado a la empresa correcta.
- Verifique que el caso le haya sido asignado.
- Verifique que su usuario esté activo.

### No puedo crear un caso o mover su estado

- Su usuario puede no tener permisos para esa acción. Esto es normal según el rol asignado.

### Creé la solicitud en la empresa equivocada

- Revise siempre la **empresa activa** antes de enviar. Si ya se envió, contacte al administrador para revisar la solicitud.
