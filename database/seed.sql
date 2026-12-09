-- =====================================================================
-- PREVERIX PMV · database/seed.sql · Día 3
-- Regla de datos (Documento 3, §3.3):
--   * Lo REAL se limita a la organización y a sus 3 fuentes oficiales.
--   * Todo cargo, persona, vínculo o fuente que no proviene de una fuente
--     oficial real lleva código DEMO- y se muestra como «Simulado».
--   * Las afirmaciones sobre registros simulados apuntan a fuentes simuladas.
--   * Ninguna persona real entra a la base. No hay correos ni teléfonos.
-- Ejecutar después de schema.sql.
-- =====================================================================
USE preverix;
SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- Organización (1) · REAL · tomada de www.lasbambas.com (consulta 2026-12-06)
-- ---------------------------------------------------------------------
INSERT INTO organizaciones (id, razon_social, nombre_comercial, alias_es, alias_en, dominio_oficial) VALUES
(1, 'Minera Las Bambas', 'Las Bambas', 'Las Bambas', 'Las Bambas', 'lasbambas.com');

-- ---------------------------------------------------------------------
-- Expediente (1) · ficha del caso (sección B del D0)
-- ---------------------------------------------------------------------
INSERT INTO expedientes (id, organizacion_id, cliente, pais, sector, oferta, relacion_actual, area_interes,
  objetivo, ruta, idiomas, decision_profundidad, decision_modo, decision_reporte) VALUES
(1, 1, 'Minera Las Bambas (corporativo y operaciones)', 'Perú', 'Minería',
 'FRP / PRFV: rejillas, plataformas y tuberías', 'Nunca le ha vendido',
 'Logística, compras, abastecimiento, contratos, materiales y almacenes',
 'R00 «Conocer la organización» y luego R01 «Conseguir mi primera cotización» (RFQ por vía oficial)',
 'R00 -> R01', 'es,en', 'ampliada_criticas', 'desde_cero', 'html_imprimible');

-- ---------------------------------------------------------------------
-- Celdas de matriz (9) · sección F del D0
-- ---------------------------------------------------------------------
INSERT INTO celdas_matriz (id, expediente_id, familia, nivel, codigo_critico, aplicabilidad, motivo_no_aplica, prioridad, profundidad, estado_investigacion, fecha_ultima_consulta) VALUES
(1, 1, 'compras_bienes',    'gerencia',    NULL, 'aplica',    NULL, 'media', 'estandar', 'en_investigacion', '2026-12-06'),
(2, 1, 'compras_bienes',    'jefatura',    'C1', 'aplica',    NULL, 'alta',  'ampliada', 'con_evidencia',    '2026-12-06'),
(3, 1, 'compras_bienes',    'profesional', 'C2', 'aplica',    NULL, 'alta',  'ampliada', 'con_evidencia',    '2026-12-06'),
(4, 1, 'procura_proyectos', 'gerencia',    NULL, 'aplica',    NULL, 'baja',  'estandar', 'en_investigacion', '2026-12-06'),
(5, 1, 'procura_proyectos', 'jefatura',    NULL, 'aplica',    NULL, 'media', 'estandar', 'en_investigacion', '2026-12-06'),
(6, 1, 'procura_proyectos', 'profesional', NULL, 'aplica',    NULL, 'media', 'estandar', 'sin_resultados',   '2026-12-06'),
(7, 1, 'usuario_tecnico',   'gerencia',    NULL, 'no_aplica', 'No especifica material: decide la jefatura de mantenimiento', NULL, 'estandar', 'sin_investigar', NULL),
(8, 1, 'usuario_tecnico',   'jefatura',    'C3', 'aplica',    NULL, 'alta',  'ampliada', 'con_evidencia',    '2026-12-06'),
(9, 1, 'usuario_tecnico',   'profesional', NULL, 'aplica',    NULL, 'baja',  'estandar', 'en_investigacion', '2026-12-06');
-- E21 (Día 5): consultas previstas de D0 para las celdas críticas
UPDATE celdas_matriz SET consulta_es = '"Las Bambas" jefe de abastecimiento',
                         consulta_en = '"Las Bambas" supply head'                      WHERE codigo_critico = 'C1';
