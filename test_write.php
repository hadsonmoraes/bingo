<?php

$c = file_get_contents('app/Services/WinRuleValidator.php');
file_put_contents('app/Services/WinRuleValidator.php', $c);
echo 'ok';
