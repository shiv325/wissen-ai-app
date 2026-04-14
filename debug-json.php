<?php
// JSON debugging script
header('Content-Type: application/json');

// Get raw input
$rawInput = file_get_contents('php://input');

echo "=== JSON DEBUGGING ===\n";
echo "Raw Input: " . $rawInput . "\n";
echo "Length: " . strlen($rawInput) . " bytes\n\n";

// Try to decode
$decoded = json_decode($rawInput, true);

if ($decoded === null) {
    echo "JSON Decode: FAILED - null result\n";
    echo "JSON Error: " . json_last_error_msg() . "\n";
} else {
    echo "JSON Decode: SUCCESS\n";
    echo "Decoded Data:\n";
    echo json_encode($decoded, JSON_PRETTY_PRINT) . "\n\n";
}

echo "=== END DEBUG ===\n";
?>
