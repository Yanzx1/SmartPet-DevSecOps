# SmartPet | LAB-TE2-03
## Ruta A: módulo de consulta del catálogo de PetBot
Repositorio de trabajo inicial. El servicio PHP reutiliza las funciones spb_search, spb_terms, spb_matches_species y spb_clean_language de PetBot 2.3.0; contiene cuatro productos sintéticos en JSON (no MySQL real). No ejecuta Ollama ni sustituye el widget. PHP CLI es suficiente para el laboratorio local, no se propone como servidor público de producción.

## 0. Preparar Windows
Instalar/activar WSL2, Docker Desktop, Podman, kind, kubectl, Git y Python. Comprobar versiones en terminal. En Windows 10 revisar soporte y virtualización antes de instalar; Docker y Podman pueden requerir reinicio. Ejecutar los comandos que siguen en Git Bash, desde la raíz extraída, no CMD. Usar Docker Desktop en modo Linux. No levantar Docker y Podman en el mismo puerto simultáneamente. Cerrar Ollama si no se usa y faltan recursos.

## 1. Inventario y secretos
Añadir el código fuente propio restante a sistema/ según sistema/LEEME.md. Revisar archivos y reemplazar secretos. Fijar imágenes (verificar etiquetas y repositorios oficiales; no usar Trivy 0.69.4/5/6):
```bash
bash scripts/fijar-imagenes.sh
bash scripts/controles.sh previo
```
Si hay hallazgos, corregir y volver a escanear. No publicar hasta completar la revisión. El lock se genera localmente, no contiene credenciales; no está incluido porque aquí no hay Docker. Los SHA de las acciones deben contrastarse con sus releases oficiales (`git ls-remote --tags https://github.com/actions/checkout v4.2.2 'v4.2.2^{}'`; igual para actions/upload-artifact v4.6.2). Crear repositorio personal privado y configurar acceso del docente. `git init -b main`, `git add .`, `git status`, revisar y `git commit -m 'base: SmartPet DevSecOps'` solo tras limpiar secretos. Crear remoto y push con los pasos de GitHub. No inventar commits de integrantes.

## 2–3. API, Docker Compose y Podman
Desde raíz, Git Bash:
```bash
export API_KEY=$(openssl rand -hex 24)
printf 'API_KEY=%s\n' "$API_KEY" > servicio/.env
docker compose -f servicio/docker-compose.yml up --build -d
bash scripts/humo.sh
docker compose -f servicio/docker-compose.yml logs api
docker compose -f servicio/docker-compose.yml down
```
Podman: si no hay máquina, `podman machine init`; después `podman machine start` (solo si está detenida). Comprobar:
```bash
podman --version
podman info
podman build -t sistema-api:podman-1.0 servicio
podman images
podman run -d --name sistema-api-podman -p 127.0.0.1:8000:8000 --read-only --tmpfs /tmp --cap-drop ALL --security-opt no-new-privileges -e API_KEY sistema-api:podman-1.0
bash scripts/humo.sh
podman logs sistema-api-podman
podman inspect --format '{{.Config.User}}' sistema-api-podman
podman info --format '{{.Host.Security.Rootless}}'
podman stop sistema-api-podman
podman rm sistema-api-podman
```
No mostrar inspect completo sin ocultar Config.Env. Capturar las salidas; comparar construcción, ejecución, rootless, red/puertos, logs/inspect, Compose y carga kind. Compose con Podman es opcional. 200 salud, 401 sin clave, 200 con clave. `hash_equals` es la alternativa PHP a compare_digest. /metrics queda local para laboratorio; producción exige red restringida y autenticación.

## 4–8. GitHub Actions y pruebas controladas
Crear API_KEY_CI en Settings > Secrets and variables > Actions. El workflow usa dos jobs y los digest locales generados, no ejecutar sin lock. No activar pull_request_target ni dar secretos a PR. Confirmar una ejecución verde; corregir hallazgos reales sin desactivar escáneres. Cada prueba en rama distinta, abrir PR y cerrar sin merge tras capturar fallo; regresar a main, eliminar rama de prueba y conservar evidencia. Ejemplos: (1) fichero prueba.txt con token GitHub falso generado mediante `printf 'github_token = ghp_%s\n' "$(openssl rand -hex 18)" > prueba.txt`, (2) quitar USER del Dockerfile y cambiar FROM a php:latest; (3) fichero temporal servicio/requirements.txt con requests==2.19.1 (solo manifiesto, nunca instalar); verificar si Trivy detecta vulnerabilidad y si no, elegir hallazgo confirmado por su base vigente. Probar también la regla propia cambiando automountServiceAccountToken a true. Restaurar y demostrar verde. Cada integrante debe hacer commits propios.

