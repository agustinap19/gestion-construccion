# Plan de trabajo: del sistema actual al sistema de `FUNCIONAMIENTO_SISTEMA.md`

Fecha del diagnóstico: 2 de diciembre de 2026
Especificación de referencia: `FUNCIONAMIENTO_SISTEMA.md` (en adelante, "el documento").

**Regla general:** ninguna pantalla muestra datos inventados. Si un dato todavía no existe, la pantalla dice "sin datos" o no se muestra. Cada etapa termina con pruebas automáticas y con un recorrido de punta a punta usando datos semilla realistas.

---

## 1. Diagnóstico

### 1.1 Qué hay hoy

| Pieza | Tamaño | Estado |
|---|---|---|
| Backend Laravel 12 | 49 controladores, 75 modelos, 52 servicios, 366 rutas | Funciona. El frontend no llama a ninguna ruta que no exista |
| Frontend React 19 | ~45.000 líneas, 70 pantallas | Funciona, con partes simuladas (ver 1.3) |
| Base de datos MySQL 8 | 119 tablas, 146 migraciones aplicadas, 260 FKs | Tiene mucho arrastre y duplicados (ver 1.2) |
| Optimizador Python | 2 endpoints VRP (rutas de flota) | Aislado: ninguna pantalla genera planes |
| Pruebas | 47 de backend, 1 de Python, 0 de frontend | `phpunit.xml` apunta a `127.0.0.1:3306` root sin contraseña: no corre con Docker |
| Datos semilla | Catálogos, 3 proyectos, 8 viviendas, 1 almacén | No hay fases, presupuesto por ítem, stock, movimientos, proveedores ni avances: el flujo completo no se puede probar |
| App móvil | No existe | Hay una API `movil/v1` (login y sync) sin cliente que la use |

### 1.2 Problemas de la base de datos

1. **Unas 40 tablas sin modelo y sin uso** en el código. Vienen de un diseño anterior:
   `actividades, actividad_recurso, avances_actividad, tipos_actividad, adendas_contrato, garantias_contrato, contrato_entidad, contrato_personal, partidas, unidades_funcionales, problemas_obra, imagenes_avance, movimientos_inventario, transferencias_inventario, solicitudes_material, detalles_solicitud, ordenes_compra, detalles_orden_compra, recepciones_material, detalles_recepcion, facturas_proveedor, pagos_proveedor, cotizaciones, registros_asistencia, transacciones_financieras, documentos_publicos, solicitudes_informacion, sesiones_usuario, alertas_cerebro_economico, configuracion_alertas_cerebro, configuracion_sistema (sin modelo), notifications`.
2. **Dos formas distintas de medir el avance:**
   - Social: `presupuesto_items_proyecto` (ítem × vivienda) + `reportes_avance`.
   - Privado: `items_checklist` (por fase) + `avances_checklist_reporte`.

   El documento pide **un solo motor** para la "unidad de obra" (vivienda o fase).
3. **Hay tres servicios que recalculan el avance** con reglas distintas: `CalculoAvanceService`, `AvanceService` (móvil) y `CalculadoraAvanceService`. El avance del proyecto se calcula como **promedio simple** de unidades o fases, cuando debería ponderarse por costo.
4. **El contrato está partido en dos.** Los datos del contrato viven como columnas sueltas en `proyectos`, y además `monto_contrato` y `monto_contractual` están duplicados. Mientras tanto, la tabla `contratos` existe pero está vacía y no se usa. Faltan: % de anticipo, amortización, % de retención (hoy es un booleano fijo de 7%), tope de multa y fecha de orden de proceder.
5. **Hay tres conceptos de "hito":** `hitos`, `hitos_cobro_proyecto` y `productos_contractuales`. Para colmo, `presupuesto_items_proyecto` apunta a dos de ellos a la vez (`hito_cobro_id` y `producto_contractual_id`).
6. **El kárdex está duplicado.** El saldo y el PMP se guardan tanto en `detalle_movimientos_almacen` (`pmp_*`, `saldo_*`) como en `movimientos_material` (`saldo_*`, `costo_promedio_resultante`). Así pueden desincronizarse.
7. **Las viviendas no tienen cronograma.** Les faltan fechas planificadas, presupuesto propio, frente o cuadrilla y radio GPS. **Sin esto no se puede calcular el Valor Planificado** (sección 8.2).
8. **No existen** tablas para: línea base versionada, cronograma por ítem, cuadrillas, asistencia, parte diario de maquinaria, compras (en el diseño actual), planillas de cobro social, órdenes de cambio, alertas con ciclo de vida, conteos cíclicos, snapshots de Valor Ganado ni predicciones.
9. **Los roles no coinciden con el documento.** Hay `obrero` y `super_admin`, pero no existe un rol de **fiscal o supervisor externo**, ni de cliente para el portal de solo lectura.
10. **La auditoría está apagada.** `Cliente`, `EntidadEstatal` y `Personal` tienen el `TODO` de reactivar `OwenIt\Auditing`, pero la tabla `audits` no existe.

