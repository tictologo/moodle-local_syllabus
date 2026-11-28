# Maqueta · Bloque 8: Solicitud a CREA

Prototipo HTML (`prototipo.html`) con datos ficticios. Cubre HU-SOL-01 a 12.

Qué muestra:

- Una sola solicitud activa por asignatura y versión de la carta (decisión de Alejandro, 28 nov 2026): «Nueva solicitud» se bloquea y remite a retomar la existente; para abrir otra hay que cancelar la anterior con motivo (el historial se conserva) y la nueva lleva consecutivo. Rige también para las agrupadas.
- Código de proyecto en CREA por ítem (D-062): código de la asignatura más la letra de su versión curricular (10401B), con consecutivo si repite (10401B-2, Q-59, pendiente de confirmar). La solicitud agrupada no tiene código único: cada asignatura conserva el suyo. Campo `request_item.code`.
- Columna «Requisitos» con barra de progreso de la lista de chequeo (naranja mientras falten, teal al cumplir todo).
- Lista de solicitudes de la unidad, con «Nueva solicitud» y «Solicitud agrupada» (solo asignaturas de la misma unidad).
- Seis tipos de intervención, cada uno con su lista de chequeo calculada «en el servidor»: carta vigente, descripción y alcance, componentes y duración, contexto de uso con plan verificado, entrega integral aprobada, reutilización confirmada o justificación de no nuevos insumos.
- Contextos de uso por plan (virtual, apoyo presencial, híbrida) y advertencia de modalidad no bloqueante que exige justificación (D-030).
- Paquete de siete bloques, fijado al enviar; verificación de Recepción CREA (suficiencia, alcance, viabilidad, condiciones).
- Envío con reverificación en servidor (casilla «Simular cambio antes de enviar»).
- Excepción manual solo para el administrador, con motivo; marca el paquete y avisa a Recepción CREA (D-029).
- Admitir (la fecha de recepción completa es la del envío) y devolver con motivo; el historial nunca se borra (D-038).
- Diseñador instruccional: solo lee paquetes de proyectos que tiene asignados.

Los estados de CREA son simulados en este MVP.

La sede que se muestra en «Sede» y «Modalidad» se deriva de la unidad propietaria (D-055, `unit.adminplaceid`); no es un atributo de la asignatura. Sedes: Medellín, Bogotá, Manizales, Apartadó y Montería. Modalidades: presencial, virtual, híbrida y a distancia.
