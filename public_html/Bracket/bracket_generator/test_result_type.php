<?php
echo "Testing result_type validation...\n";
$result_type = 'submission';
echo "Value: " . $result_type . "\n";
echo "Length: " . strlen($result_type) . "\n";
echo "Trimmed: " . trim($result_type) . "\n";
echo "Lowercase: " . strtolower(trim($result_type)) . "\n";

$allowed_result_types = ['submission', 'points', 'advantage', 'disqualification', 'forfeit'];
if (in_array($result_type, $allowed_result_types)) {
    echo "✅ result_type is valid\n";
} else {
    echo "❌ result_type is invalid\n";
}
?>
