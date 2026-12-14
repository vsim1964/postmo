<?php
session_start();
echo "Текущие настройки сессии:<br>";
echo "session.gc_maxlifetime: " . ini_get('session.gc_maxlifetime') . " секунд<br>";
echo "session.gc_probability: " . ini_get('session.gc_probability') . "<br>";
echo "session.gc_divisor: " . ini_get('session.gc_divisor') . "<br>";
echo "session.cookie_lifetime: " . ini_get('session.cookie_lifetime') . "<br>";
echo "session.save_path: " . ini_get('session.save_path') . "<br>";
echo "session.name: " . ini_get('session.name') . "<br>";
echo "session.cookie_secure: " . ini_get('session.cookie_secure') . "<br>";
echo "session.cookie_httponly: " . ini_get('session.cookie_httponly') . "<br>";
echo "session.use_strict_mode: " . ini_get('session.use_strict_mode') . "<br>";
?>