### 1.3 Partes simuladas o a medio conectar

| Dónde | Qué pasa |
|---|---|
| `Sistema-backend/app/Http/Controllers/Api/DashboardController.php:103` | La "tendencia financiera" (planificado vs. ejecutado) sale de `rand()` |
| `Sistema-frontend/src/components/dashboard/EventosTimeline.jsx:5` | "Próximos eventos" es un arreglo fijo (`MOCK_EVENTS`) |
| `Sistema-frontend/src/components/ui/KpiCard.jsx:28` | Las mini-gráficas usan `Math.random()` |
| `Sistema-backend/app/Services/Proyectos/ReporteAvanceService.php:234` y `:362` | **El avance se guarda como `aprobado` automáticamente.** Viola la regla central del documento (8.1): solo el avance aprobado por el residente cuenta |
| `fases_proyecto.fase_prerrequisito_id` | Se guarda, pero nunca se valida. Se puede avanzar una fase sin haber hecho la anterior |
| Optimizador VRP | La pantalla puede aprobar planes, pero ninguna los genera (`POST optimizacion/proyectos` y `optimizacion/viviendas` no se llaman) |
| `PATCH almacenes/{id}/cerrar`, `POST plantillas-checklist/{id}/aplicar-a-proyecto`, `POST proyectos/{id}/recalcular-ponderaciones` | El backend los tiene, pero ninguna pantalla los usa |
| `app/Services/RolService.php` | Duplicado de `Services/Roles/RolService.php` y sin uso |

### 1.4 Cobertura del documento

✅ existe y funciona · 🟡 existe a medias o con errores · ❌ no existe

| Sección del documento | Estado | Comentario |
|---|---|---|
| 5. Biblioteca constructiva y recetas | ✅ | Ítems, recetas, plantillas, overrides por proyecto y vivienda |
| 5. Presupuesto automático | 🟡 | Funciona para social; en privado convive con `items_checklist` |
| 5. Checklist con peso por costo | 🟡 | Solo para viviendas (`recalcularPonderacionesPorCosto`), no para fases |
| 5. Línea base congelada y versionada | ❌ | |
| 6. Social: proyecto, viviendas, beneficiarios, GPS | ✅ | |
| 6. Social: cronograma por frentes | ❌ | |
| 6. Social: planilla de avance para cobrar | ❌ | |
| 6/13. Modificatorios | 🟡 | Hay que verificar la regla de suma cero y que generen una nueva versión de la línea base |
| 7. Privado: fases con dependencias | 🟡 | La dependencia no se valida |
| 7. Privado: hitos de cobro | 🟡 | Hay tres tablas distintas; el cobro no se dispara por avance aprobado |
| 7. Privado: órdenes de cambio | ❌ | |
| 7. Portal del cliente / fiscal | ❌ | |
| 8.1 Avance verificado (foto, GPS, aprobación) | 🟡 | Hay foto y GPS (`fuera_de_rango`), pero se autoaprueba |
| 8.2 Valor Ganado y curva S | ❌ | Hoy la "salud" se calcula como avance vs. % de tiempo transcurrido |
| 8.3 Reglas de cruce (6) | 🟡 | Solo existe "material sin avance" a medias (`items:alertar-sin-reporte`) |
| 8.4 Semáforo por unidad | 🟡 | Existe un indicador de "salud", sin umbrales SPI/CPI |
| 9.2 Kárdex con PMP | ✅ | Hay que unificar el registro duplicado |
| 9.3 Identidad de material | ✅ | `TrazabilidadMaterialesService` |
| 9.4 Clasificación ABC | ❌ | |
| 9.5 Necesidades por cronograma y punto de reorden | ❌ | Solo hay un `stock_minimo_alerta` fijo |
| 9.6 Salida autorizada por receta | 🟡 | Existen `validar-consumo` y `requiere_aprobacion`; falta verificar el tope receta − entregado + merma |
| 9.7 Conteo cíclico, lotes, cierre de almacén | 🟡 | El cierre existe en el backend pero no tiene pantalla |
| 10. Maquinaria: inventario, asignación, actas | ✅ | Módulo de activos |
| 10. Parte diario, combustible, mantenimiento preventivo | ❌ | |
| 10. Calendario de necesidades y esperar/mover/alquilar | ❌ | |
| 11. Compras y proveedores | 🟡 | Solo el catálogo de proveedores; no hay solicitudes, cotizaciones, órdenes, recepción ni pagos |
| 12. Cuadrillas, asistencia GPS | ❌ | |
| 12. Planilla (jornal, destajo, sueldo) | 🟡 | `planillas_pago` existe, pero no se calcula desde la asistencia ni desde el avance |
| 13. Indicadores de salud financiera | 🟡 | Hay recálculo financiero; faltan liquidez, dinero propio y multa estimada |
| 14. Modelos M1, M2, M3, A1, A2 | ❌ | |
| 15. Tablero gerencial y alertas | 🟡 | El dashboard actual es de conteos con partes simuladas |
| 16. Importación de datos históricos | ❌ | |

