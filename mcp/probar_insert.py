"""
Prueba E5 (segunda parte): intenta un INSERT con el usuario del servidor MCP.
Resultado esperado: MySQL lo rechaza por permisos (error 1142, INSERT command denied).

Uso: python mcp/probar_insert.py
"""
from pathlib import Path
import os

import sys

import pymysql
from dotenv import load_dotenv

load_dotenv(Path(__file__).with_name(".env"))
sys.stdout.reconfigure(encoding="utf-8")

usuario = os.getenv("MCP_DB_USER", "preverix_mcp")
print(f"Conectando a la base como «{usuario}» (el usuario del servidor MCP)...")
con = pymysql.connect(host=os.getenv("MCP_DB_HOST", "127.0.0.1"), port=int(os.getenv("MCP_DB_PORT", "3306")),
                      user=usuario, password=os.getenv("MCP_DB_PASS", ""),
                      database=os.getenv("MCP_DB_NAME", "preverix"), charset="utf8mb4")
sql = ("INSERT INTO personas (codigo, nombre_mostrado, es_simulada) "
       "VALUES ('DEMO-P-999', 'DEMO Intento desde MCP', 1)")
print("Ejecutando:", sql)
try:
    with con.cursor() as cur:
        cur.execute(sql)
    con.commit()
    print("RESULTADO: el INSERT se ejecutó. ¡El usuario tiene permisos de escritura! (no debería pasar)")
except pymysql.err.OperationalError as ex:
    print(f"RESULTADO: INSERT rechazado por la base -> error {ex.args[0]}: {ex.args[1]}")
finally:
    con.close()
