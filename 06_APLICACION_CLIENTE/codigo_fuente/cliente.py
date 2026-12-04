#!/usr/bin/env python3
"""MOTORED 360 – Cliente de consola.

Consume la API REST con requests, el servicio SOAP con zeep y la fachada de
integración. El token se guarda en memoria y se reenvía en cada petición.

Uso:
    python cliente.py
"""

from __future__ import annotations

import getpass
import json
import sys
from datetime import date, datetime
from decimal import Decimal
from pathlib import Path

try:
    from servicios import ErrorServicio, Servicios
except ImportError:
    print("Faltan dependencias. Ejecute: pip install -r requirements.txt")
    raise SystemExit(1)

BASE_POR_DEFECTO = "http://localhost/motored360"


# --------------------------------------------------------------------- utilidades


def cargar_configuracion() -> dict:
    ruta = Path(__file__).resolve().parent.parent / "configuracion" / "configuracion.json"

    if not ruta.is_file():
        return {"base": BASE_POR_DEFECTO, "tiempo_espera": 15}

    with ruta.open(encoding="utf-8") as archivo:
        datos = json.load(archivo)

    return {
        "base": str(datos.get("base", BASE_POR_DEFECTO)),
        "tiempo_espera": int(datos.get("tiempo_espera", 15)),
    }


def formatear(valor) -> str:
    if isinstance(valor, bool):
        return "Sí" if valor else "No"
    if isinstance(valor, datetime):
        return valor.strftime("%Y-%m-%d %H:%M:%S")
    if isinstance(valor, date):
        return valor.isoformat()
    if isinstance(valor, Decimal):
        return f"{valor:.2f}"
    if valor is None:
        return "(vacío)"

    return str(valor)


def imprimir(datos, sangria: int = 0) -> None:
    espacio = "  " * sangria

    if isinstance(datos, dict):
        if not datos:
            print(f"{espacio}(sin datos)")
        for clave, valor in datos.items():
            if isinstance(valor, (dict, list)):
                print(f"{espacio}{clave}:")
                imprimir(valor, sangria + 1)
            else:
                print(f"{espacio}{clave}: {formatear(valor)}")
    elif isinstance(datos, list):
        if not datos:
            print(f"{espacio}(sin resultados)")
        for indice, elemento in enumerate(datos, 1):
            print(f"{espacio}[{indice}]")
            imprimir(elemento, sangria + 1)
    else:
        print(f"{espacio}{formatear(datos)}")


def pedir_entero(texto: str) -> int:
    valor = input(texto).strip()

    try:
        return int(valor)
    except ValueError as error:
        raise ErrorServicio("Se esperaba un número entero.") from error


def pedir_decimal(texto: str) -> float:
    valor = input(texto).strip()

    try:
        return float(valor)
    except ValueError as error:
        raise ErrorServicio("Se esperaba un número.") from error


def pedir_texto(texto: str, obligatorio: bool = True) -> str:
    valor = input(texto).strip()

    if obligatorio and valor == "":
        raise ErrorServicio("El valor no puede quedar vacío.")

    return valor


def pedir_contrasena(texto: str) -> str:
    try:
        return getpass.getpass(texto)
    except Exception:
        return input(texto)


# ---------------------------------------------------------------------- acciones


def op_iniciar_sesion(s: Servicios) -> None:
    usuario = pedir_texto("Usuario: ")
    contrasena = pedir_contrasena("Contraseña: ")

    datos = s.iniciar_sesion(usuario, contrasena)
    print(f"\nSesión iniciada como {datos.get('usuario')} ({datos.get('rol')}).")


def op_cerrar_sesion(s: Servicios) -> None:
    s.cerrar_sesion()
    print("\nSesión cerrada.")


def op_listar_motos(s: Servicios) -> None:
    imprimir(s.rest("GET", "/motos"))


def op_disponibilidad(s: Servicios) -> None:
    moto = pedir_entero("Id de la moto: ")
    imprimir(s.rest("GET", f"/motos/{moto}/disponibilidad"))


def op_listar_clientes(s: Servicios) -> None:
    imprimir(s.rest("GET", "/clientes"))


def op_historial_cliente(s: Servicios) -> None:
    cliente = pedir_entero("Id del cliente: ")
    imprimir(s.rest("GET", f"/clientes/{cliente}/ventas"))


def op_crear_cliente(s: Servicios) -> None:
    datos = {
        "documento": pedir_texto("Documento: "),
        "nombre": pedir_texto("Nombre: "),
        "telefono": pedir_texto("Teléfono: "),
        "correo": pedir_texto("Correo: "),
    }

    imprimir(s.rest("POST", "/clientes", datos))


def op_crear_moto(s: Servicios) -> None:
    datos = {
        "marca": pedir_texto("Marca: "),
        "modelo": pedir_texto("Modelo: "),
        "anio": pedir_entero("Año: "),
        "cilindraje": pedir_entero("Cilindraje: "),
        "precio": pedir_decimal("Precio: "),
        "stock": pedir_entero("Stock: "),
    }

    imprimir(s.rest("POST", "/motos", datos))


def op_registrar_venta(s: Servicios) -> None:
    imprimir(
        s.soap(
            "registrarVenta",
            clienteId=pedir_entero("Id del cliente: "),
            motoId=pedir_entero("Id de la moto: "),
            cantidad=pedir_entero("Cantidad: "),
        )
    )


