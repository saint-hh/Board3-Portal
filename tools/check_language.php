<?php
define('IN_PHPBB',1); // Aufruf: php tools/check_language.php .
$b=$argv[1]; function load($f){$lang=[];include $f;return $lang;}
$all=[];
foreach(['de','de_x_sie','en'] as $l){ $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$b/language/$l",FilesystemIterator::SKIP_DOTS)); foreach($it as $f){ if($f->getExtension()!='php')continue; $r=substr($f,strlen("$b/language/$l/")); $raw=file_get_contents($f); if(substr($raw,0,3)=="\xEF\xBB\xBF")echo "BOM $f\n"; if(!mb_check_encoding($raw,'UTF-8'))echo "ENC $f\n"; if(!str_starts_with($raw,'<?php'))echo "START $f\n"; $all[$l][$r]=load((string)$f);} }
foreach(['de','de_x_sie'] as $l){ foreach($all['en'] as $r=>$k){ if(!isset($all[$l][$r])){echo "MISSING FILE $l/$r\n";continue;} foreach(array_diff_key($k,$all[$l][$r]) as $x=>$_)echo "$l/$r missing $x\n"; foreach(array_diff_key($all[$l][$r],$k) as $x=>$_)echo "$l/$r extra $x\n"; foreach($k as $x=>$v){$o=$all[$l][$r][$x]??null; if(is_string($v)&&is_string($o)){preg_match_all('/%(?:\d\$)?[sd]/',$v,$a);preg_match_all('/%(?:\d\$)?[sd]/',$o,$c);if(count($a[0])!=count($c[0]))echo "$l/$r PLACEHOLDER $x: $v | $o\n";}}} foreach(array_diff_key($all[$l],$all['en']) as $r=>$_)echo "EXTRA FILE $l/$r\n";}
$keys=[];foreach($all['en'] as $r=>$k)foreach($k as $x=>$_)$keys[$x]=1;
