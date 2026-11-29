<?php

require_once __DIR__ . '/facebook.php';

header(
    'Content-Type: application/json; charset=utf-8'
);


$result = facebookGetPage();


echo json_encode(
    $result,
    JSON_PRETTY_PRINT
);