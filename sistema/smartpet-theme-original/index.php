<?php
/**
 * Main Template File for SmartPet Theme
 */
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
  <meta charset="<?php bloginfo('charset'); ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SmartPet - Tienda de Mascotas Inteligente & Clínica Veterinaria</title>

  <base href="/wordpress/">

  <!-- Material Icons & Google Fonts -->
  <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Nunito:wght@300;400;600;700;800&family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

  <link rel="modulepreload" href="<?php echo get_template_directory_uri(); ?>/chunk-5VQ4RT5L.js">
  <link rel="modulepreload" href="<?php echo get_template_directory_uri(); ?>/chunk-A7K2EURV.js">
  <link rel="modulepreload" href="<?php echo get_template_directory_uri(); ?>/chunk-5UE5QUMJ.js">
  <link rel="modulepreload" href="<?php echo get_template_directory_uri(); ?>/chunk-GUOMBCT5.js">
  <link rel="modulepreload" href="<?php echo get_template_directory_uri(); ?>/chunk-E4XLNNJA.js">

  <?php wp_head(); ?>
</head>
<body class="bg-neutral-50 dark:bg-neutral-950 text-gray-800 dark:text-gray-100 antialiased font-inter">

  <!-- Raíz de la Aplicación Completa -->
  <app-root></app-root>

  <?php wp_footer(); ?>
</body>
</html>
