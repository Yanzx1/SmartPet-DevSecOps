<?php
// Ejecutar únicamente por CLI: php pruebas.php /ruta/al/plugin/agent.php
if (PHP_SAPI !== 'cli') exit;
define('ABSPATH',__DIR__); function wp_strip_all_tags($s){return strip_tags($s);} function remove_accents($s){return strtr($s,['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ñ'=>'n','Á'=>'A','É'=>'E','Í'=>'I','Ó'=>'O','Ú'=>'U']);} function wp_json_encode($s){return json_encode($s);} function is_wp_error($r){return $r===false;} function wp_remote_retrieve_response_code($r){return $r['status'];} function wp_remote_retrieve_body($r){return $r['body'];}
function wp_remote_get($url,$opts){global $catalog;return $catalog===null?false:['status'=>200,'body'=>json_encode($catalog)];}
function wp_remote_post($url,$opts){global $call,$last; $last=json_decode($opts['body'],true);if($call==='no_tools')return ['status'=>200,'body'=>json_encode(['choices'=>[['message'=>['content'=>'Claro, dime más.']]]])]; return $call===null?false:['status'=>200,'body'=>json_encode(['choices'=>[['message'=>['tool_calls'=>[['function'=>['name'=>$call[0],'arguments'=>json_encode($call[1])]]]]]]])];}
// Datos sintéticos exclusivos para probar la lógica: no representan el inventario real.
$catalog=[['id'=>1,'name'=>'Alimento perro adulto','price'=>20,'stock'=>4,'category'=>'alimentos','description'=>'Comida canina'],['id'=>2,'name'=>'Alimento perro premium','price'=>40,'stock'=>3,'category'=>'alimentos','description'=>'Comida canina'],['id'=>3,'name'=>'Alimento gato adulto','price'=>15,'stock'=>0,'category'=>'alimentos','description'=>'Comida felina'],['id'=>4,'name'=>'Juguete gato','price'=>8,'stock'=>2,'category'=>'accesorios','description'=>'Pelota felina']];
$originalCatalog=$catalog;
function reset_fixture($modelCall=null) {
    global $catalog,$originalCatalog,$call,$last;
    $catalog=$originalCatalog; $call=$modelCall; $last=null;
}