def op_confirmar_venta(s: Servicios) -> None:
    imprimir(s.soap("confirmarVenta", ventaId=pedir_entero("Id de la venta: ")))


def op_cancelar_venta(s: Servicios) -> None:
    imprimir(s.soap("cancelarVenta", ventaId=pedir_entero("Id de la venta: ")))


def op_consultar_venta(s: Servicios) -> None:
    imprimir(s.soap("consultarVenta", ventaId=pedir_entero("Id de la venta: ")))


def op_registrar_cita(s: Servicios) -> None:
    imprimir(
        s.soap(
            "registrarCita",
            motoId=pedir_entero("Id de la moto: "),
            tipoServicio=pedir_texto("Tipo de servicio: "),
            fechaCita=pedir_texto("Fecha (AAAA-MM-DDTHH:MM:SS): "),
            observaciones=pedir_texto("Observaciones (opcional): ", obligatorio=False),
        )
    )


def op_actualizar_cita(s: Servicios) -> None:
    imprimir(
        s.soap(
            "actualizarEstadoCita",
            citaId=pedir_entero("Id de la cita: "),
            estado=pedir_texto("Estado (Programada, Finalizada o Cancelada): "),
        )
    )


def op_historial_moto(s: Servicios) -> None:
    imprimir(s.soap("consultarHistorialMoto", motoId=pedir_entero("Id de la moto: ")))


def op_venta_completa(s: Servicios) -> None:
    datos = {
        "clienteId": pedir_entero("Id del cliente: "),
        "motoId": pedir_entero("Id de la moto: "),
        "cantidad": pedir_entero("Cantidad: "),
    }

    imprimir(s.fachada("POST", "/venta-completa", datos))


def op_venta_fachada(s: Servicios) -> None:
    imprimir(s.fachada("GET", f"/ventas/{pedir_entero('Id de la venta: ')}"))


def op_mantenimientos_fachada(s: Servicios) -> None:
    moto = pedir_entero("Id de la moto: ")
    imprimir(s.fachada("GET", f"/motos/{moto}/mantenimientos"))


# ------------------------------------------------------------------------- menú

MENU = [
    (
        "Sesión",
        [
            ("1", "Iniciar sesión", op_iniciar_sesion),
            ("2", "Cerrar sesión", op_cerrar_sesion),
        ],
    ),
    (
        "REST",
        [
            ("3", "Listar motos", op_listar_motos),
            ("4", "Ver disponibilidad de una moto", op_disponibilidad),
            ("5", "Listar clientes", op_listar_clientes),
            ("6", "Historial de compras de un cliente", op_historial_cliente),
            ("7", "Crear cliente", op_crear_cliente),
            ("8", "Crear moto", op_crear_moto),
        ],
    ),
    (
        "SOAP (zeep)",
        [
            ("9", "Registrar venta", op_registrar_venta),
            ("10", "Confirmar venta", op_confirmar_venta),
            ("11", "Cancelar venta", op_cancelar_venta),
            ("12", "Consultar venta", op_consultar_venta),
            ("13", "Registrar cita de mantenimiento", op_registrar_cita),
            ("14", "Actualizar estado de una cita", op_actualizar_cita),
            ("15", "Historial de mantenimiento de una moto", op_historial_moto),
        ],
    ),
    (
        "Fachada",
        [
            ("16", "Venta completa", op_venta_completa),
            ("17", "Consultar venta por la fachada", op_venta_fachada),
            ("18", "Mantenimientos por la fachada", op_mantenimientos_fachada),
        ],
    ),
]

ACCIONES = {
    clave: (descripcion, accion)
    for _, opciones in MENU
    for clave, descripcion, accion in opciones
}


def mostrar_menu() -> None:
    print()

    for titulo, opciones in MENU:
        print(f"--- {titulo} ---")
        for clave, descripcion, _ in opciones:
            print(f"{clave:>3}. {descripcion}")
        print()

    print("  0. Salir")


def main() -> int:
    configuracion = cargar_configuracion()
    servicios = Servicios(configuracion["base"], configuracion["tiempo_espera"])

    print("MOTORED 360 – Cliente de consola")
    print(f"Servicios en {servicios.base}")

    while True:
        if servicios.token is None:
            print("\nSesión: sin iniciar")
        else:
            print(f"\nSesión: {servicios.usuario} ({servicios.rol})")

        mostrar_menu()

        try:
            opcion = input("\nOpción: ").strip()
        except (EOFError, KeyboardInterrupt):
            print("\nHasta luego.")
            return 0

        if opcion == "0":
            print("Hasta luego.")
            return 0

        if opcion not in ACCIONES:
            print("\nOpción no válida.")
            continue

        descripcion, accion = ACCIONES[opcion]

        if servicios.token is None and opcion not in {"1"}:
            print("\nInicie sesión primero (opción 1).")
            continue

        print(f"\n== {descripcion} ==")

        try:
            accion(servicios)
        except ErrorServicio as error:
            sufijo = f" (HTTP {error.codigo})" if error.codigo else ""
            print(f"\nError: {error}{sufijo}")
        except (EOFError, KeyboardInterrupt):
            print("\nHasta luego.")
            return 0
        except Exception as error:  # noqa: BLE001 - el menú no debe caerse
            print(f"\nError inesperado: {error}")


if __name__ == "__main__":
    raise SystemExit(main())
