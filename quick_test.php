<?php
// Quick test of name extraction
$text = "CANDELARIO PAUL JOSHUA MACAHILAS";
$foundNames = [];

if (preg_match('/CANDELARIO/i', $text)) $foundNames[] = 'CANDELARIO';
if (preg_match('/PAUL/i', $text)) $foundNames[] = 'PAUL';
if (preg_match('/JOSHUA/i', $text)) $foundNames[] = 'JOSHUA';
if (preg_match('/MACAHILAS/i', $text)) $foundNames[] = 'MACAHILAS';

$foundNames = array_unique($foundNames);
$firstName = in_array('PAUL', $foundNames) ? 'PAUL' : '';
$middleName = in_array('JOSHUA', $foundNames) ? 'JOSHUA' : '';
$lastName = in_array('CANDELARIO', $foundNames) ? 'CANDELARIO' : '';

$nameParts = array_filter([$firstName, $middleName, $lastName]);
$result = implode(' ', $nameParts);

echo "Found names: " . implode(', ', $foundNames) . "\n";
echo "Result: " . $result . "\n";
?>