---

## 2. Decisiones que hay que tomar antes de empezar

1. **¿Hay datos reales en producción?** El README dice que está desplegado, pero en una sesión anterior se dijo que "aún no está en producción".
   - **Si no hay datos reales:** conviene *rehacer el esquema limpio*, es decir, consolidar las 146 migraciones en un conjunto nuevo y coherente. Es más rápido y deja la base ordenada.
   - **Si hay datos reales:** hay que hacer migraciones aditivas con traspaso de datos, que es más lento.
2. **App de campo:** se recomienda una **PWA** (la misma app React instalable en el celular, con cámara, GPS y modo sin conexión), en lugar de una app nativa aparte. Así se reutiliza todo el frontend y la API `movil/v1`.
3. **Unidad de obra única:** se recomienda que `presupuesto_items_proyecto` sea **el** checklist para ambos tipos (ítem × vivienda en social, ítem × fase en privado) y retirar `items_checklist`.

---

## 3. Plan por etapas

El orden sigue las dependencias. Las etapas 1 a 3 son el corazón: sin ellas nada de lo demás puede ser "real". Las etapas 4 a 7 se pueden trabajar en paralelo cuando la 3 esté lista. Esto coincide con la "Fase 0" del documento (16.1): todo el control funciona sin modelos predictivos.

