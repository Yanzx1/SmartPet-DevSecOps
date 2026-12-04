<?php
// Adaptación de las funciones de búsqueda de PetBot IA 2.3.0 (sin WordPress ni Ollama).
function wp_strip_all_tags($s) { return strip_tags($s); }
function remove_accents($s) { return strtr($s,['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ñ'=>'n','Á'=>'A','É'=>'E','Í'=>'I','Ó'=>'O','Ú'=>'U','Ñ'=>'N','ü'=>'u','Ü'=>'U']); }
function spb_text($s,$len=300) { if (!is_scalar($s)) return ''; $s=trim(wp_strip_all_tags((string)$s)); return function_exists('mb_substr') ? mb_substr($s,0,$len,'UTF-8') : substr($s,0,$len); }
function spb_normal($s) { return strtolower(remove_accents((string)$s)); }
function spb_terms($text) {
    $words=preg_split('/[^a-z0-9]+/',spb_clean_language($text),-1,PREG_SPLIT_NO_EMPTY);
    $stop=['para','con','los','las','del','una','uno','unos','unas','que','por','favor','productos','producto','mascota','mascotas','comprar','quiero','busco','recomienda','de','mi','un','el','la','y','o','en','perro','perros','gato','gatos','usd','dolares','hola','tienes','tiene','hay','necesito','recomiendas','disponibles','disponible','stock','tienda','opciones','algo','perrito','perritos','cachorro','gatito','gatitos','tengo','presupuesto','menos','hasta','barato','barata'];
    $words=array_values(array_filter($words,function($w)use($stop){return strlen($w)>2 && !in_array($w,$stop,true) && !ctype_digit($w);}));
    return array_slice(array_unique($words),0,12);
}
function spb_matches_species($hay, $species) {
    if ($species==='perro') return (bool)preg_match('/\b(?:perr[a-z]*|canin[a-z]*|cachorr[a-z]*|dogs?)\b/', $hay);
    if ($species==='gato') return (bool)preg_match('/\b(?:gat[oa][a-z]*|gatit[a-z]*|felin[a-z]*|cats?)\b/', $hay);
    return $species!=='otra';
}
function spb_search($rows,$args) {
    $terms=spb_terms(spb_text($args['terminos'] ?? '',200));
    $species=in_array($args['especie'] ?? '',['perro','gato','otra'],true)?$args['especie']:'';
    $budget=isset($args['presupuesto_max']) && is_numeric($args['presupuesto_max']) ? max(0,(float)$args['presupuesto_max']) : null;
    $available=($args['solo_disponibles'] ?? true)!==false;
    $food=['alimento','comida','croqueta','pienso','concentrado','food'];
    $aliases=['alimento'=>$food,'alimentos'=>$food,'comida'=>$food,'croquetas'=>$food,'juguete'=>['juguete','pelota','mordedor'],'juguetes'=>['juguete','pelota','mordedor'],'collar'=>['collar','arnes'],'accesorios'=>['accesorio','collar','arnes','correa','juguete','cama'],'higiene'=>['higiene','champu','shampoo','jabon','cepillo'],'cama'=>['cama','colchon'],'correa'=>['correa','leash']];
    $results=[];
    foreach($rows as $p) {
        if (($available && $p['stock']<=0) || ($budget!==null && $p['price']>$budget)) continue;
        $hay=spb_normal($p['name'].' '.$p['category'].' '.$p['description']);
        if (!spb_matches_species($hay,$species)) continue;
        $score=0;
        foreach($terms as $term) { $variants=$aliases[$term] ?? [$term, rtrim($term,'s')]; foreach($variants as $v) if(strlen($v)>2 && strpos($hay,$v)!==false){$score++;break;} }
        if($terms && !$score) continue;
        $p['_score']=$score; $results[]=$p;
    }
    usort($results,function($a,$b)use($args){ if (($args['orden'] ?? '')==='precio_asc') return ($a['price']<=>$b['price']) ?: ($b['_score']<=>$a['_score']); return ($b['_score']<=>$a['_score']) ?: ($a['price']<=>$b['price']); });
    $results=array_slice($results,0,4); foreach($results as &$p) unset($p['_score']); unset($p);
    return $results;
}
function spb_clean_language($text) {
    $s=spb_normal($text);
    $map=['ola'=>'hola','holaa'=>'hola','k'=>'que','q'=>'que','ke'=>'que','qe'=>'que','pa'=>'para','pal'=>'para el','xfa'=>'por favor','xq'=>'porque','komida'=>'comida','comda'=>'comida','comdia'=>'comida','comid'=>'comida','alimnto'=>'alimento','alimeto'=>'alimento','alimetos'=>'alimentos','almento'=>'alimento','peros'=>'perros','pero'=>'pero','perito'=>'perrito','peritos'=>'perritos','prro'=>'perro','prros'=>'perros','perrro'=>'perro','gto'=>'gato','gtoa'=>'gata','gatso'=>'gatos','gatitos'=>'gatos','jguete'=>'juguete','jugetes'=>'juguetes','jugete'=>'juguete','accesorioss'=>'accesorios','acsesorios'=>'accesorios','acesorios'=>'accesorios','collres'=>'collares','presupesto'=>'presupuesto','dolaes'=>'dolares','dols'=>'dolares','baratito'=>'barato','baratita'=>'barata','rekomiendas'=>'recomiendas','recomiendasme'=>'recomiendas','tines'=>'tienes','tens'=>'tienes','ai'=>'hay','categrias'=>'categorias','categroias'=>'categorias','categoras'=>'categorias','categoris'=>'categorias','categorais'=>'categorias','catgorias'=>'categorias','cates'=>'categorias'];
    return preg_replace_callback('/\b[a-z]+\b/',function($m)use($map){return $map[$m[0]]??$m[0];},$s);
}
