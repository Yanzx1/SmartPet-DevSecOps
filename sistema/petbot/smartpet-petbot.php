<?php
/**
 * Plugin Name: SmartPet – PetBot IA
 * Description: Asistente de compras para el catálogo Angular de SmartPet. Herramientas de solo lectura y LLM configurable.
 * Version: 2.3.0
 * Requires PHP: 7.4
 */
if (!defined('ABSPATH')) exit;
require_once __DIR__ . '/agent.php';
add_action('wp_enqueue_scripts', function () {
    if (get_template() !== 'smartpet-theme') return;
    wp_enqueue_style('sp-petbot', plugins_url('assets/petbot.css', __FILE__), [], '2.3.0');
    wp_enqueue_script('sp-petbot', plugins_url('assets/petbot.js', __FILE__), [], '2.3.0', true);
    wp_localize_script('sp-petbot', 'SPPetBot', ['url'=>admin_url('admin-ajax.php'), 'nonce'=>wp_create_nonce('sp_petbot'), 'shop'=>home_url('/shop'), 'checkout'=>home_url('/checkout'), 'vet'=>home_url('/vet-booking')]);
});
add_action('wp_ajax_sp_petbot', 'spb_ajax');
add_action('wp_ajax_nopriv_sp_petbot', 'spb_ajax');
function spb_ajax() {
    if (function_exists("set_time_limit")) set_time_limit(95);
    nocache_headers();
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !check_ajax_referer('sp_petbot', 'nonce', false)) wp_send_json_error(['message'=>'Actualiza la página e inténtalo nuevamente.'], 403);
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin) {
        $a = wp_parse_url($origin); $b = wp_parse_url(home_url());
        if (!$a || !$b || ($a['scheme'] ?? '') !== ($b['scheme'] ?? '') || ($a['host'] ?? '') !== ($b['host'] ?? '') || ($a['port'] ?? null) !== ($b['port'] ?? null)) wp_send_json_error(['message'=>'Origen no permitido.'], 403);
    }
    $raw = isset($_POST['payload']) && is_string($_POST['payload']) ? wp_unslash($_POST['payload']) : '';
    if (strlen($raw)>15000) wp_send_json_error(['message'=>'Mensaje demasiado largo.'], 400);
    $data = json_decode($raw, true);
    if (!is_array($data) || !is_string($data['message'] ?? null) || trim($data['message']) === '' || strlen($data['message']) > 1200) wp_send_json_error(['message'=>'Escribe una pregunta breve.'], 400);
    // Limite de uso local; no reemplaza un limitador atómico de producción.
    $key = 'spb_' . substr(hash_hmac('sha256', ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), wp_salt('nonce')),0,32);
    $count = (int)get_transient($key);
    if ($count >= 12) wp_send_json_error(['message'=>'Has enviado varias consultas. Intenta nuevamente en unos minutos.'], 429);
    set_transient($key, $count+1, 120);
    $msg = spb_text($data['message'], 400);
    if ($msg==='') wp_send_json_error(['message'=>'Escribe una pregunta válida.'], 400);
    $history = [];
    if (is_array($data['history'] ?? null)) foreach (array_slice($data['history'],-8) as $entry) {
        if (is_array($entry) && in_array($entry['role'] ?? '', ['user','assistant'],true) && is_string($entry['content'] ?? null)) $history[] = ['role'=>$entry['role'], 'content'=>spb_text($entry['content'],700)];
    }
    wp_send_json_success(spb_agent($msg,$history));
}