### Etapa 0. Saneamiento y entorno de trabajo — en curso (iniciada el 2 de diciembre de 2026)
- [x] Base de desarrollo vaciada: solo quedan roles, permisos, configuración, tipos de proyecto, unidades de medida y el usuario real (agustinapaza1817@gmail.com).
- [x] Seeders: `DatabaseSeeder` mínimo + `AdministradorInicialSeeder` (variables `ADMIN_*`) + `UnidadMedidaSeeder`. Los catálogos de demostración pasan a `CatalogosDemoSeeder` (`./sistema.sh sembrar-demo`). Se borraron los seeders de usuarios, personas y proyectos falsos.
- [x] Seguridad en el login: se eliminó `POST /2fa/continuar-sin-codigo` (entregaba sesión sin código). Ahora el usuario sin autenticador lo configura con un QR en el primer ingreso (`/2fa/configurar`, `/2fa/confirmar-configuracion`). La reconfiguración desde el perfil ya no usa `session()`.
- [x] El seeder ya no asigna a tu usuario real el secreto TOTP publicado en el README. Se quitaron del README las credenciales de prueba.
- [x] Modo desarrollo: `./sistema.sh dev` (`docker-compose.dev.yml`, código montado + Vite).
- [x] Pruebas aisladas: `phpunit.xml` con `<env>`/`<server>` force, base `cakanagf_test`, y `tests/TestCase.php` aborta si la base no termina en `_test`. Uso: `./sistema.sh test`.
- [x] Dashboard sin simulaciones: se quitaron `rand()`, `MOCK_EVENTS` y las mini-gráficas aleatorias. "Próximos eventos" sale de la base (fases, fin de obra, cobros, mantenimientos, devoluciones). Se agregó la prueba `DashboardGeneralTest`.
- [x] Se conectaron las pantallas de Clientes, Entidades estatales y Beneficiarios, que existían pero no tenían ruta ni menú.
- [x] Código muerto eliminado: ~20 archivos del frontend sin importar, 6 dependencias npm, 10 clases PHP sin uso (incluido el `RolService` duplicado), 2 vistas de correo huérfanas, el comodín `{any}` (respondía 200 a rutas de API inexistentes), `vrp_solver.py`, `run.py`, el README por defecto de Laravel y `.htaccess`.
- [x] `sistema.sh` ejecuta artisan como `www-data` para evitar archivos de log con dueño root.
- [ ] **Backups rotos en Docker** (pendiente de decisión). `mariadb-dump` falla por (1) falta el plugin `caching_sha2_password` (paquete `mariadb-connector-c`) y (2) exige verificar el certificado TLS autofirmado de MySQL. Opciones: no verificar el certificado dentro de la red interna, o entregar al backend el certificado CA de MySQL para verificar.
- [ ] 37 pruebas fallan (de 393), todas en módulos que se rehacen más adelante: reportes de avance (10, Etapa 2), movimientos de almacén (7, Etapa 4), personal y asignaciones (7, Etapas 1 y 6), proyectos CRUD/cascada/reactividad financiera (9, Etapa 1), backups (4, punto anterior). Se corrigen junto con su módulo.
- [ ] Seeder de escenario completo (social + privado de punta a punta): se hace al final de la Etapa 1, sobre el esquema nuevo.
- [ ] Commit de todo lo anterior.

**Hallazgos de la Etapa 0 que pasan a otras etapas:**
- No hay pantalla para **crear fases** de un proyecto privado (solo se editan) → Etapa 1 o 2.
- No hay pantalla para **generar el presupuesto automático** (`presupuesto-items/generar*` no lo llama nadie) → Etapa 1.
- Al iniciar sesión con contraseña temporal se entrega el token antes del segundo factor (el usuario está limitado a cambiar la contraseña) → revisar en la Etapa 1, junto con los roles.

### Etapa 1. Reestructuración de la base de datos (núcleo)
- [ ] Eliminar las ~40 tablas sin uso (lista en 1.2).
- [ ] **Unidad de obra:** que `presupuesto_items_proyecto` sea el checklist único. En social lleva `vivienda_id` obligatorio; en privado, `fase_id`. Migrar o retirar `items_checklist` y `avances_checklist_reporte`.
- [ ] **Contrato:** pasar a la tabla `contratos` el monto, el plazo, la orden de proceder, el % de anticipo, la amortización, el % de retención, la multa diaria y su tope, y la forma de pago. Quitar de `proyectos` las columnas duplicadas (`monto_contrato`/`monto_contractual`, `aplica_retencion_7_porciento`, `penalidad_diaria`, `contrato_url`).
- [ ] **Cobros:** dejar un único `hitos_cobro` para privado (absorbe `hitos` y `productos_contractuales`) y crear `planillas_cobro` + `detalle_planilla_cobro` para social.
- [ ] **Kárdex:** que `movimientos_material` sea la única fuente de saldo y PMP. Quitar los duplicados de `detalle_movimientos_almacen`.
- [ ] **Cronograma:** agregar fechas planificadas y reales por ítem × unidad y por vivienda. Crear la tabla `frentes` (grupos de viviendas por cuadrilla). Agregar `radio_gps_metros` al proyecto y a la vivienda.
- [ ] **Línea base:** crear `lineas_base` (versión, fecha, aprobado por, motivo, documento origen) y `lineas_base_items` (snapshot de cantidades, costos y fechas).
- [ ] **Alertas:** crear una tabla genérica `alertas` (tipo, severidad, unidad, responsable, estado abierta / en revisión / explicada / cerrada, escalamiento) y `alertas_historial`.
- [ ] **Roles:** agregar `fiscal_externo` y `cliente_portal`, ambos de solo lectura y limitados a su proyecto. Revisar los permisos de `obrero`.
- [ ] Crear la tabla `audits` y reactivar la auditoría.
- [ ] Pruebas de integridad: FKs, enums y que cada modelo apunte a una tabla existente.

