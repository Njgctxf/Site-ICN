<?php
// Régénère le site en ligne de commande : php build.php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/lib/render.php';
$c = json_decode(file_get_contents(__DIR__ . '/data/content.json'), true, 512, JSON_THROW_ON_ERROR);
echo implode("\n", build_site(__DIR__, $c)), "\n";
