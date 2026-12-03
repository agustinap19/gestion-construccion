# Funcionamiento del Sistema CA & KANAGF

Versión: 1 de diciembre de 2026

## 1. Qué es el sistema

El sistema controla la ejecución de obras de construcción, sociales o privadas, desde que se firma el contrato hasta que se entrega la última vivienda o fase. Su idea central es una sola: **lo que se avanza, lo que se gasta en material, lo que se paga en mano de obra y lo que se cobra al cliente tienen que cuadrar entre sí, todos los días.** Cuando no cuadran, el sistema avisa antes de que el problema cueste dinero.

Todo gira alrededor de la **unidad de obra**:

- En un proyecto **social**, la unidad es la **vivienda**. Por ejemplo, un proyecto de 60 viviendas tiene 60 unidades casi iguales.
- En un proyecto **privado**, la unidad es la **fase** (o etapa) de la obra: obra gruesa, instalaciones, acabados, etc.

Cada unidad tiene un presupuesto de material, una lista de trabajos (checklist), un plazo y personal asignado. El sistema mide cada unidad por separado y luego suma para ver el proyecto completo.

Tiene tres capas que funcionan juntas:

| Capa | Qué hace | Ejemplo |
| --- | --- | --- |
| Registro | Guarda lo que pasa en obra y oficina | El técnico marca "vaciado de cimientos terminado" con foto y GPS |
| Control | Compara lo planificado con lo real y aplica reglas | "Se marcó revoque, pero no salió cemento para esa vivienda" |
| Predicción | Aprende de lo que ya pasó y anticipa | "La vivienda 23 tiene 70% de probabilidad de terminar 9 días tarde" |

## 2. Problemas reales que el sistema resuelve

Entre 2024 y 2026 el riesgo número uno para una constructora boliviana ya no es solo construir mal: es **quedarse sin margen** porque los costos suben más rápido de lo que se cobra. El sistema está pensado para ese escenario.

