# Maqueta · Cartas descriptivas (bloque 5)

Prototipo HTML navegable (datos ficticios) de HU-CAR-01 a 16. Abrir `prototipo.html` en el navegador.

Roles para «Entrar como»: responsable académico de 101, responsable académico de 104 (departamento), colaborador de cartas (Carlos Peña) y supervisor académico de 101. Cartas de ejemplo: 10106 (propia del programa 101) y 10401 (asignatura común del departamento 104).

Pantallas:

- `#carta`: editor con los 12 apartados (datos completos de la asignatura: identificación, ubicación y condiciones, dedicación con acompañamiento directo y, si es virtual, su desglose sincrónico y asincrónico que debe sumar lo autorizado; justificación, objetivos con nivel cognitivo de Bloom, competencias, RAI/RAP con matriz N:M, estructura temática, metodología y condiciones, evaluación sin porcentajes, bibliografía, resumen y alineación, historial y aprobación, vista consolidada). Validación en vivo: remitir se habilita sin errores bloqueantes (un objetivo sin nivel cognitivo bloquea).
- `#versiones`: revisiones de la carta; «Nueva revisión» con motivo y clasificación (corrección formal sube `r`; cambio sustantivo sube la letra y reinicia en `r1`), una sola revisión de trabajo a la vez.
- `#comparar`: diferencias entre dos revisiones y efectos señalados; solo informa, no cambia entregas ni adopciones.
- `#duplicar`: crear carta a partir de otra (destino sin carta, origen con ámbito de lectura, vista previa de qué se copia y qué no).

Reglas visibles: una asignatura común solo la edita y aprueba su departamento; el programa la consulta en solo lectura y adopta la revisión vigente en su plan.
