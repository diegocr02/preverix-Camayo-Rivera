# Servidor MCP de PREVERIX (solo lectura)

Expone la base de evidencias a los agentes (Día 5). Solo lee: se conecta con el usuario `preverix_mcp`, que tiene
permiso de **SELECT únicamente**, y solo ejecuta consultas SELECT fijas con parámetros.

## Herramientas

| Herramienta | Recibe | Devuelve |
|---|---|---|
| `buscar_cargos` | `familia` (compras_bienes · procura_proyectos · usuario_tecnico; acepta también «compras», «contratos», «procura», «mantenimiento»), `nivel` (gerencia · jefatura · profesional), `solo_sin_titular` (true/false) | Cargos con título original, idioma, traducción, familia, nivel, titulares y sus estados de evidencia y vigencias |
| `ver_afirmaciones` | `codigo` de un cargo (`DEMO-C-..`) o de una persona (`DEMO-P-..`) | Sus afirmaciones con estado, vigencia, versión, fuente (código, título, enlace, tipo), fecha del dato y fecha de consulta |

«Contratos» se busca en **Procura de proyectos**, la familia que incluye contratos en la matriz del D0 (sección F).

## Instalación

1. Dependencias de Python (ya incluidas en el equipo del curso):
   ```
   pip install "mcp>=1.2" pymysql python-dotenv
   ```
2. Usuario de solo lectura: abre `database/usuario_mcp.sql`, cambia `CAMBIA_ESTA_CLAVE` por una clave propia y ejecútalo
   como root (phpMyAdmin → SQL, o consola):
   ```
   C:\xampp\mysql\bin\mysql.exe -u root < database\usuario_mcp.sql
   ```
3. Copia `mcp/.env.example` como `mcp/.env` y pon la misma clave en `MCP_DB_PASS`. `mcp/.env` **no se sube** al repositorio.
4. Comprueba el permiso: `SHOW GRANTS FOR 'preverix_mcp'@'localhost';` debe mostrar solo `USAGE` y `SELECT ON preverix.*`.

## Cliente: Visual Studio Code

El repositorio trae `.vscode/mcp.json` (sin secretos):

```json
{
  "servers": {
    "preverix": { "type": "stdio", "command": "python", "args": ["${workspaceFolder}/mcp/servidor.py"] }
  }
}
```

1. Abre la carpeta del repositorio en Visual Studio Code.
2. Abre `.vscode/mcp.json` y pulsa **Start** sobre el servidor `preverix` (o `Ctrl+Shift+P` → *MCP: List Servers* → preverix → Start).
3. Abre el chat (`Ctrl+Alt+I`), elige el modo **Agent** y comprueba en el icono de herramientas que aparezcan
   `buscar_cargos` y `ver_afirmaciones`.
4. Pregunta, por ejemplo: *«¿Qué cargos de la familia contratos no tienen titular?»*. El chat muestra la llamada a
   `buscar_cargos` (con `familia: contratos`, `solo_sin_titular: true`) y su respuesta.

## Prueba E5 · INSERT rechazado

```
python mcp/probar_insert.py
```

Se conecta como `preverix_mcp` e intenta un `INSERT`. Resultado esperado:
`INSERT command denied to user 'preverix_mcp'@'localhost'` (error 1142).

También puede probarse en la consola de MySQL con ese usuario:

```
C:\xampp\mysql\bin\mysql.exe -u preverix_mcp -p preverix -e "INSERT INTO personas (codigo, nombre_mostrado) VALUES ('DEMO-P-999','DEMO Intento')"
```