SBOM: bajar artefacto `sbom`, contar componentes con `python -c "import json;print(len(json.load(open('sbom.cdx.json')).get('components',[])))"`. Reescanearlo usando el digest de Trivy del lock (consultar `scripts/controles.sh`). No hay dependencias Composer directas en el servicio; PHP y paquetes OS aparecen en imagen; analizar dependencias del sistema original cuando se incorpore. Dependabot incluye Docker y Actions; añadir npm o Composer para rutas reales si existen. No afirmar que la imagen está libre de toda vulnerabilidad: el gate falla HIGH/CRITICAL corregibles y registra limitación de ignore-unfixed. En caso de exposición real revocar y rotar, limpiar historial y revisar accesos. No incluir claves en capturas.

## 9. Kubernetes
Con Docker activo y sin otro proceso usando 8080:
```bash
docker build -t sistema-api:1.0 servicio
kind create cluster --name devsecops --config kind-config.yaml
kind load docker-image sistema-api:1.0 --name devsecops
export API_KEY=$(openssl rand -hex 24)
kubectl create secret generic api-secreto --from-literal=API_KEY="$API_KEY"
bash scripts/controles.sh politicas
kubectl apply -f k8s/
kubectl rollout status deployment/sistema-api --timeout=120s
kubectl get pods -o wide
bash scripts/humo.sh http://localhost:8080
```
Alternativa Podman: `podman tag sistema-api:podman-1.0 sistema-api:1.0`; `podman save --format docker-archive -o sistema-api.tar sistema-api:1.0`; `kind load image-archive sistema-api.tar --name devsecops`. No cargar ambas rutas a la vez. En otra terminal recuperar API_KEY sin imprimirla: `export API_KEY=$(kubectl get secret api-secreto -o jsonpath='{.data.API_KEY}' | base64 -d)`.

## 10. Resiliencia
Terminal 1: tráfico con registro de tiempos y códigos (detener Ctrl+C):
```bash
while true; do printf '%s ' "$(date -Iseconds)"; curl -s -o /dev/null -w '%{http_code}\n' -H "X-API-Key: $API_KEY" http://localhost:8080/api/resumen; sleep 0.3; done | tee trafico-local.txt
```
Terminal 2, una prueba a la vez; registrar tiempo y peticiones no-200:
```bash
kubectl delete $(kubectl get pods -l app=sistema-api -o name | head -n 1)
kubectl get pods -w
```
Salir de watch con Ctrl+C. Después:
```bash
kubectl set image deployment/sistema-api api=sistema-api:no-existe
kubectl get pods
kubectl rollout status deployment/sistema-api --timeout=30s
kubectl rollout undo deployment/sistema-api
kubectl rollout status deployment/sistema-api
```
## 11. Escalado
```bash
kubectl scale deployment/sistema-api --replicas=5
kubectl rollout status deployment/sistema-api
kubectl get pods -o wide
for i in $(seq 1 30); do curl -fsS -H "X-API-Key: $API_KEY" http://localhost:8080/api/resumen; echo; done | sort | uniq -c
kubectl scale deployment/sistema-api --replicas=2
```
El servicio solo lee datos sintéticos iguales por réplica. La escritura real exigiría base común y consistencia. No confundir escalado manual con HPA.
## 12. Observabilidad
```bash
for i in 1 2 3 4 5; do curl -s -o /dev/null http://localhost:8080/api/resumen; done
kubectl logs -l app=sistema-api --tail=30 --prefix | grep 'no autorizado'
curl -s http://localhost:8080/metrics | grep peticiones_total
```
Si el pod seleccionado no muestra 401, repetir la consulta o hacer port-forward a cada pod. Contadores por pod; logs JSON de aplicación y logs de servidor. Diseñar trazas OpenTelemetry (Angular → API → consulta de datos) sin afirmar que se implementaron. Alertas propuestas: proporción 401 >20% durante 5 min con volumen mínimo; pods no listos >2 min.
## 13. Entrega
Informe PDF de 6–10 páginas con inventario, explicaciones, evidencias reales, tabla de rotación y resiliencia, diagramas antes/después, dos microservicios candidatos, tres decisiones y tres riesgos pendientes, commits. Entregar enlace privado con permiso docente, SBOM, políticas y ejecuciones CI. Para cerrar entorno: `kind delete cluster --name devsecops`. No borrar XAMPP ni PetBot de la tienda.
