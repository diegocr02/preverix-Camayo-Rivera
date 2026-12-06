---
inclusion: always
---
# Producto: PREVERIX (PMV)

«Mejor prever que corregir».

## Qué es
PREVERIX es una herramienta de inteligencia comercial B2B que ayuda a un proveedor a conocer la
organización de un cliente objetivo antes del primer acercamiento. Cada dato se registra como una
afirmación con su fuente oficial fechada, su estado de evidencia y su vigencia.

## Caso del PMV
- Cliente objetivo: Minera Las Bambas (Perú), corporativo y operaciones. Sector minería.
- Proveedor: fabricante de rejillas, plataformas y tuberías de fibra de vidrio (FRP / PRFV).
- Relación actual: nunca le ha vendido.
- Áreas de interés: logística, compras, abastecimiento, contratos, materiales y almacenes.
- Idiomas de búsqueda: español e inglés.

## Usuario
La persona de ventas del proveedor que prepara el primer acercamiento a Las Bambas.

## Hitos
- R00 «Conocer la organización»: se logra cuando hay un cargo o un canal de proveedores pertinente
  sustentado en una fuente oficial fechada.
- R01 «Conseguir mi primera cotización»: se logra cuando Las Bambas envía la primera RFQ por su vía formal.
- No es éxito: un pedido cerrado, una lista de contactos sin fuente ni un contacto directo con trabajadores.

## Decisiones del expediente (sección B del D0)
- Profundidad: ampliada solo en las 3 celdas críticas (C1, C2, C3), estándar en las demás.
- Modo: desde cero (no existe expediente ni contacto previo con el cliente).
- Reporte: página HTML imprimible, que se revisa en el navegador y se guarda como PDF.

## Matriz de investigación (familia × nivel)
- Familias: Compras de bienes, Procura de proyectos, Usuario técnico (mantenimiento).
- Niveles: Gerencia, Jefatura / superintendencia, Profesional.
- Celdas críticas: C1 Compras · jefatura; C2 Compras · profesional; C3 Mantenimiento · jefatura.

## Los seis componentes del PMV (alcance único)
1. Ficha de expediente: una pantalla con los campos del expediente, guardada en MySQL.
2. Base de evidencias: tablas de cargo, persona, vínculo, afirmación y fuente, unidas por claves.
3. Directorio y mapa: tabla filtrable por familia y nivel, con colores por estado de evidencia.
4. Extractor con IA: endpoint PHP que envía el texto de una fuente a Gemini y valida el JSON de respuesta.
5. Auditor: informe de celdas de la matriz sin evidencia o con evidencia vencida.
6. Agente estratega: plan R01 de hasta 5 pasos y exportación del reporte.

## Fuera de alcance (no especificar ni construir)
- Plantillas por sector (solo hay un caso).
- Adjuntar archivos de las fuentes (riesgo de almacenar datos personales).
- Mapa geográfico de sedes (no ayuda al hito R01).
- Procesar varios textos en lote (presupuesto gratuito de la API).
- Sugerir nuevas consultas o búsqueda automática masiva.
- Seguimiento automático de respuestas y envío automático de mensajes.
- Redes sociales, correos, cuentas de varios clientes y pagos.
