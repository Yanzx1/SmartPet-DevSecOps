<?php
require_once __DIR__.'/catalogo.php';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$key = getenv('API_KEY');
$metricFile = sys_get_temp_dir().'/smartpet-metrics.json';
function record_event(string $route, int $status): void {
    global $metricFile;
    $f = fopen($metricFile, 'c+');
    if ($f !== false) {
        flock($f, LOCK_EX);
        $counts = json_decode(stream_get_contents($f), true) ?: [];
        $label = $route.'|'.$status;
        $counts[$label] = ($counts[$label] ?? 0) + 1;
        ftruncate($f,0); rewind($f); fwrite($f,json_encode($counts)); fflush($f);
        flock($f,LOCK_UN); fclose($f);
    }
    file_put_contents('php://stdout',json_encode(['ts'=>gmdate('c'),'nivel'=>$status>=400?'WARN':'INFO','ruta'=>$route,'codigo'=>$status,'mensaje'=>$status===401?'no autorizado':'peticion procesada','instancia'=>gethostname()]).PHP_EOL);
}
function respond(int $code, array $body, string $route): never {
    record_event($route,$code); http_response_code($code); header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); echo json_encode($body,JSON_UNESCAPED_UNICODE); exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'GET') respond(405,['error'=>'Método no permitido'],'otra');
if ($path === '/health') respond(200,['estado'=>'ok'],'/health');
if ($path === '/metrics') {
    header('Content-Type: text/plain; version=0.0.4');
    echo "# HELP peticiones_total Peticiones por ruta y codigo\n# TYPE peticiones_total counter\n";
    $counts = is_file($metricFile) ? json_decode(file_get_contents($metricFile),true) : [];
    foreach (($counts ?: []) as $label=>$count) { [$route,$code]=explode('|',$label); echo "peticiones_total{ruta=\"$route\",codigo=\"$code\"} $count\n"; }
    exit;
}
if (!in_array($path,['/api/resumen','/api/productos'],true)) respond(404,['error'=>'Ruta inexistente'],'otra');
if (!is_string($key) || $key === '') respond(503,['error'=>'Configuración no disponible'],$path);
if (!hash_equals($key,$_SERVER['HTTP_X_API_KEY'] ?? '')) respond(401,['error'=>'No autorizado'],$path);
$rows=json_decode(file_get_contents(__DIR__.'/../seed/catalogo.json'),true);
if (!is_array($rows)) respond(503,['error'=>'Catálogo no disponible'],$path);
if ($path === '/api/resumen') respond(200,['total_registros'=>count($rows),'instancia'=>gethostname(),'datos'=>'prueba'],$path);
$species=$_GET['especie'] ?? 'cualquiera'; $terms=$_GET['terminos'] ?? ''; $budget=$_GET['presupuesto_max'] ?? null;
if (!is_string($species)||!in_array($species,['perro','gato','cualquiera'],true)||!is_string($terms)||strlen($terms)>200||($budget!==null&&(!is_string($budget)||!is_numeric($budget)||!is_finite((float)$budget)||(float)$budget<0))) respond(400,['error'=>'Filtros inválidos'],$path);
$products=spb_search($rows,['especie'=>$species,'terminos'=>$terms,'presupuesto_max'=>$budget,'solo_disponibles'=>true,'orden'=>'precio_asc']);
respond(200,['productos'=>$products,'instancia'=>gethostname(),'datos'=>'prueba'],$path);
