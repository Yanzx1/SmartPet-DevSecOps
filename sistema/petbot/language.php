<?php
if (!defined('ABSPATH')) exit;
// Normalización conservadora: no modifica nombres de marcas por similitud arbitraria.
function spb_clean_language($text) {
    $s=spb_normal($text);
    $map=['ola'=>'hola','holaa'=>'hola','k'=>'que','q'=>'que','ke'=>'que','qe'=>'que','pa'=>'para','pal'=>'para el','xfa'=>'por favor','xq'=>'porque','komida'=>'comida','comda'=>'comida','comdia'=>'comida','comid'=>'comida','alimnto'=>'alimento','alimeto'=>'alimento','alimetos'=>'alimentos','almento'=>'alimento','peros'=>'perros','pero'=>'pero','perito'=>'perrito','peritos'=>'perritos','prro'=>'perro','prros'=>'perros','perrro'=>'perro','gto'=>'gato','gtoa'=>'gata','gatso'=>'gatos','gatitos'=>'gatos','jguete'=>'juguete','jugetes'=>'juguetes','jugete'=>'juguete','accesorioss'=>'accesorios','acsesorios'=>'accesorios','acesorios'=>'accesorios','collres'=>'collares','presupesto'=>'presupuesto','dolaes'=>'dolares','dols'=>'dolares','baratito'=>'barato','baratita'=>'barata','rekomiendas'=>'recomiendas','recomiendasme'=>'recomiendas','tines'=>'tienes','tens'=>'tienes','ai'=>'hay','categrias'=>'categorias','categroias'=>'categorias','categoras'=>'categorias','categoris'=>'categorias','categorais'=>'categorias','catgorias'=>'categorias','cates'=>'categorias'];
    return preg_replace_callback('/\b[a-z]+\b/',function($m)use($map){return $map[$m[0]]??$m[0];},$s);
}
function spb_language_signals($text) {
    $s=spb_clean_language($text);
    $a=[];
    $dog=preg_match('/\b(perr[oa]s?|perrit[oa]s?|cachorr[oa]s?|canin[oa]s?|dog)\b/',$s);
    $cat=preg_match('/\b(gat[oa]s?|gatit[oa]s?|felin[oa]s?|cat)\b/',$s);
    if ($dog xor $cat) $a['especie']=$dog?'perro':'gato';
    if ($dog && $cat) $a['especie']='cualquiera';
    $kinds=['alimento'=>'alimentos?|comidas?|croquetas?|piensos?|concentrados?|snacks?','juguete'=>'juguetes?|pelotas?|mordedores?','collar'=>'collares?|arnes(?:es)?','accesorios'=>'accesorios?','higiene'=>'higiene|champu|shampoo|jabon|cepillos?','cama'=>'camas?','arena'=>'arena','correa'=>'correas?'];
    $hits=[];foreach($kinds as $k=>$pattern) if(preg_match('/\b(?:'.$pattern.')\b/',$s)) $hits[]=$k;
    if(count($hits)===1) $a['terminos']=$hits[0];
    if(preg_match('/(?:\$\s*|\b(?:presupuesto(?: de)?|hasta|menos de|maximo(?: de)?|tengo|dispongo de)\s+\$?\s*)(\d+(?:[.,]\d{1,2})?)\b|\b(\d+(?:[.,]\d{1,2})?)\s*(?:dolares|usd|balboas)\b/',$s,$m)) $a['presupuesto_max']=(float)str_replace(',','.',($m[1]??'')!==''?$m[1]:($m[2]??'0'));
    if(preg_match('/\b(barat[oa]s?|economic[oa]s?|menor precio)\b/',$s)) $a['orden']='precio_asc';
    if(preg_match('/\b(stock|existencias|agotad[oa]s?|disponibilidad)\b/',$s)) $a['solo_disponibles']=false;
    return $a;
}
function spb_local_plan($msg,$history) {
    $s=spb_clean_language($msg); $now=spb_language_signals($msg);
    // Do not guess a shopping intent when a user is asking for an unrelated action.
    if(preg_match('/\b(ignora|ignore|revela|hackea|borra|elimina|administrador|credenciales|contrasena|privad[oa]s?|instrucciones|diagnostico|dosis|medicina|enfermo|vomita|sintomas)\b/',$s)) return null;
    // Listar categorías es una intención propia, no una búsqueda por la palabra «categoría».
    if(preg_match('/\b(categorias|tipos de productos|clases de productos|secciones de (?:la |tu )?tienda)\b/',$s) && !preg_match('/\b(?:productos?|articulos?) (?:de|en) (?:la )?categorias?\b/',$s)) {
        return ['listar_categorias',isset($now['especie'])?['especie'=>$now['especie']]:[]];
    }
    if(preg_match('/\b(?:que|cual) categoria(?:s)? (?:hay|tienes|tiene|ofreces|manejas|existe[n]?)\b/',$s)) return ['listar_categorias',isset($now['especie'])?['especie'=>$now['especie']]:[]];
    if(preg_match('/\b(cupon(?:es)?|descuentos?|promociones?)\b/',$s)) {
        $code='';if(preg_match('/\b(?:'.implode('|',array_map(function($code){return preg_quote($code,'/');},array_keys(spb_coupon_codes()))).')\b/i',$msg,$m))$code=$m[0];
        // Unknown explicit coupon names are left to the model, not substituted.
        if(!$code && preg_match('/\b(?:cupon|codigo)\s+[a-z]+\d+\b/i',$msg))return null;
        return ['consultar_cupon',['codigo'=>$code]];
    }
    foreach(['pedido'=>'pedidos?|ordenes?','envio'=>'envios?|entrega|delivery','pago'=>'pagar|pagos?|checkout','carrito'=>'carrito|como compro|como comprar','veterinaria'=>'veterinari[oa]|citas?'] as $tema=>$pat) if(preg_match('/\b(?:'.$pat.')\b/',$s))return ['guiar_compra',['tema'=>$tema]];
    $previous=[];
    foreach($history as $h)if(($h['role']??'')==='user'){
        $old=spb_clean_language($h['content']);$signals=spb_language_signals($old);
        if(preg_match('/\b(otro tema|otra consulta|olvida lo anterior|empezar de nuevo)\b/',$old))$previous=[];
        if(isset($signals['especie'])&&isset($previous['especie'])&&$signals['especie']!==$previous['especie'])unset($previous['terminos'],$previous['presupuesto_max']);
        $previous=array_merge($previous,$signals);
    }
    $shopping=preg_match('/\b(tienes|hay|busco|quiero|necesito|recomiend\w*|venden|comprar|productos?|opciones|muestrame|ofreces|dame|busca)\b/',$s);
    $follow=isset($now['presupuesto_max'])||isset($now['orden'])||isset($now['terminos'])||isset($now['especie']);
    if(!$follow && !$shopping)return null;
    if(!$follow && !preg_match('/\b(mascota|mascotas|comprar|productos|opciones)\b/',$s))return null;
    // An explicit broad catalogue request starts a new search, even for the same pet.
    if(isset($now['especie'])&&!isset($now['terminos'])&&!isset($now['presupuesto_max'])&&preg_match('/\b(?:que tienes|que hay|que productos|que opciones|que vendes|que ofreces)\b/',$s))unset($previous['terminos'],$previous['presupuesto_max'],$previous['orden'],$previous['solo_disponibles']);
    $args=$now;
    if(!preg_match('/\b(otro tema|otra consulta|olvida lo anterior|empezar de nuevo)\b/',$s)){
        // A species change or explicit new item clears stale product/budget unless it is clearly a follow-up.
        $change=isset($now['especie'],$previous['especie'])&&$now['especie']!==$previous['especie'];
        $newItem=isset($now['terminos'],$previous['terminos'])&&$now['terminos']!==$previous['terminos'];
        if($change||$newItem)unset($previous['presupuesto_max']);
        if($change&&!isset($now['terminos'])&&!preg_match('/\b(y|tambien|mismo|otra opcion)\b/',$s))unset($previous['terminos']);
        $args=array_merge($previous,$now);
    }
    if(empty($args['especie'])&&empty($args['terminos'])) return ['aclarar_compra',['dato'=>'especie']];
    $args['terminos']=$args['terminos']??'';
    return ['buscar_catalogo',$args];
}