UPDATE celdas_matriz SET consulta_es = '"Las Bambas" comprador materiales',
                         consulta_en = '"Las Bambas" materials buyer'                  WHERE codigo_critico = 'C2';
UPDATE celdas_matriz SET consulta_es = '"Las Bambas" superintendente mantenimiento planta',
                         consulta_en = '"Las Bambas" plant maintenance superintendent' WHERE codigo_critico = 'C3';

-- ---------------------------------------------------------------------
-- Fuentes (6) · 3 oficiales REALES + 3 SIMULADAS (DEMO-)
-- Las páginas oficiales no muestran fecha del dato -> fecha_dato NULL (D0, ambigüedad 2)
-- ---------------------------------------------------------------------
INSERT INTO fuentes (id, codigo, es_simulada, tipo_fuente, titulo, url_o_documento, dominio, autor, seccion, idioma, fecha_consulta, fecha_dato) VALUES
(1, 'FU-001', 0, 'oficial_cliente', 'Conociendo a Las Bambas', 'https://www.lasbambas.com/seccion-acerca-de-las-bambas-conociendo-a-las-bambas', 'lasbambas.com', 'Las Bambas', 'Acerca de', 'es', '2026-12-06', NULL),
(2, 'FU-002', 0, 'oficial_cliente', 'Registro para Proveedores', 'https://www.lasbambas.com/proveedores-registro-de-proveedores', 'lasbambas.com', 'Las Bambas', 'Proveedores', 'es', '2026-12-06', NULL),
(3, 'FU-003', 0, 'oficial_cliente', 'Sobre MMG', 'https://www.lasbambas.com/seccion-acerca-de-las-bambas-sobre-mmg', 'lasbambas.com', 'Las Bambas', 'Acerca de', 'es', '2026-12-06', NULL),
(4, 'DEMO-F-001', 1, 'oficial_cliente', 'Organigrama simulado del área de Supply Chain (representa una publicación oficial del cliente)', 'https://demo-organigrama.example/las-bambas/supply-chain', 'demo-organigrama.example', 'Simulado para el reto', 'Organigrama', 'es', '2026-12-06', '2026-10-01'),
(5, 'DEMO-F-002', 1, 'tercero', 'Nota de prensa sectorial simulada (tercero)', 'https://demo-noticias.example/mineria/abastecimiento-sur', 'demo-noticias.example', 'Simulado para el reto', 'Noticias', 'es', '2026-12-06', '2025-06-15'),
(6, 'DEMO-F-003', 1, 'declaracion_profesional', 'Perfiles profesionales simulados (declaraciones propias)', 'https://demo-perfiles.example/perfiles', 'demo-perfiles.example', 'Simulado para el reto', 'Perfil', 'es', '2026-12-06', '2026-09-20');

-- Fuentes de prueba del Día 4 (Documento 4, §6) · simuladas
INSERT INTO fuentes (id, codigo, es_simulada, tipo_fuente, titulo, url_o_documento, dominio, autor, seccion, idioma, fecha_consulta, fecha_dato) VALUES
(7, 'DEMO-F-A', 1, 'oficial_cliente',         'Texto A · Comunicado simulado de la nueva organización de Cadena de Suministro', 'Documento 4, §6 · Texto A (simulado)', 'demo-comunicados.example', 'Simulado para el reto', 'Comunicado', 'es', '2026-12-07', '2026-08-12'),
(8, 'DEMO-F-B', 1, 'declaracion_profesional', 'Texto B · Perfil profesional simulado',                                    'Documento 4, §6 · Texto B (simulado)', 'demo-perfiles.example',    'Simulado para el reto', 'Perfil',     'es', '2026-12-07', NULL),
(9, 'DEMO-F-C', 1, 'tercero',                 'Texto C · Aviso simulado de portal de empleo',                             'Documento 4, §6 · Texto C (simulado)', 'demo-empleos.example',     'Simulado para el reto', 'Empleo',     'es', '2026-12-07', '2026-11-03');

