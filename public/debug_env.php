<?php
// Quick debug helper - delete after use!
echo '<pre>';
echo 'REQUEST_URI: ' . $_SERVER['REQUEST_URI'] . "\n";
echo 'SCRIPT_NAME: ' . $_SERVER['SCRIPT_NAME'] . "\n";
echo 'DOCUMENT_ROOT: ' . $_SERVER['DOCUMENT_ROOT'] . "\n";
echo 'PHP_SELF: ' . $_SERVER['PHP_SELF'] . "\n";
$dir = str_replace('\\', '/', __DIR__);
$doc = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']);
echo 'Calculated BASE_URL from __DIR__: ' . rtrim(str_replace($doc, '', $dir), '/') . "\n";
$scriptName = dirname($_SERVER['SCRIPT_NAME']);
echo 'Calculated BASE_URL from SCRIPT_NAME: ' . ($scriptName === '/' ? '' : $scriptName) . "\n";
echo '</pre>';
