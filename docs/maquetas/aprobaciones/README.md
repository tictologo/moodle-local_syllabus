# Maqueta · Aprobaciones (bloque 6)

Prototipo HTML navegable (datos ficticios) de HU-APR-01 a 12. Abrir `prototipo.html` en el navegador. La fecha simulada es el 24 mar 2027.

Roles para «Entrar como»: responsable de 101, suplente de 101, responsable de 104, colaborador autor, otro colaborador, colaborador con asignación vencida y gestor curricular. El selector «Unidad 101» simula responsable, suplencia activa o vacancia. Dos casillas simulan un cambio concurrente y la inclusión de un registro de otra unidad en el lote.

Pantallas:

- `#bandeja`: pendientes por fecha de remisión con filtro por tipo, retiro por el autor o el responsable, selección y «Aprobar varios». En vacancia muestra la cola y el gestor curricular registra al responsable sin que nada se apruebe de forma automática.
- `#decision`: aprobar (con acuse de advertencias y acta PDF en cartas), devolver con observaciones y retirar con motivo; el conflicto por cambio de huella pide recargar.
- `#historial`: decisiones de solo inserción (incluye lo decidido «en calidad de suplente») y avisos por evento con su destinatario.

Regla aceptada por Alejandro (QN-APR-3, 28 nov 2026; falta registrarla en decisiones): el lote solo aprueba registros sin advertencias ni acta; los demás se deciden uno por uno. Los bloqueados se excluyen y se informa.