-- ---------------------------------------------------------------------
-- Cargos (10) · SIMULADOS (DEMO-): las páginas oficiales consultadas no
-- publican títulos de cargos de compras, logística ni mantenimiento.
-- 3 familias × 3 niveles; 2 con título original en inglés; 4 sin titular.
-- ---------------------------------------------------------------------
INSERT INTO cargos (id, codigo, es_simulado, organizacion_id, celda_id, titulo_original, idioma_titulo, titulo_traduccion, familia_principal, familia_secundaria, nivel) VALUES
(1,  'DEMO-C-01', 1, 1, 1, 'Gerente de Cadena de Suministro',          'es', NULL, 'compras_bienes',    NULL, 'gerencia'),
(2,  'DEMO-C-02', 1, 1, 2, 'Superintendente de Abastecimiento',        'es', NULL, 'compras_bienes',    NULL, 'jefatura'),
(3,  'DEMO-C-03', 1, 1, 2, 'Warehouse & Logistics Superintendent',     'en', 'Superintendente de Almacenes y Logística', 'compras_bienes', NULL, 'jefatura'),
(4,  'DEMO-C-04', 1, 1, 3, 'Comprador de Materiales',                  'es', NULL, 'compras_bienes',    NULL, 'profesional'),
(5,  'DEMO-C-05', 1, 1, 3, 'Senior Materials Buyer',                   'en', 'Comprador sénior de materiales', 'compras_bienes', NULL, 'profesional'),
(6,  'DEMO-C-06', 1, 1, 4, 'Gerente de Proyectos de Capital',          'es', NULL, 'procura_proyectos', NULL, 'gerencia'),
(7,  'DEMO-C-07', 1, 1, 5, 'Jefe de Contratos de Proyectos',           'es', NULL, 'procura_proyectos', 'compras_bienes', 'jefatura'),
(8,  'DEMO-C-08', 1, 1, 6, 'Especialista de Procura',                  'es', NULL, 'procura_proyectos', NULL, 'profesional'),
(9,  'DEMO-C-09', 1, 1, 8, 'Superintendente de Mantenimiento Planta',  'es', NULL, 'usuario_tecnico',   NULL, 'jefatura'),
(10, 'DEMO-C-10', 1, 1, 9, 'Planificador de Mantenimiento',            'es', NULL, 'usuario_tecnico',   NULL, 'profesional');

-- ---------------------------------------------------------------------
-- Personas (8) · todas SIMULADAS, nombres evidentemente ficticios
-- ---------------------------------------------------------------------
INSERT INTO personas (id, codigo, nombre_mostrado, es_simulada) VALUES
(1, 'DEMO-P-001', 'Alfa Ficticio Demo',    1),
(2, 'DEMO-P-002', 'Beta Ficticia Demo',    1),
(3, 'DEMO-P-003', 'Gamma Ficticio Demo',   1),
(4, 'DEMO-P-004', 'Delta Ficticia Demo',   1),
(5, 'DEMO-P-005', 'Épsilon Ficticio Demo', 1),
(6, 'DEMO-P-006', 'Zeta Ficticia Demo',    1),
(7, 'DEMO-P-007', 'Eta Ficticio Demo',     1),
(8, 'DEMO-P-008', 'Theta Ficticia Demo',   1);