### Etapa 2. Avance verificado
- [ ] Flujo real: el técnico marca → queda `pendiente_revision` → el residente **aprueba o rechaza con motivo**. Solo el avance aprobado suma. Hay que corregir las dos rutas de `ReporteAvanceService` que hoy autoaprueban.
- [ ] Agregar `aprobado_por_id`, `aprobado_en` y `motivo_rechazo` en `reportes_avance`, y una bandeja de aprobación para el residente.
- [ ] Foto obligatoria tomada con la cámara (`capture="environment"`) y GPS dentro del radio. Si está fuera de rango, el avance queda bloqueado o marcado.
- [ ] Corrección manual con justificación escrita, registrada en el historial.
- [ ] Unificar los tres servicios de avance en uno solo. El avance del proyecto se pondera por costo, tanto en viviendas como en fases.
- [ ] Validar la dependencia entre fases (`fase_prerrequisito_id` con un % mínimo de avance).
- [ ] Reporte diario completo: clima, personal presente e incidencias tipificadas (lluvia, falta de agua, bloqueo, accidente).

### Etapa 3. Línea base, cronograma y Valor Ganado
- [ ] Armar el cronograma por frentes (social) o por fases secuenciales (privado), con vista Gantt (ya está instalado `frappe-gantt`).
- [ ] Aprobar el proyecto congela la línea base. Un modificatorio u orden de cambio genera una nueva versión, y se pueden comparar versiones.
- [ ] Job nocturno que guarda en `snapshots_valor_ganado` por unidad y proyecto: VP, VG, CR, índice de plazo, índice de costo, costo final probable y fecha probable de término.
- [ ] Costo real: material entregado a PMP. Se completa con mano de obra (etapa 6) y maquinaria (etapa 7).
- [ ] Curva S calculada desde los snapshots.
- [ ] Semáforo por unidad y por proyecto con umbrales configurables (0,95 / 0,85).
- [ ] Reemplazar la "salud" actual (avance vs. % de tiempo) por los índices de Valor Ganado.

### Etapa 4. Inventario completo
- [ ] Salida autorizada: tope = receta × trabajo pedido − ya entregado + merma permitida. El exceso requiere aprobación con motivo. Hay que verificar `validar-consumo`.
- [ ] Devolución a la misma unidad.
- [ ] Clasificación ABC recalculada automáticamente con las compras reales.
- [ ] Necesidad de las próximas 2 semanas a partir del cronograma × receta × merma.
- [ ] Punto de reorden con días de entrega reales del proveedor y colchón de seguridad. Alerta de quiebre de stock indicando qué unidades se paran.
- [ ] Conteos cíclicos (A semanal, B mensual, C trimestral), con diferencia registrada como merma justificada o faltante por explicar.
- [ ] Antigüedad de lotes de cemento (entrega física FIFO).
- [ ] Pantalla de cierre de almacén de obra con acta (el backend ya existe).

### Etapa 5. Compras y proveedores
- [ ] Solicitud de compra (manual o generada por la alerta de reposición).
- [ ] Cotizaciones de 2 o 3 proveedores comparadas lado a lado.
- [ ] Orden de compra con aprobación según monto.
- [ ] Recepción parcial que entra al kárdex. La entrada directa queda solo para casos justificados.
- [ ] Historial de precios por material y tendencia.
- [ ] Puntaje de proveedor: puntualidad, cumplimiento y estabilidad de precio.
- [ ] Cuentas por pagar y registro de pagos.

### Etapa 6. Personal, cuadrillas, asistencia y planillas
- [ ] Cuadrillas asignadas a frentes o unidades.
- [ ] Asistencia con GPS dentro del radio (y foto opcional), con modo sin conexión.
- [ ] Modalidad de pago por persona: jornal, destajo o sueldo fijo.
- [ ] Planilla mensual calculada: asistencia × jornal + avance **aprobado** a destajo + sueldos prorrateados + bonos − descuentos − anticipos. Se aprueba y genera PDF.
- [ ] Cargar el costo de mano de obra a cada unidad para el costo real del Valor Ganado.