| Problema real | Lo que pasa en Bolivia | Qué hace el sistema |
| --- | --- | --- |
| Precios de materiales que suben durante la obra | Según Cadecocruz, en dos años el fierro pasó de unos Bs 4.500 a Bs 12.000 la tonelada y el cemento de Bs 45 a Bs 70 la bolsa ([eju.tv](https://eju.tv/?p=5040100)). Los costos de vivienda subieron más de 50% desde diciembre de 2023 ([eju.tv](https://eju.tv/2026/06/costos-de-construccion-se-incrementan-en-mas-del-50-desde-2023/)). | Guarda el precio de cada compra, recalcula el costo final probable de cada obra con precios actuales y muestra cuánto margen queda. Respalda con datos un pedido de reajuste. |
| Contratos estatales que no se reajustan a tiempo | El DS 5597 (marzo 2026) permite ajustar precios en obra pública ([Ferrere](https://ferrere.com/en/news/bolivia-establece-ajuste-excepcional-de-precios-en-contratos-de-obra-publica/)), pero los trámites son lentos y muchas entidades no tienen fondos para pagarlo. | Calcula por ítem la diferencia entre el precio del contrato y el precio pagado, que es lo que pide un reajuste. |
| Pagos atrasados del Estado | Las deudas por planillas impagas paralizan obras y cierran empresas ([Correo del Sur](https://correodelsur.com/economia/20260825/la-cadena-de-la-construccion-afectada-por-el-alza-del-diesel-para-grandes-consumidores.html)). | Controla cada planilla presentada, días sin cobro y "días de liquidez": cuántos días puede seguir la obra con la plata que hay. |
| Escasez y alza del diésel | Sin diésel la maquinaria no trabaja y el transporte de materiales se frena; incluso Fancesa paró producción por falta de diésel ([eju.tv](https://eju.tv/?p=4656044)). | Registra el consumo de combustible por máquina, planifica qué máquina va a qué obra para evitar viajes vacíos y alerta cuando una obra depende de maquinaria sin combustible asegurado. |
| Lluvias que paran la obra | En La Paz la época de lluvias va normalmente de noviembre a marzo, y en algunas gestiones empezó en octubre ([eju.tv](https://eju.tv/?p=4771551)). | Estima los días realmente trabajables de cada mes y los usa para reprogramar y predecir retrasos. Respalda ampliaciones de plazo por clima. |
| Material que "desaparece" | El "robo hormiga" y el desperdicio son problemas típicos cuando el almacén no tiene control automatizado ([UNHEVAL](https://repositorio.unheval.edu.pe/bitstream/handle/20.500.13080/8398/TCO01244S42.pdf?sequence=1)). | Cada salida de material se compara con el avance real y con la receta. Las salidas raras se marcan solas. |
| Avance inflado | Se reporta más avance del que existe para cobrar antes o para pagar más a la cuadrilla. | El avance solo cuenta si tiene foto, GPS y aprobación del residente, y se cruza con material y asistencia. |
| Multas por retraso y garantías retenidas | En obra pública se suele retener 7% de cada pago como garantía de cumplimiento ([BCB, DBC de obras](https://www.bcb.gob.bo/webdocs/licitacionesbcb/01%20DBC%20ANPE%20P%20095%202022%20OBRA%20SANTA%20CRUZ.docx)), y cada día de retraso puede generar multa. | Muestra la fecha probable de término y la multa estimada si no se corrige. |
| Cambios del cliente en obra privada | El cliente pide cambios a mitad de obra y nadie calcula cuánto cuestan; el margen se va sin darse cuenta. | Todo cambio pasa por una orden de cambio con costo y plazo, y el cliente la aprueba antes de ejecutarla. |
| Información en cuadernos, WhatsApp y Excel | Cuando alguien deja la empresa, se va lo que sabía de la obra. | Todo queda en un solo lugar, con historial y responsable de cada acción. |

## 3. Quién usa el sistema

Seis roles cubren la operación real de una constructora mediana. Una persona puede tener más de un rol (en empresas chicas el gerente también es administrador de proyecto).

| Rol | Dónde trabaja | Qué hace en el sistema | Qué ve |
| --- | --- | --- | --- |
| Gerente | Oficina | Aprueba contratos, presupuestos, compras grandes y órdenes de cambio. Decide qué licitaciones tomar. | Tablero de todas las obras: semáforo, margen, liquidez, riesgos |
| Administrador de proyecto / Residente de obra | Obra y oficina | Arma el proyecto (viviendas o fases), asigna personal y maquinaria, aprueba el avance que marca el técnico, autoriza retiros de material, registra incidencias. | Su proyecto completo: avance, cronograma, consumo, alertas |
| Técnico de campo / Maestro de obra | Obra (celular) | Marca la asistencia, marca trabajos terminados con foto y GPS, envía el reporte diario, pide material. | Sus unidades del día y lo que le falta |
| Encargado de almacén | Almacén central u obra | Recibe material, entrega material contra orden autorizada, registra devoluciones y mermas, hace conteos. | Stock, pedidos pendientes, alertas de reposición |
| Encargado de finanzas | Oficina | Cotiza, compra, paga proveedores, arma planillas de personal y planillas de cobro al cliente. | Flujo de caja, cobros, pagos, costos por obra |
| Supervisor o fiscal externo (opcional, solo lectura) | Entidad estatal o cliente | Revisa el avance y las fotos sin pedirlas por WhatsApp. | Avance aprobado y evidencias de su proyecto |

El celular del técnico debe **funcionar sin internet** y sincronizar después, porque muchas obras de ladera o periferia tienen mala señal.

## 4. Ciclo de vida de una obra

```mermaid
flowchart LR
    A[1. Oportunidad<br/>Licitación o cotización] --> B[2. Contrato y línea base<br/>Viviendas o fases]
    B --> C[3. Ejecución diaria<br/>Asistencia, retiros, avance con foto y GPS]
    C -->|cada día| D[4. Control y alertas<br/>Valor Ganado, cruces, semáforo]
    D -->|cada día| C
    D --> E[5. Cobros y pagos<br/>Planillas o hitos, personal, proveedores]
    E --> F[6. Cierre<br/>Entrega, actas, resultado real]
    F -->|resultado real| M[(Modelos inteligentes<br/>Retraso, merma, anomalías)]
    M -->|predicciones| D
    M -->|mejores cotizaciones| A
```

Ejecución y control se repiten cada día hasta terminar. Al cerrar, el resultado real alimenta a los modelos, que devuelven predicciones al control y ayudan a cotizar la siguiente obra (flecha de la izquierda).

## 5. La base común: lo que comparten sociales y privados

La mayor parte del sistema es igual para los dos tipos de proyecto; solo cambia **cómo se divide la obra y cómo se cobra**. Por eso conviene presentarlo como un solo motor de control con dos "modos".

**Lo que es igual en ambos:**

1. **Biblioteca constructiva.** Un catálogo de ítems de obra ("muro de ladrillo 6 huecos", "contrapiso de cemento", "revoque interior") con su unidad (m2, m3, ml, pieza) y su **receta**: cuánto material lleva por unidad. Ejemplo: 1 m2 de muro de ladrillo = 36 ladrillos + 0,02 m3 de mortero (cemento + arena). Se arma una vez y se reutiliza en todas las obras.
2. **Presupuesto automático.** Se cargan las cantidades de cada ítem por unidad de obra (computo métrico) y el sistema multiplica por la receta: sale cuánto cemento, fierro, ladrillo, etc. necesita cada vivienda o fase, y su costo con precios actuales.
3. **Checklist con peso por costo.** Cada unidad tiene su lista de trabajos. Cada trabajo pesa lo que cuesta: si el techo es 18% del costo de la vivienda, marcar el techo suma 18% de avance. Así el avance físico y el avance en dinero son el mismo número.
4. **Línea base.** Cuando se aprueba el proyecto, el presupuesto y el cronograma se "congelan". Sirven de regla para medir. Solo se cambian con un documento formal (modificatorio u orden de cambio) y queda guardada cada versión.
5. **Control de ejecución** (sección 8): avance verificado, consumo de material contra receta, costo real contra presupuesto, semáforo.
6. **Almacén, compras, maquinaria, personal y planillas**: funcionan igual; solo cambia a qué unidad se cargan los gastos.
7. **Modelos inteligentes**: los mismos modelos aprenden de viviendas y de fases, porque ambas son "unidades de obra" con avance, consumo, personal y plazo.

**Lo que cambia:**

| Aspecto | Proyecto social | Proyecto privado |
| --- | --- | --- |
| Unidad de obra | Vivienda (muchas, casi iguales) | Fase o etapa (pocas, distintas entre sí) |
| Quién paga | Entidad estatal (AEVivienda, municipio, gobernación) | Cliente particular o empresa |
| Cómo se cobra | Planillas de avance aprobadas por supervisión/fiscal, con retenciones | Hitos pactados (anticipo, obra gruesa, entrega...) o avance mensual |
| Precio | Fijo por contrato (precios unitarios del pliego); solo cambia con modificatorio o reajuste | Negociable; cambia con cada orden de cambio |
| Riesgo principal | Retraso (multas), pago atrasado del Estado, precios congelados | Cambios del cliente que comen el margen, cliente que deja de pagar |
| Orden de trabajo | Muchas viviendas en paralelo, por frentes o cuadrillas | Fases en secuencia (no se hace acabado sin obra gruesa) |
| Beneficiario | Familia asignada a cada vivienda, con terreno y GPS | El propio cliente |

## 6. Proyecto social paso a paso

Un proyecto social es una **fábrica de viviendas repetidas**: la clave es que todas avancen parejo, que ninguna consuma más de lo debido y que la planilla de cobro salga sin observaciones.

**Antes de firmar**

1. **Análisis de la licitación.** Se carga el pliego (cantidad de viviendas, tipología, precio referencial por ítem, plazo). El sistema compara los precios del pliego con los precios reales que la empresa está pagando hoy y calcula el margen esperado. Si el margen es negativo o muy bajo, lo marca en rojo. También estima si el plazo es realista, considerando la época de lluvias.
2. **Decisión del gerente.** Con ese análisis decide presentarse o no.

**Al firmar**

3. **Contrato.** Se registra: monto, plazo, anticipo (en obra pública normalmente hasta 20% del contrato, con garantía), retención de garantía por planilla (habitualmente 7%), multa por día de retraso y forma de pago.
4. **Proyecto y viviendas.** Se crea el proyecto y se generan las viviendas de una vez (por ejemplo, 60 copias de la tipología "Vivienda 2D-48m2"). A cada vivienda se le asigna su **familia beneficiaria** y la **coordenada GPS** de su terreno. Si una vivienda tiene algo distinto (terreno en pendiente, más excavación), se le hace un ajuste solo a ella.
5. **Presupuesto y cronograma base.** El sistema genera el presupuesto de material por vivienda y total, y un cronograma por **frentes**: grupos de viviendas que trabaja una misma cuadrilla (por ejemplo, frente A = viviendas 1 a 15). Se aprueba y se congela.
6. **Almacén de obra.** Se abre un almacén para el proyecto, normalmente en el mismo terreno.

**Durante la obra (cada día)**

7. El técnico **marca asistencia** de su cuadrilla con GPS (solo vale dentro del radio del proyecto).
8. Pide **material** para las viviendas que va a trabajar. El sistema solo autoriza lo que corresponde al trabajo que sigue en esas viviendas (ver sección 8).
9. Al terminar un trabajo, lo **marca en el checklist** de cada vivienda con foto. El residente lo **aprueba o rechaza**.
10. Envía el **reporte diario**: clima, personal presente, incidencias (lluvia, falta de agua, bloqueo, accidente).
11. El sistema recalcula avance, consumo y costo de cada vivienda y actualiza el semáforo.

**Cada mes (o según contrato)**

12. **Planilla de avance para cobrar.** El sistema arma la planilla con el avance aprobado de cada ítem y cada vivienda, adjunta las fotos con GPS y fecha, descuenta la retención y la amortización del anticipo y calcula el líquido a cobrar. Esto es lo que se presenta a la supervisión.
13. **Seguimiento del cobro.** Se registra cuándo se presentó, cuándo se aprobó y cuándo se pagó. Si pasan muchos días sin pago, sube la alerta de liquidez.
14. **Planilla de personal** del mes, con la asistencia y el avance aprobado (sección 12).

**Cambios durante la obra**

15. **Modificatorios.** Si la entidad aumenta o reduce cantidades, se registra un contrato modificatorio que actualiza la línea base; queda la versión anterior para comparar.
16. **Ampliación de plazo.** Si hubo lluvia excesiva, falta de pago o causas ajenas, el sistema junta la evidencia (reportes diarios con clima, días sin trabajo, fechas de pago) para pedir la ampliación.
17. **Reajuste de precios.** Si aplica (por ejemplo, con el DS 5597), el sistema da el cuadro de precios del contrato contra precios pagados por ítem.

**Al terminar**

18. **Entrega de cada vivienda** a su familia con acta, fotos y checklist completo.
19. **Recepción provisional y definitiva** del proyecto; liberación de las retenciones.
20. **Cierre del almacén de obra**: lo que sobra se devuelve al almacén central o se transfiere a otra obra, con acta.
21. **Cierre del proyecto**: el sistema guarda el resultado real (costo, plazo, merma por material) y con eso **entrena a los modelos** para la próxima licitación.

## 7. Proyecto privado paso a paso

En obra privada el riesgo cambia: el plazo importa, pero lo que más destruye el margen son los **cambios del cliente sin cobrar** y el **cliente que paga tarde**. El sistema protege el margen haciendo que nada se ejecute sin precio acordado.

**Antes de firmar**

1. **Cotización.** Con la biblioteca constructiva se arma el presupuesto del cliente: ítems, cantidades, precio unitario (material + mano de obra + equipo + gastos generales + utilidad). El sistema propone un precio con los costos reales actuales y muestra el margen.
2. **Margen de seguridad por precio.** Como los materiales suben durante la obra, el sistema indica cuánto podría variar el costo si la obra dura X meses. Con eso se decide si incluir una cláusula de ajuste, cotizar en dólares, o pedir que el cliente compre ciertos materiales.

**Al firmar**

3. **Contrato por hitos.** Se registran los hitos de cobro con su porcentaje y su condición. Ejemplo: 30% anticipo, 30% al terminar obra gruesa, 25% al terminar instalaciones y revoques, 15% a la entrega.
4. **Fases.** Se divide la obra en fases en orden: preliminares, cimientos, estructura, muros, cubierta, instalaciones, revoques, pisos, carpintería, pintura, limpieza. Cada fase tiene sus ítems y su checklist. El sistema impide marcar una fase si la anterior de la que depende no está lo suficientemente avanzada.
5. **Presupuesto y cronograma base** congelados, igual que en social.
6. **Almacén:** en obras chicas no hay almacén propio; se usa el central y se envía el material por pedido. En obras grandes se abre almacén de obra.

**Durante la obra**

7. Asistencia, pedidos de material, checklist con foto, aprobación y reporte diario: **igual que en social**, cargado a la fase.
8. **Portal del cliente (solo lectura).** El cliente ve el avance y las fotos. Esto reduce visitas y reclamos y genera confianza para pagar a tiempo.

**Órdenes de cambio (lo más importante del privado)**

9. El cliente pide algo distinto ("quiero cerámica importada", "agreguen un baño"). El residente registra una **orden de cambio**.
10. El sistema calcula el **costo adicional y los días adicionales** con la biblioteca y los precios actuales.
11. El cliente **aprueba** (firma o confirma). Solo entonces los ítems nuevos aparecen en el checklist y se puede pedir el material. Lo no aprobado no se puede ejecutar ni retirar del almacén.
12. El monto aprobado se suma al contrato y a los hitos que corresponda.

**Cobros**

13. Cuando la fase de un hito llega a su avance pactado y está aprobada, el sistema avisa a finanzas que **ya se puede cobrar** y arma el documento de cobro con las fotos.
14. Si el cliente no paga, el sistema muestra cuánto dinero de la empresa ya está metido en la obra sin cobrar y sugiere bajar el ritmo antes de seguir financiando al cliente.

**Al terminar**

15. Entrega con acta, checklist final y lista de observaciones del cliente; cierre del proyecto y guardado del resultado real para entrenar los modelos.

## 8. Control de ejecución: el corazón del sistema

El control de ejecución responde cada día tres preguntas por unidad y por proyecto: **¿vamos a tiempo?, ¿vamos dentro del presupuesto?, ¿el avance que dicen es real?** Usa la técnica de **Valor Ganado**, el método estándar de la gestión de proyectos, más reglas de cruce propias del sistema.

### 8.1 Avance verificado

1. El técnico marca un trabajo del checklist. Para que se guarde debe tener **foto tomada en el momento** (no de galería), **GPS dentro del radio** de la vivienda o la obra, y fecha y hora del celular.
2. El trabajo queda "marcado, por aprobar". **No suma al avance oficial todavía.**
3. El residente lo revisa (en obra o por la foto) y lo aprueba o rechaza con motivo.
4. Aprobado, suma su peso al avance de la unidad. Solo el avance aprobado se usa para cobrar al cliente y para pagar al personal a destajo.
5. Si hace falta corregir un avance a mano, se puede, pero con justificación escrita y queda en el historial.

### 8.2 Las tres cifras del Valor Ganado

Para cada unidad y para el proyecto, todos los días:

| Cifra | En palabras | Cómo se calcula |
| --- | --- | --- |
| Valor planificado | Cuánto debería estar hecho hoy, en Bs, según el cronograma base | Suma del presupuesto de los trabajos que el cronograma dice que ya deberían estar terminados |
| Valor ganado | Cuánto está realmente hecho, en Bs | Avance aprobado × presupuesto de la unidad |
| Costo real | Cuánto se gastó de verdad | Material entregado (a precio de almacén) + mano de obra (por asistencia o destajo) + maquinaria y combustible cargados a la unidad |

De esas tres salen dos indicadores fáciles de leer:

- **Índice de plazo** = valor ganado / valor planificado. Si es 0,85, se hizo el 85% de lo que tocaba: **va atrasado**.
- **Índice de costo** = valor ganado / costo real. Si es 0,90, por cada Bs 1 gastado se produjo Bs 0,90 de obra: **va gastando de más**.

Y dos proyecciones:

- **Costo final probable** = presupuesto total / índice de costo (el método clásico; el modelo inteligente lo afina, sección 14).
- **Fecha probable de término** = duración planificada / índice de plazo (igual: el modelo lo afina).

Con esto el sistema dibuja la **curva S**: la línea de avance planificado contra la línea de avance real. Si la real va por debajo, la obra está atrasada.

### 8.3 Reglas de cruce (lo que detecta trampas y errores)

Esta es la parte más original del sistema: cruza tres fuentes que en la vida real llegan por separado (avance, material y personal).

| Regla | Qué detecta | Ejemplo |
| --- | --- | --- |
| Avance sin material | Se marcó un trabajo, pero no salió del almacén el material de su receta para esa unidad | Se marcó "revoque interior" en la vivienda 12, pero nunca salió cemento ni arena para la vivienda 12: o el avance es falso, o se usó material de otra vivienda |
| Material sin avance | Salió material para una unidad y pasaron X días sin que se marque el trabajo que lo usa | Salieron 40 bolsas de cemento para la vivienda 8 hace 10 días y no hay avance: ¿dónde está el cemento? |
| Avance sin personal | Se marcó avance un día en que la cuadrilla de esa unidad no marcó asistencia | Avance de techo el domingo sin nadie presente |
| Consumo fuera de receta | Lo que se gastó supera lo que la receta dice para el avance logrado, más la merma permitida | La vivienda 5 lleva 60% de avance y consumió el 85% de su ladrillo |
| Retiro adelantado | Se pide material para trabajos que todavía no tocan | Piden cerámica cuando la vivienda aún no tiene contrapiso |
| Orden de cambio no aprobada | Se intenta ejecutar o retirar material de algo que el cliente no aprobó | Material para el baño extra antes de que el cliente firme |

Cada alerta llega al responsable, queda abierta hasta que alguien la explique ("se prestó cemento a la vivienda 13, se devuelve mañana") y cuenta para el puntaje de riesgo de la unidad.

### 8.4 Semáforo por unidad

| Color | Cuándo |
| --- | --- |
| Verde | Índice de plazo y de costo ≥ 0,95, sin alertas abiertas y probabilidad de retraso baja |
| Amarillo | Algún índice entre 0,85 y 0,95, o una alerta abierta, o probabilidad de retraso media |
| Rojo | Algún índice < 0,85, varias alertas, o probabilidad de retraso alta |

Los umbrales los define la empresa; estos son un punto de partida. El proyecto toma el color de la suma ponderada de sus unidades, y el tablero muestra primero lo rojo.

## 9. Inventario y almacenes

El inventario combina cuatro cosas: **Kárdex físico-valorado con promedio ponderado** para saber cuánto hay y cuánto vale, **clasificación ABC** para saber qué vigilar más, **planificación de necesidades según el cronograma** para saber cuándo y cuánto pedir, y **conteos cíclicos** para comprobar que lo del sistema existe de verdad. En construcción no sirve el método clásico de pedir siempre la misma cantidad (como en una tienda), porque el consumo no es parejo: depende de en qué trabajo está la obra.

### 9.1 Tipos de almacén

| Almacén | Para qué | Vida |
| --- | --- | --- |
| Central | Compras grandes, material compartido, herramientas y maquinaria entre obras | Permanente |
| De obra | Material de un proyecto, cerca de donde se usa | Se abre al iniciar y se cierra con acta al terminar |

El material se mueve entre almacenes con **transferencias**: sale de uno y entra a otro, con quién lo envía, quién lo recibe y en qué vehículo.

### 9.2 Kárdex: cuánto hay y cuánto vale

Cada material en cada almacén tiene su Kárdex: cada entrada y salida con fecha, cantidad, precio y saldo. Se valoriza con **promedio ponderado**: cada vez que entra una compra a otro precio, el precio del saldo se recalcula.

Ejemplo: hay 100 bolsas de cemento a Bs 60. Entran 100 bolsas compradas a Bs 70. Ahora hay 200 bolsas a Bs 65. Lo que sale se carga a la obra a Bs 65. Este método es simple, es práctica común en Bolivia y suaviza los saltos de precio, que hoy son frecuentes.

### 9.3 La identidad que siempre debe cuadrar

Por cada material de cada proyecto:

**Comprado = En almacén + Entregado a obra + Devuelto + Merma registrada + Retrabajo**

Y por cada unidad de obra:

**Entregado a la unidad − Devuelto = Consumido**, y **Consumido** se compara con **Receta × Avance aprobado**.

Si la primera no cuadra, falta o sobra material en el almacén. Si la segunda no cuadra, en la obra se gasta más (o menos) de lo debido.

### 9.4 Clasificación ABC: qué vigilar más

El sistema ordena los materiales por cuánto dinero se va en ellos en el año:

| Clase | Qué son | Ejemplos típicos | Cómo se controla |
| --- | --- | --- | --- |
| A | Pocos materiales que se llevan la mayor parte del gasto (alrededor del 70-80%) | Cemento, fierro, ladrillo, agregados | Retiro solo con orden autorizada, conteo semanal, alerta de anomalía activa |
| B | Gasto medio | Cerámica, sanitarios, tubería, calaminas | Orden autorizada, conteo mensual |
| C | Muchos artículos baratos | Clavos, alambre de amarre, lijas | Retiro simple, conteo trimestral |

La clasificación se recalcula sola con las compras reales.

### 9.5 Cuándo y cuánto pedir

1. **Necesidad de las próximas 2 semanas**: el sistema mira el cronograma, ve qué trabajos tocan en cada unidad y multiplica por la receta. Ejemplo: "en 2 semanas se hacen muros en 8 viviendas: hacen falta 9.600 ladrillos y 72 bolsas de cemento".
2. **Ajuste por merma real**: multiplica por el factor de merma que aprendió el modelo para ese material y esa cuadrilla (si en esta empresa el ladrillo se pierde 6%, pide 6% más).
3. **Punto de reorden**: cuando el stock disponible baja a lo que se consumirá mientras llega el pedido, más un colchón de seguridad, aparece la alerta "pedir ahora".
   - Días de entrega = promedio real de ese proveedor, sacado de las compras anteriores.
   - Colchón de seguridad = más grande si el consumo es irregular o si el proveedor suele atrasarse. Hoy, con escasez de diésel y bloqueos, conviene un colchón mayor para el material clase A.
4. **Sugerencia de compra**: el sistema arma la solicitud con cantidades y la manda a compras (sección 11). Una persona la aprueba; el sistema no compra solo.
5. **Alerta de quiebre**: si con el stock y los pedidos en camino no se cubre el trabajo de la semana, avisa qué unidades se van a parar y cuántos días.

### 9.6 Salida de material (la regla más importante del almacén)

1. El técnico pide material para unidades concretas ("vivienda 12 y 13, revoque").
2. El sistema calcula lo máximo autorizado: lo que la receta dice para el trabajo pedido, menos lo que ya se entregó para ese trabajo, más la merma permitida.
3. Si se pide más, el exceso necesita autorización del residente con motivo.
4. El almacenero entrega y registra. Queda la firma (o confirmación en el celular) de quien recibe.
5. Lo que sobra se devuelve y se registra como devolución a la misma unidad.

### 9.7 Conteo cíclico, mermas y cierre

- **Conteo cíclico**: el sistema pide contar unos pocos materiales cada semana (los A más seguido). La diferencia entre lo contado y el sistema se registra como merma justificada (rotura, lluvia, vencimiento) o faltante por explicar.
- **Cemento y humedad**: el cemento se endurece si se guarda mucho tiempo, sobre todo en época de lluvias. El sistema avisa si un lote lleva demasiadas semanas en almacén y aplica primero lo más antiguo en la entrega física (aunque el valor se calcule por promedio).
- **Cierre del almacén de obra**: conteo final, devolución o transferencia del sobrante, acta con código de validación. El almacén queda cerrado; reabrirlo exige autorización.

## 10. Maquinaria y herramientas: cómo se distribuyen

La maquinaria se distribuye **por calendario y por prioridad**: el cronograma de cada obra dice qué equipo necesita y cuándo; si dos obras piden lo mismo los mismos días, gana la que más pierde si espera, y si sigue faltando, el sistema compara mover el equipo propio contra alquilar.

### 10.1 Qué se registra

| Grupo | Ejemplos | Cómo se controla |
| --- | --- | --- |
| Maquinaria y vehículos | Volqueta, retroexcavadora, camioneta, mezcladora (hormigonera), compactadora (saltarín), vibradora | Por unidad: placa o código, horómetro o kilometraje, combustible, mantenimiento, operador |
| Equipo de obra reutilizable | Andamios, puntales, encofrado metálico, carretillas, escaleras | Por cantidad: "40 puntales en obra X" |
| Herramienta menor | Palas, picotas, badilejos, niveles, flexómetros | Por kit asignado a una cuadrilla o persona, con acta de entrega y devolución |

Cada equipo tiene un **estado**: disponible, asignado (a qué obra), en tránsito, en mantenimiento, de baja. Y una **ubicación** actual.

### 10.2 De dónde sale la necesidad

En la biblioteca constructiva, cada ítem dice qué equipo usa. Por ejemplo, "vaciado de losa" usa mezcladora y vibradora; "excavación" puede usar retroexcavadora. Como el cronograma dice cuándo se hace cada ítem en cada obra, el sistema arma solo el **calendario de necesidades**: qué equipo necesita cada obra cada semana.

### 10.3 Cómo se asigna (paso a paso)

1. Cada semana el sistema cruza el calendario de necesidades de todas las obras con el equipo disponible.
2. Si alcanza para todos, propone la asignación y el residente la confirma.
3. Si hay **conflicto** (dos obras quieren la única mezcladora el mismo día), ordena las obras por un **puntaje de prioridad**:
   - Riesgo de multa: obra estatal con poco margen de plazo = más prioridad.
   - Si el trabajo está en la ruta crítica (si se atrasa, se atrasa toda la obra).
   - Probabilidad de retraso que da el modelo (sección 14).
   - Costo de traslado: distancia y combustible desde donde está el equipo.
4. Para la obra que se queda sin equipo, el sistema compara tres caminos y muestra el costo de cada uno:
   - **Esperar**: días de atraso × costo de la cuadrilla parada + posible multa.
   - **Mover**: traslado + combustible + día perdido en el viaje.
   - **Alquilar**: precio de alquiler local por los días necesarios.
5. El residente o gerente elige; el sistema registra la decisión y reserva el equipo en el calendario.
6. Se agrupan los trabajos que usan el mismo equipo pesado en la misma obra para que la máquina vaya una vez y no tres (por ejemplo, vaciar varias losas seguidas). Con el diésel escaso y caro, cada viaje evitado es plata ahorrada.

### 10.4 Uso, combustible y mantenimiento

- **Parte diario de equipo**: el operador registra horas trabajadas, horómetro y litros cargados. El costo (hora-máquina + combustible) se carga a la unidad de obra donde trabajó, y entra al costo real del Valor Ganado.
- **Consumo raro de combustible**: si una máquina gasta mucho más litros por hora que su promedio, se marca (puede ser una falla o combustible desviado; con precios distintos para grandes consumidores, el desvío es un riesgo real).
- **Mantenimiento preventivo**: cada equipo tiene su regla ("cambio de aceite cada 250 horas"). El sistema avisa antes y bloquea la asignación si el mantenimiento está vencido. Los correctivos quedan registrados con costo y días parados.
- **Acta de entrega y devolución**: al asignar un equipo o un kit de herramientas a una persona, se fotografía el estado. Al devolver, otra vez. Si vuelve dañado o falta algo, queda claro quién lo tenía.

### 10.5 Por qué esto y no un modelo matemático complejo

Una constructora mediana tiene pocas máquinas y pocas obras a la vez. Para ese tamaño, el calendario con prioridades y la comparación esperar/mover/alquilar resuelve casi todos los casos y el residente lo entiende. La programación lineal (Simplex) puede quedar como mejora futura cuando haya muchas obras y equipos.

## 11. Compras y proveedores

Compras convierte la necesidad que calculó el inventario en material recibido, eligiendo al proveedor por precio **y** por cumplimiento, porque hoy un proveedor barato que no entrega a tiempo paraliza la obra.

1. **Solicitud de compra**: nace de la alerta de reposición (sección 9.5) o la crea el residente. Dice qué, cuánto, para qué almacén y para cuándo.
2. **Cotizaciones**: finanzas pide precio a 2 o 3 proveedores. Se registran precio, días de entrega, si incluye transporte, forma de pago y validez (con precios que cambian seguido, la validez es corta).
3. **Comparación**: el sistema pone las cotizaciones lado a lado y suma el **puntaje del proveedor**:
   - Puntualidad: días reales de entrega contra los prometidos.
   - Cumplimiento: si entregó la cantidad y la calidad pedidas.
   - Estabilidad de precio: si respetó lo cotizado.
4. **Orden de compra**: se emite con la cotización elegida y la aprueba quien corresponda según el monto (por ejemplo, el gerente sobre cierto monto).
5. **Recepción**: el almacenero recibe, cuenta y revisa. Puede recibir parcial. Lo recibido entra al Kárdex y recalcula el precio promedio. Las diferencias quedan registradas y bajan el puntaje del proveedor.
6. **Historial de precios**: cada compra guarda precio, fecha y proveedor. Con eso se ve la tendencia de cada material y alimenta el análisis de margen de las obras y licitaciones.
7. **Pago al proveedor**: se registra el pago contra la orden. El sistema no hace transferencias bancarias; solo controla qué se debe y qué se pagó.

**Compra anticipada.** Cuando la tendencia de un material clase A sube rápido y la obra lo va a necesitar en las próximas semanas, el sistema sugiere comprar antes, si hay dinero y espacio. La decisión es del gerente.

## 12. Personal, asistencia y planillas

El personal se paga por lo que realmente trabajó y produjo, y ese costo se carga a la unidad de obra donde trabajó, para que el Valor Ganado tenga el costo de mano de obra real.

**Formas de pago que existen en obra** (el sistema soporta las tres):

| Modalidad | Quién | Cómo se calcula |
| --- | --- | --- |
| Jornal | Peón, ayudante, albañil | Días con asistencia válida × jornal |
| Destajo (por avance) | Cuadrilla o maestro contratista | Avance **aprobado** de los trabajos a su cargo × precio pactado por unidad (m2, vivienda, etc.) |
| Sueldo fijo | Residente, almacenero, técnicos | Sueldo mensual, prorrateado entre las obras donde trabajó |

**Asistencia**

1. El técnico (o cada trabajador, si tiene celular) marca entrada y salida en la app.
2. Solo vale si el GPS está dentro del radio de la obra. Sin señal, se guarda en el celular y se envía después con la hora real.
3. Opcional: foto al marcar, para evitar que uno marque por otro.
4. Cada trabajador queda asignado a una cuadrilla y la cuadrilla a unidades de obra; así la hora trabajada se carga a la vivienda o fase correcta.

**Planilla mensual**

1. El sistema junta asistencia, avance aprobado a destajo, anticipos dados, bonos y descuentos.
2. Arma la planilla por obra y por persona en PDF.
3. Finanzas la revisa y la aprueba. El sistema no paga; solo calcula y registra.
4. Lo pagado se suma al costo real de cada unidad.

**Por qué importa unir planilla y avance:** en la vida real es común pagar a destajo por avance "de palabra". Si el avance pagado supera al avance aprobado, la empresa está pagando trabajo que no existe. El sistema lo impide porque solo paga avance aprobado con foto.

## 13. Contratos, cobros y salud financiera

Cada obra tiene una "cuenta" propia: lo que el contrato dice que se cobrará, lo que ya se cobró, lo que se gastó y lo que falta gastar. Con eso el sistema responde si la obra gana o pierde dinero y cuántos días puede seguir sin nuevos cobros.

**Lo que se registra de cada contrato**

- Monto, plazo, fecha de orden de proceder.
- Anticipo y cómo se descuenta (amortiza) en cada cobro.
- Retención de garantía por planilla (en obra estatal habitualmente 7%) y cuándo se devuelve.
- Multa por día de retraso y tope.
- Hitos (privado) o planillas de avance (social).
- Modificatorios (social) y órdenes de cambio (privado), cada uno con su efecto en monto y plazo. En los modificatorios estatales se usa la regla de **suma cero**: si se aumenta un ítem, se reduce otro para que el monto total no cambie, salvo que el contrato permita un incremento.

**Cobro de cada planilla o hito**

Ejemplo de un cobro social de Bs 200.000 de avance aprobado:

| Concepto | Monto (Bs) |
| --- | --- |
| Avance aprobado del período | 200.000 |
| Menos amortización de anticipo (20%) | −40.000 |
| Menos retención de garantía (7%) | −14.000 |
| Menos multas del período | 0 |
| Líquido a cobrar | 146.000 |

(Los porcentajes salen de cada contrato; estos son solo un ejemplo.)

**Indicadores de salud por obra**

| Indicador | Qué dice |
| --- | --- |
| Margen actual | Valor ganado − costo real: si hoy la obra gana o pierde |
| Margen proyectado al final | Monto del contrato (con cambios) − costo final probable |
| Por cobrar | Planillas o hitos presentados y no pagados, con días de atraso |
| Dinero propio metido | Costo real − lo cobrado: cuánto está financiando la empresa |
| Días de liquidez | Con el dinero disponible para esa obra y el gasto diario actual, cuántos días aguanta |
| Multa estimada | Días de retraso probables × multa diaria |

**Análisis de rentabilidad antes de una licitación o cotización**

Con el pliego o el pedido del cliente, el sistema arma el costo con los precios reales de la empresa, compara con el precio del pliego (o con el que se piensa cotizar) y muestra el margen, en dónde se gana y en dónde se pierde por ítem, y cuánto se reduciría el margen si los materiales siguen subiendo al ritmo actual durante el plazo de la obra.

## 14. Los modelos inteligentes

Son **tres modelos de aprendizaje automático y dos cálculos de apoyo**, todos trabajando sobre la **unidad de obra** (vivienda o fase), no sobre el proyecto entero. Esto es clave: una empresa tiene pocas decenas de proyectos, pero cientos de viviendas y fases, y miles de registros de avance, retiros y asistencia. Así los modelos tienen suficientes ejemplos para aprender, y sirven igual para social y privado.

El usuario nunca ve nombres de algoritmos: ve frases como "la vivienda 23 probablemente termine 9 días tarde".

| # | Modelo | Pregunta que responde | Tipo | Algoritmo |
| --- | --- | --- | --- | --- |
| M1 | Predicción de retraso | ¿Cuándo terminará realmente esta unidad? | Aprendizaje automático supervisado (regresión y clasificación) | XGBoost, comparado con Random Forest y con el método clásico de Valor Ganado |
| M2 | Factor de merma | ¿Cuánto material de más se va a gastar realmente? | Aprendizaje automático supervisado (regresión) | Random Forest o XGBoost |
| M3 | Detector de anomalías | ¿Este retiro de material o esta carga de combustible es rara? | Aprendizaje automático no supervisado | Isolation Forest |
| A1 | Días trabajables por clima | ¿Cuántos días se podrá trabajar este mes? | Cálculo estadístico de apoyo | Cadena de Markov |
| A2 | Costo final probable | ¿Cuánto costará la obra al terminar? | Cálculo que combina M1, M2 y precios | Fórmula (no es un modelo aparte) |

### M1. Predicción de retraso por unidad

- **Qué hace:** para cada vivienda o fase en ejecución, estima cuántos días de más (o de menos) va a tardar respecto a lo planificado y la probabilidad de terminar tarde.
- **Con qué aprende:** unidades ya terminadas, con su fecha planificada y su fecha real.
- **Qué mira (variables):** tipología o tipo de fase, avance actual, velocidad de avance de los últimos 7 y 14 días, tamaño de la cuadrilla, porcentaje de asistencia, días de lluvia esperados (A1), zona (ladera, plano, periferia), días sin material (quiebres de stock), incidencias registradas, mes del año, si es social o privado, días de atraso en los cobros (en obra privada, cuando el cliente no paga se frena).
- **Qué muestra:** fecha probable de término, probabilidad de retraso y las 2-3 causas que más pesan ("poca asistencia", "lluvia", "falta de cemento"). Sumando las unidades sale la fecha probable del proyecto y la multa estimada.
- **Cómo se demuestra que sirve:** se compara su error con el de la proyección clásica de Valor Ganado (duración / índice de plazo) sobre unidades que el modelo no vio. Si se equivoca menos días en promedio, el modelo aporta. **Esta comparación es la prueba principal del aporte.**

### M2. Factor de merma de material

- **Qué hace:** aprende cuánto se gasta realmente de cada material respecto a la receta. Ejemplo: "en esta empresa, para muros, el ladrillo real es 1,07 veces la receta y el cemento 1,12".
- **Con qué aprende:** unidades terminadas: consumido real contra receta × cantidad ejecutada.
- **Qué mira:** material, tipo de trabajo, tipología, cuadrilla, zona, época (lluvia moja y arruina material), almacén.
- **Dónde se usa:** (1) para pedir la cantidad correcta (sección 9.5), (2) para fijar la merma permitida en los retiros (9.6), (3) para el costo final probable y (4) para cotizar mejor la próxima obra. También muestra qué cuadrillas desperdician más.

### M3. Detector de anomalías

- **Qué hace:** da un puntaje de "rareza" a cada retiro de material y a cada carga de combustible. No necesita ejemplos de robo para aprender: aprende cómo es lo normal y marca lo que se aleja.
- **Qué mira:** cantidad retirada contra la esperada para ese trabajo, frecuencia de retiros de esa persona, hora y día, avance de la unidad, retiros seguidos para la misma unidad; en combustible, litros por hora de esa máquina.
- **Qué muestra:** una alerta para el residente con la razón ("retiro 3 veces mayor que lo normal para revoque, sábado 18:40"). Se usa junto con las reglas de cruce (8.3): las reglas atrapan lo obvio; el modelo atrapa patrones que nadie programó.

### A1. Días trabajables por clima (apoyo)

- Con registros diarios de lluvia de SENAMHI para la zona (y después con los reportes diarios de la propia empresa), calcula para cada mes la probabilidad de que llueva mañana si hoy llovió o no. Con eso estima los días trabajables esperados del mes.
- Se usa para reprogramar el cronograma en época de lluvias, como variable de M1 y como respaldo para pedir ampliación de plazo.

### A2. Costo final probable (apoyo)

**Costo final probable = costo real hasta hoy + material que falta × factor de merma (M2) × precio actual + mano de obra que falta (días restantes según M1 × costo diario de la cuadrilla) + maquinaria que falta.**

Así el sistema cumple el objetivo de "estimar costos" sin necesitar un modelo de costo por proyecto, que con pocas obras no tendría datos suficientes.

### Qué quedó fuera y por qué

- **Pronóstico de precios con series temporales (ARIMA, Prophet):** solo si hay al menos 2 años de precios de compra mensuales. Con la volatilidad del dólar, un pronóstico poco confiable da falsa seguridad. Mientras tanto se usa la tendencia simple del historial de compras.
- **Programación lineal para asignar recursos:** reemplazada por el calendario con prioridades (sección 10); queda como mejora futura.
- **Redes neuronales y sistemas expertos:** excluidos por la restricción académica.

### Cómo funcionan en el sistema

- Corren en un servicio separado en Python (FastAPI). El sistema principal le pide predicciones y guarda cada una con la fecha y la versión del modelo.
- Las predicciones de M1 se recalculan cada noche; M3 evalúa cada retiro al momento.
- Los modelos se reentrenan cada mes o al cerrar cada proyecto, y se guarda cuánto se equivocaron, para ver si mejoran con el tiempo.

## 15. Tablero gerencial y alertas

El gerente abre el sistema y en una pantalla ve **qué obras necesitan su atención hoy y por qué**, sin abrir cada proyecto.

**Lo que muestra el tablero**

1. Lista de obras ordenadas por riesgo (rojo primero), con semáforo, avance real contra planificado, índices de plazo y costo, fecha probable de término y margen proyectado.
2. Dinero: por cobrar y días de atraso, dinero propio metido en obras, días de liquidez por obra.
3. Materiales: quiebres de stock previstos para la semana, materiales con mayor alza de precio, merma por obra.
4. Maquinaria: conflictos de la semana, equipos parados o en mantenimiento.
5. Alertas abiertas por tipo y por responsable.
6. Curva S de cada obra al hacer clic.

**Tipos de alerta y a quién le llegan**

| Alerta | Llega a | Canal |
| --- | --- | --- |
| Avance sin material / material sin avance / avance sin personal | Residente | App y correo |
| Retiro o combustible anómalo (M3) | Residente y gerente | App |
| Probabilidad de retraso alta (M1) | Residente y gerente | App y correo |
| Punto de reorden / quiebre de stock previsto | Almacenero y finanzas | App |
| Planilla sin cobrar por más de X días | Finanzas y gerente | Correo |
| Mantenimiento vencido | Encargado de maquinaria | App |
| Orden de cambio pendiente de aprobación del cliente | Residente | App |

Cada alerta tiene un estado (abierta, en revisión, explicada, cerrada) y queda el historial de quién la atendió y qué dijo. Una alerta sin atender varios días sube de nivel.

## 16. Cómo arrancar sin datos y cómo presentarlo

El sistema está diseñado para **funcionar desde el primer día sin modelos**: el control de ejecución, las reglas de cruce, el inventario y el Valor Ganado no necesitan historia. Los modelos se encienden cuando hay suficientes unidades terminadas. Eso es lo honesto y también lo que haría una empresa real.

### 16.1 Fases de encendido

| Fase | Qué funciona | Qué se necesita |
| --- | --- | --- |
| 0. Desde el día 1 | Todo el control: avance verificado, Valor Ganado, reglas de cruce, inventario, maquinaria, planillas, tablero | Biblioteca constructiva y presupuesto cargados |
| 1. Con datos históricos cargados | M2 (merma) y A1 (clima) | Planillas de avance, Kárdex y compras de obras pasadas; lluvia de SENAMHI |
| 2. Con unidades terminadas | M1 (retraso) y M3 (anomalías) entrenados con datos propios | Del orden de un centenar o más de unidades terminadas con fechas reales (a confirmar en el análisis) |

### 16.2 Dónde conseguir datos reales (pedir a la empresa)

- **Planillas de avance presentadas en proyectos sociales anteriores.** Son la mejor fuente: tienen avance por ítem y por período, con fechas, y la empresa ya las tiene porque las presentó para cobrar.
- **Kárdex o cuadernos de almacén**: entradas y salidas de material por obra.
- **Facturas o notas de compra**: precio de cada material en cada fecha (historial de precios).
- **Planillas de personal**: cuánta gente trabajó en cada período.
- **Cronogramas presentados** en las licitaciones (lo planificado) y **actas de entrega** (lo real).
- **Libro de órdenes / cuaderno de obra**: incidencias, paralizaciones, lluvias.
- **Datos públicos**: lluvia diaria de SENAMHI; índices de precios de construcción del INE y de las cámaras.

Todo eso se pasa a tablas (aunque sea de Excel) y se carga al sistema con un proceso de importación.

### 16.3 Preguntas para la empresa (para entender la construcción sin ser constructor)

1. ¿Cuántos proyectos sociales y privados terminaron en los últimos 5 años, y cuántas viviendas en total?
2. ¿Qué papeles guardan de cada obra? (planillas, Kárdex, facturas, cronogramas, libro de órdenes)
3. ¿Cómo pagan a la gente: jornal, destajo o ambos? ¿Qué trabajos se pagan a destajo?
4. ¿Qué materiales son los que más se pierden o "desaparecen"?
5. ¿Qué máquinas y equipos tienen propios y cuáles alquilan?
6. ¿Cuántos días tarda normalmente en pagar la entidad una planilla aprobada?
7. ¿Cuánto se suelen atrasar las viviendas y por qué? (lluvia, material, gente, pago)
8. En obra privada, ¿qué cambios pide el cliente con más frecuencia y cómo los cobran hoy?
9. ¿Qué merma consideran normal para cemento, ladrillo, fierro y arena?
10. ¿Quién aprueba hoy los retiros de almacén y el avance para pagar al personal?

### 16.4 Cómo presentarlo en la defensa si no alcanza el tiempo para entrenar con datos reales

- **Mostrar el sistema funcionando** con el control de ejecución completo (fase 0), que no depende de modelos.
- **Mostrar el proceso de los modelos completo** siguiendo CRISP-DM: comprensión del negocio, comprensión de los datos, preparación, modelado, evaluación y despliegue en el servicio.
- Si se entrena con **datos simulados**, generarlos a partir de parámetros dados por la empresa (rendimientos, mermas típicas, días de lluvia de SENAMHI) y **declararlo en el documento** con claridad: "validación preliminar con datos simulados; validación con datos operativos reales como trabajo posterior". Presentar datos simulados como reales es una falta académica grave y el tribunal suele detectarlo.
- Lo que sí se puede afirmar: que la arquitectura, los datos que capta el sistema y el método de evaluación (M1 contra Valor Ganado) están listos para medir el aporte con datos reales apenas existan.

## 17. El aporte de ingeniería

**En una frase:** un modelo de control de ejecución de obras que une el Valor Ganado con la trazabilidad cruzada entre avance, material y mano de obra, y que incorpora modelos de aprendizaje automático entrenados por unidad de obra para anticipar retrasos, mermas y consumos anómalos, aplicable por igual a proyectos sociales y privados de una constructora boliviana.

**Sus partes:**

1. **Unidad de obra como base común.** Vivienda (social) o fase (privado) se tratan igual: presupuesto, checklist con peso por costo, línea base. Esto permite un solo motor de control para los dos tipos de proyecto y da suficientes ejemplos para los modelos.
2. **Avance verificado y Valor Ganado diario por unidad.** El avance solo cuenta con evidencia (foto, GPS, aprobación) y se convierte en indicadores de plazo y costo.
3. **Trazabilidad cruzada avance-material-personal.** Las seis reglas de cruce que detectan avance falso, material desviado y pagos indebidos.
4. **Inventario guiado por el cronograma.** Kárdex con promedio ponderado + ABC + necesidades calculadas del cronograma y la merma real + punto de reorden con días de entrega reales de cada proveedor.
5. **Distribución de maquinaria por calendario y prioridad**, con la comparación esperar / mover / alquilar.
6. **Capa predictiva** (M1, M2, M3 y apoyos A1, A2) evaluada contra el método clásico.

**Cómo se mide el aporte:**

| Qué se mide | Contra qué | Resultado esperado |
| --- | --- | --- |
| Error en días al predecir el término (M1) | Proyección clásica de Valor Ganado | Menor error promedio |
| Diferencia entre material pedido y consumido (M2) | Pedido solo con receta | Menos sobrantes y menos quiebres |
| Alertas de consumo que resultaron ciertas (M3 + reglas) | Revisión manual | Proporción de alertas confirmadas |
| Tiempo para armar una planilla de cobro | Proceso actual en Excel | Menos días |

**Cómo encaja con el documento actual:** el objetivo general ("estimación de costos, control de materiales y anticipación de retrasos") se cubre con A2, M2 + inventario, y M1. Habría que reescribir la novedad científica (1.4) con este aporte, ajustar los objetivos específicos a estas seis partes, y agregar un sprint para el núcleo predictivo.