-- ---------------------------------------------------------------------
-- Vínculos (8) · 6 con cargo, 2 con cargo NULL (personas sin cargo conocido)
-- Cargos sin titular: DEMO-C-06, DEMO-C-07, DEMO-C-08, DEMO-C-10
-- ---------------------------------------------------------------------
INSERT INTO vinculos (id, codigo, persona_id, organizacion_id, cargo_id, fecha_inicio, fecha_fin) VALUES
(1, 'DEMO-V-001', 1, 1, 1,    '2022-03-01', NULL),
(2, 'DEMO-V-002', 2, 1, 2,    '2021-08-15', NULL),
(3, 'DEMO-V-003', 3, 1, 3,    NULL,         NULL),
(4, 'DEMO-V-004', 4, 1, 4,    '2023-01-10', NULL),
(5, 'DEMO-V-005', 5, 1, 5,    NULL,         NULL),
(6, 'DEMO-V-006', 6, 1, 9,    '2020-05-04', NULL),
(7, 'DEMO-V-007', 7, 1, NULL, NULL,         NULL),
(8, 'DEMO-V-008', 8, 1, NULL, NULL,         NULL);

-- ---------------------------------------------------------------------
-- Afirmaciones (25 vigentes + 1 versión histórica)
-- 7 estados de evidencia y 3 de vigencia cubiertos.
-- AF-0001..AF-0006: sobre la organización, con fuente oficial REAL.
-- DEMO-AF-*: sobre registros simulados, con fuente simulada.
-- ---------------------------------------------------------------------
INSERT INTO afirmaciones (id, codigo, fuente_id, sujeto_tipo, sujeto_id, atributo, valor, texto_literal, estado_evidencia, vigencia, validacion_usuario) VALUES
-- Organización (REAL)
(1,  'AF-0001', 1, 'organizacion', 1, 'ubicacion',
     'Distritos de Challhuahuacho, Tambobamba y Coyllurqui (prov. Cotabambas) y Progreso (prov. Grau), región Apurímac',
     'se ubica entre los distritos de Challhuahuacho, Tambobamba y Coyllurqui, provincia de Cotabambas',
     'Confirmado por el cliente', 'Vigencia pendiente', 'sin_validar'),
(2,  'AF-0002', 2, 'organizacion', 1, 'canal_proveedores',
     'Formulario «Registro para Proveedores» en lasbambas.com, con proceso de homologación',
     'llevamos a cabo procesos de homologación de nuestros proveedores',
     'Confirmado por el cliente', 'Vigencia pendiente', 'sin_validar'),
(3,  'AF-0003', 3, 'organizacion', 1, 'operador',
     'MMG, productor de metales base con sede en Melbourne; accionista mayoritario China Minmetals Corporation',
     'Con sede en Melbourne, Australia, MMG es un productor global de metales base de mediana escala',
     'Confirmado por el cliente', 'Vigencia pendiente', 'sin_validar'),
(4,  'AF-0004', 1, 'organizacion', 1, 'yacimientos',
     'Ferrobamba, Chalcobamba y Sulfobamba',
     'Ferrobamba, Chalcobamba y Sulfobamba',
     'Confirmado por el cliente', 'Vigencia pendiente', 'sin_validar'),
(5,  'AF-0005', 2, 'organizacion', 1, 'requisito_registro',
     'El registro de proveedor exige una casilla electrónica genérica, no personal',
     'debe incluir una casilla electrónica genérica y no personal',
     'Confirmado por el cliente', 'Vigencia pendiente', 'sin_validar'),
(6,  'AF-0006', 2, 'organizacion', 1, 'acceso_registro',
     'Pendiente: el formulario pide el RUC del proveedor; el equipo lo revisó y lo atestigua',
     'Razón Social (*) ... RUC',
     'Validado por el usuario', 'Vigencia pendiente', 'validado'),
-- Cargos (SIMULADOS)
(7,  'DEMO-AF-0007', 4, 'cargo', 2, 'funcion',
     'Gestiona el abastecimiento de bienes y materiales de operación',
     'La Superintendencia de Abastecimiento gestiona bienes y materiales de operación',
     'Confirmado por el cliente', 'Vigente con evidencia', 'sin_validar'),