### Etapa 7. Maquinaria
- [ ] Parte diario: horas, horómetro y litros. El costo (hora-máquina + combustible) se carga a la unidad.
- [ ] Detección de consumo de combustible anómalo frente al promedio de la máquina.
- [ ] Mantenimiento preventivo por horas, que bloquea la asignación si está vencido.
- [ ] Equipo requerido por ítem en la biblioteca, para generar el calendario de necesidades semanal.
- [ ] Detección de conflictos con puntaje de prioridad (riesgo de multa, ruta crítica, distancia) y comparador esperar / mover / alquilar.
- [ ] Conectar el optimizador VRP existente como apoyo para las rutas, con una pantalla que genere los planes.

### Etapa 8. Contratos, cobros y salud financiera
- [ ] Planilla de avance social: avance aprobado − amortización − retención − multas = líquido, con fotos adjuntas.
- [ ] Seguimiento de cada cobro: presentado, aprobado, pagado, y días sin cobro.
- [ ] Hitos privados que se habilitan cuando la fase llega al avance pactado y está aprobada.
- [ ] Órdenes de cambio (privado): costo y días calculados, aprobación del cliente. **Lo no aprobado no aparece en el checklist ni se puede retirar del almacén.**
- [ ] Modificatorios sociales con regla de suma cero y nueva versión de la línea base.
- [ ] Indicadores por obra: margen actual, margen proyectado, por cobrar, dinero propio metido, días de liquidez y multa estimada.
- [ ] Análisis de licitación o cotización: margen por ítem y sensibilidad a la subida de precios.
- [ ] Cuadro de reajuste de precios (DS 5597): precio del contrato vs. precio pagado por ítem.

### Etapa 9. Reglas de cruce y motor de alertas
- [ ] Las 6 reglas: avance sin material, material sin avance, avance sin personal, consumo fuera de receta, retiro adelantado y orden de cambio no aprobada.
- [ ] Ciclo de vida de la alerta (abierta → en revisión → explicada → cerrada), con responsable, comentario y escalamiento si no se atiende.
- [ ] Envío por rol y canal (app y correo), según la tabla de la sección 15.

### Etapa 10. Tablero gerencial real
- [ ] Obras ordenadas por riesgo, con semáforo, avance real vs. planificado, índices de plazo y costo, fecha probable y margen proyectado.
- [ ] Dinero: por cobrar, días de atraso, dinero propio y días de liquidez.
- [ ] Materiales: quiebres de stock previstos, mayores alzas de precio y merma por obra.
- [ ] Maquinaria: conflictos de la semana y equipos parados.
- [ ] Alertas abiertas por tipo y responsable.
- [ ] Curva S al hacer clic en una obra.
- [ ] "Próximos eventos" construido con datos reales: hitos, mantenimientos, cobros vencidos y entregas.

### Etapa 11. Campo (PWA sin conexión) y portales
- [ ] PWA instalable con las funciones del técnico: asistencia, marcar avance con foto y GPS, reporte diario y pedido de material.
- [ ] Cola local sin conexión (IndexedDB) y sincronización con `movil/v1` (`uuid_local` ya existe).
- [ ] Portal de solo lectura para el cliente privado y para el fiscal o supervisor: avance aprobado y fotos.

### Etapa 12. Capa predictiva
- [ ] Importación de datos históricos desde Excel: planillas, kárdex, compras, cronogramas y actas (16.2).
- [ ] A1: días trabajables por clima (cadena de Markov con lluvia de SENAMHI).
- [ ] M2: factor de merma por material, trabajo y cuadrilla. Alimenta el pedido, la merma permitida y la cotización.
- [ ] M1: predicción de retraso por unidad (XGBoost vs. Random Forest vs. Valor Ganado clásico).
- [ ] M3: detector de anomalías en retiros y combustible (Isolation Forest).
- [ ] A2: costo final probable combinando M1, M2 y precios actuales.
- [ ] Tabla `predicciones` con versión del modelo, recálculo nocturno, reentrenamiento mensual y registro del error.
- [ ] Si se usan datos simulados, declararlo de forma explícita (16.4).

---

## 4. Trabajo transversal en todas las etapas
- Pruebas automáticas por cada regla de negocio, sobre todo en dinero, avance y stock.
- Permisos revisados por rol en cada pantalla nueva.
- Actualizar el README y `FUNCIONAMIENTO_SISTEMA.md` si alguna decisión cambia la especificación.
- Cada etapa se cierra con un recorrido de punta a punta usando el seeder de escenario.
