<?php

$content = file_get_contents('php://stdin');
file_put_contents('app/Services/WinRuleValidator.php', $content);
echo 'OK
';