(8,  'DEMO-AF-0008', 4, 'cargo', 2, 'participa_homologacion',
     'Probablemente participa en la homologación de proveedores nuevos',
     'Inferencia a partir del organigrama simulado',
     'Sugerido por PREVERIX', 'Vigencia pendiente', 'sin_validar'),
(9,  'DEMO-AF-0009', 4, 'cargo', 3, 'funcion',
     'Supervisa almacenes y logística de entrada de materiales al sitio',
     'Warehouse & Logistics Superintendent: inbound materials and site warehouses',
     'Confirmado por el cliente', 'Vigente con evidencia', 'sin_validar'),
(10, 'DEMO-AF-0010', 5, 'cargo', 4, 'categoria_que_compra',
     'Materiales de mantenimiento: rejillas y estructuras metálicas',
     'el comprador de materiales atiende rejillas y estructuras',
     'Reportado por tercero', 'Vigente con evidencia', 'sin_validar'),
(11, 'DEMO-AF-0011', 5, 'cargo', 4, 'interes_frp',
     'Podría evaluar rejillas de FRP como alternativa a las metálicas',
     'Inferencia a partir de la nota sectorial simulada',
     'Sugerido por PREVERIX', 'Vigencia pendiente', 'sin_validar'),
(12, 'DEMO-AF-0012', 4, 'cargo', 5, 'funcion',
     'Compra materiales a granel para el mantenimiento de planta',
     'Senior Materials Buyer: bulk materials for plant maintenance',
     'Corroborado por fuentes independientes', 'Vigente con evidencia', 'sin_validar'),
(13, 'DEMO-AF-0013', 4, 'cargo', 9, 'funcion',
     'Define especificaciones de plataformas en planta',
     'El Superintendente de Mantenimiento Planta define especificaciones de plataformas',
     'Confirmado por el cliente', 'Vigente con evidencia', 'sin_validar'),
(14, 'DEMO-AF-0014', 5, 'cargo', 1, 'reporta_a',
     'Reportaba a la Vicepresidencia de Operaciones (estructura anterior)',
     'la gerencia de cadena de suministro reportaba a operaciones',
     'Reportado por tercero', 'Histórico', 'sin_validar'),
(15, 'DEMO-AF-0015', 4, 'cargo', 7, 'funcion',
     'Administra contratos de proyectos de capital (otra fuente lo ubica en compras)',
     'Jefe de Contratos de Proyectos',
     'Pendiente o en conflicto', 'Vigencia pendiente', 'sin_validar'),
(16, 'DEMO-AF-0016', 5, 'cargo', 6, 'existe_en_estructura',
     'Existe una Gerencia de Proyectos de Capital',
     'la gerencia de proyectos de capital de la minera',
     'Reportado por tercero', 'Vigencia pendiente', 'sin_validar'),
(17, 'DEMO-AF-0017', 4, 'cargo', 10, 'funcion',
     'Planifica paradas de planta y repuestos',
     'Planificador de Mantenimiento: paradas de planta y repuestos',
     'Confirmado por el cliente', 'Vigente con evidencia', 'sin_validar'),
(18, 'DEMO-AF-0018', 4, 'cargo', 8, 'funcion',
     'Probablemente gestiona la procura de equipos para proyectos',
     'Inferencia a partir del organigrama simulado',
     'Sugerido por PREVERIX', 'Vigencia pendiente', 'sin_validar'),
-- Personas (SIMULADAS)
(19, 'DEMO-AF-0019', 6, 'persona', 1, 'area',
     'Cadena de suministro', 'Trabajo en cadena de suministro',
     'Declarado por el profesional', 'Vigente con evidencia', 'sin_validar'),
(20, 'DEMO-AF-0020', 6, 'persona', 2, 'experiencia',
     '8 años en abastecimiento minero', 'Ocho años en abastecimiento minero',
     'Declarado por el profesional', 'Vigente con evidencia', 'sin_validar'),
