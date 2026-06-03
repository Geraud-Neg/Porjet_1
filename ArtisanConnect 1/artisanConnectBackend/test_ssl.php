<?php
$ca = 'C:\\wamp\\bin\\php\\php8.3.6\\extras\\ssl\\cacert.pem';
$ctx = stream_context_create(['ssl'=>['verify_peer'=>true,'cafile'=>$ca]]);
$res = @file_get_contents('https://api-eu.pusher.com', false, $ctx);
if ($res === false) {
    var_dump(error_get_last());
} else {
    echo "OK\n";
}