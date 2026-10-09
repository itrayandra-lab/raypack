<?php
require 'vendor/codedge/laravel-fpdf/src/Fpdf/makefont/makefont.php';
$map = array_fill(0, 256, array('uv'=>-1, 'name'=>'.notdef'));
$info = GetInfoFromTrueType('storage/fonts/Parisienne-Regular.ttf', true, true, $map);
var_dump(isset($info['Data']), strlen($info['Data'] ?? ''));