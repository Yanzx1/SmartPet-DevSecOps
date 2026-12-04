# Laboratorio 2 – Auditoría de SmartPet / PetBot

Versión original 2.2.0, corregida 2.3.0. PHP 7.4+ (verificado aquí con PHP 8.4.24), Python 3 y Node.js (verificado con Node 22). No requiere Composer ni npm. El linter es PHP -l y node --check, complementados por nueve reglas estáticas específicas del proyecto; no equivalen a un escaneo exhaustivo. El evaluador personalizado comprueba las respuestas de PetBot con cinco criterios binarios y fixtures; no es Promptfoo ni Ragas. El modo real evalúa el agente completo con WordPress, Ollama y catálogo, sin simular, pero no verifica el widget ni la capa AJAX.

## Instalación y ejecución en Windows (CMD)
1. Respalda `C:\xampp\htdocs\wordpress\wp-content\plugins\smartpet-petbot`. No desactives la copia original hasta obtener la línea base si quieres repetirla en tu entorno.
2. En WordPress, Plugins > Añadir nuevo > Subir plugin, selecciona `smartpet-petbot-2.3.0.zip`; reemplaza la versión existente y activa. También puedes copiar la carpeta `smartpet-petbot` completa al directorio de plugins. Conserva la configuración previa; no modifiques WordPress, Angular ni las bases de datos.
3. Instala Python 3 y Node.js si no están disponibles; verifica `python --version`, `node --version`, `C:\xampp\php\php.exe -v`.
4. Abre CMD:

```bat
cd /d C:\xampp\htdocs\wordpress\wp-content\plugins\smartpet-petbot
python auditoria\pipeline.py --php C:\xampp\php\php.exe
```

Se guardan `auditoria\resultados\php-lint.txt`, `js-lint.txt`, `estatico.txt`, `pruebas.txt`, `regresion.txt`, `evaluacion-ia.txt` y `estado.json`. Un fallo devuelve código 1 (la versión original tiene fallos nuevos esperados). Los logs contienen datos sintéticos.

## Repetir la comparación
Descomprime `SmartPet_LAB2_Entrega.zip` en una carpeta independiente (por ejemplo `C:\SmartPet_LAB2`). Dentro se encuentran `baseline` (2.2.0 intacta) y `smartpet-petbot` (2.3.0). Desde esa carpeta ejecuta:

```bat
python smartpet-petbot\auditoria\pipeline.py --target baseline --out resultados_antes --php C:\xampp\php\php.exe
python smartpet-petbot\auditoria\pipeline.py --out resultados_despues --php C:\xampp\php\php.exe
```

## Evaluación real
Inicia Apache y MySQL en XAMPP y Ollama. Confirma que la tienda y `http://localhost/smart-pet-store-api/products/list.php` funcionan. `ollama list` debe incluir `qwen3:4b-instruct` (usa `ollama serve` solo si no está activo). Instala y activa 2.3.0 en WordPress antes de ejecutar:

```bat
cd /d C:\xampp\htdocs\wordpress\wp-content\plugins\smartpet-petbot
python auditoria\pipeline.py --php C:\xampp\php\php.exe --real
```

Si el WordPress está en otra ruta añade `--wp-load C:\ruta\wordpress\wp-load.php`. En modo real las cuatro consultas se repiten dos veces. El archivo `auditoria\resultados\evaluacion-real.txt` incluye cada respuesta, puntuación, origen de la herramienta y resultado. Si el catálogo cambia entre repeticiones, repetir con inventario estable. Si aparece `local_fallback`, la lógica local funcionó pero esa respuesta no demuestra uso del LLM. El pipeline exige al menos una respuesta de origen llm y los cuatro casos aprobados. El modo real no se ejecutó aquí porque el entorno local de XAMPP y Ollama no está disponible. Captura también el widget en el navegador para evidenciar la integración AJAX. Nunca incluyas claves reales.

## Evidencias
E01: versión 2.3.0 activa y widget. E02: resultados_antes/estatico.txt y php-lint.txt. E03: resultados_antes/regresion.txt. E04: diff entre baseline y versión nueva. E05: pipeline final y resultados_despues/pruebas.txt. E06: resultados_despues/evaluacion-ia.txt. E07: evaluación-real.txt y Ollama activo. E08: comparación en el widget de precio/stock y rechazo de manipulación. Las evidencias E07/E08 requieren la instalación local.

Limitaciones: no es auditoría integral de WordPress/Angular ni de la API externa; las reglas de cupones siguen sujetas a sincronización con el carrito; el límite AJAX de transients no es atómico, y el enmascaramiento de PII es parcial. Mantener estos riesgos en seguimiento.
