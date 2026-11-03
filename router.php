<?php
// Point d entree local : bloque l acces direct a data/ et lib/ avec le serveur PHP integre.
$path = parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);
if (preg_match("~^/(data|lib)/|\.(json|tmp)$~", $path)) { http_response_code(403); exit("Interdit"); }
if ($path === "/admin" ) { header("Location: /admin/"); exit; }
if (preg_match("~^/admin/?$~", $path)) { require __DIR__ . "/admin/index.php"; return true; }
return false;
