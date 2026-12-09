# Política de seguridad

## Cómo reportar una vulnerabilidad

Usa el formulario privado del repositorio en GitHub. Entra en **Security and quality** y selecciona **Report a vulnerability**. El formulario está disponible cuando el repositorio tiene activada la opción de reportes privados. [Guía de GitHub para reportar en privado](https://docs.github.com/en/code-security/how-tos/report-and-fix-vulnerabilities/report-privately).

Incluye esta información en el reporte:

- El commit o versión afectada y el entorno donde observaste el problema.
- El componente o ruta afectada y el rol que tenía la cuenta de prueba.
- El comportamiento observado, el esperado y el impacto potencial.
- Pasos para reproducirlo en una instalación propia con datos ficticios. Si adjuntas evidencia, oculta credenciales, tokens y datos personales.

Mantén los detalles técnicos en el canal privado mientras se revisa el reporte. Si el botón no está disponible, solicita un canal privado mediante un issue sin incluir detalles de la vulnerabilidad.

## Alcance y seguimiento

La revisión se centra en el código de la rama principal y en la configuración de la demo oficial una vez publicada. Prueba primero en una instalación local. Evita modificar el despliegue público, interrumpir el servicio o acceder a datos ajenos.

El seguimiento se hará en el reporte privado. Si corresponde publicar un aviso, se coordinará la divulgación una vez disponible la corrección.

El modelo de amenazas, la checklist ASVS y los write-ups públicos están en [`docs/security/`](docs/security/README.md). El laboratorio de las ramas `security/lab-vulnerable` y `security/lab-fixed` reproduce fallos conocidos con datos ficticios; no es un entorno real y no debe habilitarse en producción.