(21, 'DEMO-AF-0021', 6, 'persona', 3, 'idioma',
     'Inglés avanzado', 'Inglés avanzado',
     'Declarado por el profesional', 'Vigente con evidencia', 'sin_validar'),
(22, 'DEMO-AF-0022', 5, 'persona', 4, 'area',
     'Compras de materiales', 'responsable de compras de materiales',
     'Corroborado por fuentes independientes', 'Vigente con evidencia', 'sin_validar'),
(23, 'DEMO-AF-0023', 5, 'persona', 5, 'area',
     'Contratos (otra fuente lo ubica en compras)', 'del área de contratos',
     'Pendiente o en conflicto', 'Vigencia pendiente', 'sin_validar'),
(24, 'DEMO-AF-0024', 6, 'persona', 7, 'area',
     'Mantenimiento', 'Área de mantenimiento',
     'Validado por el usuario', 'Vigencia pendiente', 'validado'),
(25, 'DEMO-AF-0025', 5, 'persona', 8, 'interes',
     'Probablemente vinculada a proyectos de capital', 'Inferencia a partir de la nota sectorial simulada',
     'Sugerido por PREVERIX', 'Vigencia pendiente', 'sin_validar');

-- Afirmación con dos versiones (INV-6): se inserta la versión 2 y la 1 pasa a histórico.
INSERT INTO afirmaciones (id, codigo, fuente_id, sujeto_tipo, sujeto_id, atributo, valor, texto_literal, estado_evidencia, vigencia, version, version_anterior_id) VALUES
(26, 'DEMO-AF-0013', 4, 'cargo', 9, 'funcion',
     'Define especificaciones técnicas de rejillas y plataformas en planta',
     'El Superintendente de Mantenimiento Planta define especificaciones técnicas de rejillas y plataformas',
     'Confirmado por el cliente', 'Vigente con evidencia', 2, 13);
UPDATE afirmaciones SET es_historico = 1, vigencia = 'Histórico' WHERE id = 13;

-- ---------------------------------------------------------------------
-- Acciones (6) · hitos del plan R01, todos «pendiente»
-- ---------------------------------------------------------------------
INSERT INTO acciones (expediente_id, paso, hito, descripcion, cargo_id, afirmacion_id, canal, pertinencia, confianza, responsable, fecha, estado) VALUES
(1, 1, 'registro',     'Completar el «Registro para Proveedores» en lasbambas.com',               NULL, 2, 'Registro para Proveedores (lasbambas.com)', 'alta',  'alta',  'Persona de ventas del proveedor', '2026-12-10', 'pendiente'),
(1, 2, 'categoria',    'Declarar el giro y el producto FRP/PRFV (rejillas, plataformas, tuberías)', NULL, 2, 'Registro para Proveedores (lasbambas.com)', 'alta',  'media', 'Persona de ventas del proveedor', '2026-12-10', 'pendiente'),
(1, 3, 'interlocutor', 'Identificar al representante de contratación por la vía formal',          NULL, 2, 'Página de Proveedores (lasbambas.com)',     'alta',  'baja',  'Persona de ventas del proveedor', '2026-12-17', 'pendiente'),
(1, 4, 'presentacion', 'Presentar la línea FRP por el canal formal de proveedores',               NULL, 2, 'Registro para Proveedores (lasbambas.com)', 'media', 'baja',  'Persona de ventas del proveedor', '2027-01-08', 'pendiente'),
(1, 5, 'evaluacion',   'Atender el proceso de homologación del proveedor',                        NULL, 2, 'Homologación de proveedores',               'alta',  'media', 'Persona de ventas del proveedor', '2027-01-22', 'pendiente'),
(1, 6, 'solicitud_cotizacion', 'Recibir la primera solicitud de cotización (RFQ) por la vía formal', NULL, 2, 'Vía formal de Las Bambas',               'alta',  'baja',  'Persona de ventas del proveedor', '2027-02-15', 'pendiente');
