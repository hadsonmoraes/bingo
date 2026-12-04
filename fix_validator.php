<?php

$content = file_get_contents('app/Services/WinRuleValidator.php');
$pos = strrpos($content, '}');
if ($pos !== false) {
    $content = substr($content, 0, $pos + 1);
    file_put_contents('app/Services/WinRuleValidator.php', $content);
    echo 'Fixed';
}
