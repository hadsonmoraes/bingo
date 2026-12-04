<?php

$content = file_get_contents('app/Services/WinRuleValidator.php');
$braceCount = 0;
$inClass = false;
$endPos = 0;
for ($i = 0; $i < strlen($content); $i++) {
    if ($content[$i] === '{') {
        $braceCount++;
    } if ($content[$i] === '}') {
        $braceCount--;
        if ($braceCount === 0 && $inClass) {
            $endPos = $i + 1;
            break;
        }
    } if (strpos(substr($content, $i, 22), 'class WinRuleValidator') === 0) {
        $inClass = true;
    }
} if ($endPos > 0) {
    $content = substr($content, 0, $endPos);
    file_put_contents('app/Services/WinRuleValidator.php', $content);
    echo "Fixed at $endPos";
} else {
    echo 'Not found';
}
