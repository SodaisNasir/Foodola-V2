<?php


// APP CONFIGRUATION
$LANG = 'de';
$APP_NAME = "Indian Tadka Leimen";
$BASE_URL = "https://indiantadkaleimen.de/";
$company_address = "Bahnhofstraße 57, 69181 Leimen";
$company_city    = "Leimen";
$company_phone   = "080020207702";


// MAIL CONFIGRUATION
$MAIL_USERNAME = "boundedsocial@gmail.com";
$MAIL_PASSWORD = "csptxytwkopsdeht";
$FROM_EMAIL = "support@indiantadkaleimen.de";



// ONESIGNAL CONFIGRUATION
$ONE_SIGNAL_APP_ID = "04869310-bf7c-4e9d-9ec9-faf58aac8168";
$ONE_SIGNAL_AUTH_KEY = "os_v2_app_asdjgef7prhj3hwj7l2yvlebncy6ou5dyvoejmnhkejjcqhcfcjj356xlwtucbgmer2kyz4zvfw77yiol4igug6coctgjgwmj5y7dpq";



// DATABASE CONFIGRUATION
$Host = 'localhost';
$DB_DATABASE='u772850971_indiantadka_';
$DB_USERNAME='u772850971_indiantadka_';
$DB_PASSWORD='Ow*qJ3o^';

$conn = mysqli_connect($Host, $DB_USERNAME,$DB_PASSWORD,$DB_DATABASE);






// Check connection
if (!$conn) {
  die("Connection failed: " . mysqli_connect_error());
}




?>