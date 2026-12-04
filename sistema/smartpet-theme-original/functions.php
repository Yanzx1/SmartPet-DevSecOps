<?php
/**
 * SmartPet Theme Functions and Enqueues - Dynamic Assets Loader
 */

function smartpet_enqueue_angular_assets() {
    $theme_dir = get_template_directory();
    $theme_uri = get_template_directory_uri();
    $ver = time(); // Evitar cualquier caché del navegador

    // Buscar dinámicamente los bundles compilados más recientes ordenados por fecha
    $css_files = glob($theme_dir . '/styles-*.css');
    $polyfills_files = glob($theme_dir . '/polyfills-*.js');
    $main_files = glob($theme_dir . '/main-*.js');

    if (!empty($css_files)) {
        usort($css_files, function($a, $b) { return filemtime($b) - filemtime($a); });
        $css_file = basename($css_files[0]);
        wp_enqueue_style('smartpet-app-styles', $theme_uri . '/' . $css_file, array(), $ver);
    }

    if (!empty($polyfills_files)) {
        usort($polyfills_files, function($a, $b) { return filemtime($b) - filemtime($a); });
        $polyfills_file = basename($polyfills_files[0]);
        wp_enqueue_script('smartpet-polyfills', $theme_uri . '/' . $polyfills_file, array(), $ver, true);
    }

    if (!empty($main_files)) {
        usort($main_files, function($a, $b) { return filemtime($b) - filemtime($a); });
        $main_file = basename($main_files[0]);
        wp_enqueue_script('smartpet-main', $theme_uri . '/' . $main_file, array(), $ver, true);
    }
}
add_action('wp_enqueue_scripts', 'smartpet_enqueue_angular_assets');

// Agregar type="module" a los scripts de Angular para ejecución ES6
function smartpet_add_module_type_to_scripts($tag, $handle, $src) {
    if (in_array($handle, array('smartpet-polyfills', 'smartpet-main'))) {
        return '<script type="module" src="' . esc_url($src) . '"></script>' . "\n";
    }
    return $tag;
}
add_filter('script_loader_tag', 'smartpet_add_module_type_to_scripts', 10, 3);
?>
