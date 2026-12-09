<?php

$form = file_get_contents(__DIR__ . '/../modules/main-page/includes/flacso-consultas.php');

foreach ([
    "field.setAttribute('aria-invalid', valid ? 'false' : 'true');" => 'cada campo informa si es inválido',
    "field.setAttribute('aria-describedby', feedback.id);" => 'el mensaje de error queda asociado al campo',
] as $needle => $message) {
    if (strpos($form, $needle) === false) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

echo "PASS: errores del formulario de consultas asociados a sus campos\n";
