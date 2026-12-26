<?php

//run with: php tests/run.php (or: composer test)
//cases.json is shared with japanese-conjugator-js, so that both libraries are held to the same results
require __DIR__ . '/../JapaneseConjugator.php';

$cases = json_decode(file_get_contents(__DIR__ . '/cases.json'), TRUE);
if (is_array($cases) === FALSE) {
	echo "tests/cases.json could not be read\n";
	exit(1);
}

$checks = 0;
$failures = 0;

function check($name, $expected, $actual) {
	global $checks, $failures;
	$checks++;
	if ($expected !== $actual) {
		$failures++;
		echo 'FAIL ', $name, "\n  expected: ", json_encode($expected, JSON_UNESCAPED_UNICODE), "\n  actual:   ", json_encode($actual, JSON_UNESCAPED_UNICODE), "\n";
	}
}

foreach ($cases['tables'] as $case) {
	$name = 'full table: ' . implode(' / ', $case['arguments']);
	$table = JapaneseConjugator::conjugate(...$case['arguments']);
	check($name . ' (word)', $case['arguments'][0], $table['word']);
	check($name . ' (reading)', $case['arguments'][1], $table['reading']);
	check($name . ' (type)', $case['type'], $table['type']);
	check($name . ' (type_label)', $case['type_label'], $table['type_label']);
	check($name . ' (alternatives)', array(), $table['alternatives']);
	check($name . ' (inflections)', $case['inflections'], array_map('array_values', $table['inflections']));
}

foreach ($cases['forms'] as $case) {
	$name = 'forms: ' . implode(' / ', $case['arguments']);
	$table = JapaneseConjugator::conjugate(...$case['arguments']);
	check($name . ' (type)', $case['type'], $table['type']);
	$rows = array_column($table['inflections'], NULL, 'form');
	foreach ($case['forms'] as $form) {
		check($name . ' (' . $form[0] . ', ' . $form[1] . ')', $form[2], $rows[$form[0]][$form[1]]);
	}
}

foreach ($cases['errors'] as $arguments) {
	$is_rejected = FALSE;
	try {
		JapaneseConjugator::conjugate(...$arguments);
	} catch (\InvalidArgumentException $e) {
		$is_rejected = TRUE;
	}
	check('error: ' . implode(' / ', $arguments), TRUE, $is_rejected);
}

//a noun passed as suru gets する added
$table = JapaneseConjugator::conjugate(...$cases['noun_with_suru']['arguments']);
check('noun with suru (word)', $cases['noun_with_suru']['word'], $table['word']);
check('noun with suru (reading)', $cases['noun_with_suru']['reading'], $table['reading']);

//a na-adjective that also takes する has an alternative table
$table = JapaneseConjugator::conjugate(...$cases['alternative']['arguments']);
check('alternative (type)', $cases['alternative']['type'], $table['type']);
check('alternative (count)', 1, count($table['alternatives']));
check('alternative (alternative type)', $cases['alternative']['alternative_type'], $table['alternatives'][0]['type']);
check('alternative (alternative word)', $cases['alternative']['alternative_word'], $table['alternatives'][0]['word']);

check('katakana reading', $cases['katakana_reading']['reading'], JapaneseConjugator::conjugate(...$cases['katakana_reading']['arguments'])['reading']);
check('only the word given', JapaneseConjugator::TYPE_ICHIDAN, JapaneseConjugator::conjugate('食べる')['type']);

echo $checks - $failures, ' of ', $checks, " checks passed\n";
exit($failures === 0 ? 0 : 1);
