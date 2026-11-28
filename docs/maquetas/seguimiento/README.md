# Maqueta · Bloque 9: Seguimiento

Prototipo HTML (`prototipo.html`) con datos ficticios. Cubre HU-SEG-01 a 11 (en el MVP todos los estados son simulados, D-003).

Qué muestra:

- Lista por unidad con etapa (preparación, recibida, en cola, en proceso, entregado), estado, avance, posición en la cola, entrega comprometida por CREA y revisión. Una bandera verde indica que la entrega comprometida cumple la entrega requerida por el programa; si es posterior, aparece un reloj naranja.
- Sección «Asignaturas comunes» para el programa receptor: solo estado y avance, sin acciones ni detalle (D-012).
- Rótulo «Simulado» junto a todo estado y porcentaje; con la casilla «Proveedor de estados sin respuesta» todo pasa a «No disponible» y no se muestra ningún valor anterior.
- Ficha del proyecto: resumen, comparación de las tres revisiones (proyecto, adoptada por el plan, vigente) con corrección formal o cambio sustantivo, novedades (bloqueante o informativa; se resuelven por el flujo normal, nunca manualmente), observaciones, versiones del paquete e historial con hallazgos posteriores a la entrega.
- Vista por plan de estudios (plan histórico y vigente), solo referencia: sin transiciones ni homologaciones (D-022).
- Permisos: el supervisor solo lee; el colaborador de insumos no entra; el responsable de otra unidad se deniega incluso por enlace.

Los botones de «Simulación de la maqueta» no son pantallas del plugin: representan lo que hará Virtualización (adopción del paquete, respuesta a una observación).

Pendientes en la especificación que la maqueta resuelve con una propuesta: QN-SEG-2 (qué ve el programa receptor: solo estado y avance), QN-SEG-4 (quién registra la adopción: Virtualización simulada) y QN-SEG-5 (quién responde una observación y sus estados: abierta, atendida).
