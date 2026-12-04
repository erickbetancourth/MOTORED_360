"""Acceso del cliente de consola a REST, SOAP y la fachada.

Todo el estado de la sesión (token y rol) vive aquí. Los errores de los
servicios se convierten en ErrorServicio para que el menú los muestre como
mensajes legibles.
"""

from __future__ import annotations

from zeep import Client
from zeep.exceptions import Error as ErrorZeep
from zeep.exceptions import Fault
from zeep.helpers import serialize_object
from zeep.transports import Transport

import requests


class ErrorServicio(Exception):
    """Error legible de un servicio, con su código HTTP si lo hay."""

    def __init__(self, mensaje: str, codigo: int | None = None) -> None:
        super().__init__(mensaje)
        self.codigo = codigo


class Servicios:
    """Cliente HTTP para REST, SOAP (zeep) y la fachada."""

    def __init__(self, base: str, tiempo_espera: int = 15) -> None:
        self.base = base.rstrip("/")
        self.tiempo = tiempo_espera
        self.sesion = requests.Session()
        self.token: str | None = None
        self.usuario: str | None = None
        self.rol: str | None = None
        self._soap = None

    # ------------------------------------------------------------------ sesión

    def iniciar_sesion(self, usuario: str, contrasena: str) -> dict:
        datos = self._peticion(
            "POST",
            "/api/auth/login",
            {"usuario": usuario, "contrasena": contrasena},
        )

        self.token = str(datos["token"])
        self.usuario = str(datos.get("usuario", usuario))
        self.rol = str(datos.get("rol", ""))
        self.sesion.headers["Authorization"] = "Bearer " + self.token

        return datos

    def cerrar_sesion(self) -> None:
        self.token = None
        self.usuario = None
        self.rol = None
        self.sesion.headers.pop("Authorization", None)
        self._soap = None

    # --------------------------------------------------------------- REST/fachada

    def rest(self, metodo: str, ruta: str, datos: dict | None = None):
        return self._peticion(metodo, "/api" + ruta, datos)

    def fachada(self, metodo: str, ruta: str, datos: dict | None = None):
        return self._peticion(metodo, "/integracion" + ruta, datos)

    # -------------------------------------------------------------------- SOAP

    def soap(self, operacion: str, **parametros):
        servicio = self._servicio_soap()

        try:
            resultado = getattr(servicio, operacion)(**parametros)
        except Fault as error:
            mensaje = (error.message or "").strip() or str(error)
            raise ErrorServicio(mensaje, self._codigo_fault(error)) from error
        except requests.RequestException as error:
            raise ErrorServicio("No se pudo contactar el servicio SOAP.") from error
        except ErrorZeep as error:
            raise ErrorServicio(f"Error de zeep: {error}") from error

        return serialize_object(resultado)

    # ------------------------------------------------------------------ interno

    def _peticion(self, metodo: str, ruta: str, datos: dict | None = None):
        url = self.base + ruta

        try:
            respuesta = self.sesion.request(metodo, url, json=datos, timeout=self.tiempo)
        except requests.RequestException as error:
            raise ErrorServicio(f"No se pudo contactar {url}.") from error

        if respuesta.status_code >= 400:
            mensaje = "Error del servicio."

            try:
                cuerpo = respuesta.json()
            except ValueError:
                cuerpo = None

            if isinstance(cuerpo, dict) and cuerpo.get("error"):
                mensaje = str(cuerpo["error"])

            raise ErrorServicio(mensaje, respuesta.status_code)

        if respuesta.status_code == 204:
            return {}

        try:
            return respuesta.json()
        except ValueError as error:
            raise ErrorServicio("El servicio devolvió una respuesta no válida.") from error

    def _servicio_soap(self):
        if self._soap is not None:
            return self._soap

        if self.token is None:
            raise ErrorServicio("Inicie sesión antes de usar SOAP.")

        try:
            cliente = Client(
                wsdl=self.base + "/soap/?wsdl",
                transport=Transport(session=self.sesion, timeout=self.tiempo),
            )

            # El WSDL publica localhost/motored360; se usa la base configurada.
            self._soap = cliente.create_service(
                "{http://motored360.local/soap}Motored360Binding",
                self.base + "/soap/",
            )
        except Exception as error:
            raise ErrorServicio(f"No se pudo cargar el WSDL: {error}") from error

        return self._soap

    @staticmethod
    def _codigo_fault(error: Fault) -> int:
        codigo = error.code or ""

        if ":" in codigo:
            codigo = codigo.rsplit(":", 1)[1]

        return {
            "Client.Autenticacion": 401,
            "Client.Autorizacion": 403,
            "Client.NoEncontrado": 404,
            "Client.Validacion": 409,
            "Server.Interno": 500,
        }.get(codigo, 500)
