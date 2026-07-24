<?php function l($d){$r=[];foreach(scandir($d) as $f){if($f==='.'||$f==='..')continue;$p="$d/$f";if(is_dir($p)){$r[$f]=l($p);}else{$r[]=$f;}}return $r;} echo json_encode(l(".")); ?>
