# japanese-conjugator-php

Conjugate Japanese verbs and adjectives in PHP: 食べる → 食べない, 食べます, 食べて, 食べられる and so on, each with its kana reading.

- One file, no dependencies and no extensions (`mbstring` is not used)
- Godan, ichidan, する and 来る verbs, i-adjectives and na-adjectives, including the irregular ones
- Works out the type of word from its spelling, so the word is usually all you need to pass

The same library is available for JavaScript as [japanese-conjugator-js](https://github.com/yomitai/japanese-conjugator-js). Both take the same arguments and return the same result.

## Install

Copy `JapaneseConjugator.php` into your project, or install it from GitHub with Composer:

```sh
composer config repositories.japanese-conjugator vcs https://github.com/yomitai/japanese-conjugator-php
composer require yomitai/japanese-conjugator-php
```

It needs PHP 7.1 or later.

## Usage

```php
require 'JapaneseConjugator.php'; // or Composer's vendor/autoload.php

$table = JapaneseConjugator::conjugate('食べる', 'たべる');

foreach ($table['inflections'] as $row) {
	echo $row['form'], ': ', $row['affirmative'], ' / ', $row['negative'], "\n";
}
// Non-past: 食べる / 食べない
// Non-past, polite: 食べます / 食べません
// ...
```

### More examples

Each call returns every form. This helper picks out one of them:

```php
function form($table, $form, $side) {
	$rows = array_column($table['inflections'], NULL, 'form');
	return $rows[$form][$side];
}

// A godan verb
echo form(JapaneseConjugator::conjugate('書く'), 'Te-form', 'affirmative'), "\n"; // 書いて

// An ichidan verb
echo form(JapaneseConjugator::conjugate('食べる'), 'Past, polite', 'affirmative'), "\n"; // 食べました

// The irregular verbs
echo form(JapaneseConjugator::conjugate('する'), 'Potential', 'affirmative'), "\n"; // できる
echo form(JapaneseConjugator::conjugate('来る', 'くる'), 'Non-past', 'negative_reading'), "\n"; // こない
echo form(JapaneseConjugator::conjugate('行く'), 'Past', 'affirmative'), "\n"; // 行った

// Adjectives
echo form(JapaneseConjugator::conjugate('高い'), 'Past', 'negative'), "\n"; // 高くなかった
echo form(JapaneseConjugator::conjugate('いい'), 'Non-past', 'negative'), "\n"; // よくない
echo form(JapaneseConjugator::conjugate('静か'), 'Te-form', 'affirmative'), "\n"; // 静かで

// Spelled the same: 切る or 着る
echo form(JapaneseConjugator::conjugate('きる', '', 'godan'), 'Non-past', 'negative'), "\n"; // きらない
echo form(JapaneseConjugator::conjugate('きる', '', 'ichidan'), 'Non-past', 'negative'), "\n"; // きない

// A noun that takes する
echo form(JapaneseConjugator::conjugate('勉強', 'べんきょう', 'suru'), 'Volitional', 'affirmative'), "\n"; // 勉強しよう

// Not a verb or adjective
try {
	JapaneseConjugator::conjugate('ありがとうございました');
} catch (InvalidArgumentException $e) {
	echo $e->getMessage(), "\n"; // The type of this word is not clear from its spelling: pass the type if it is a verb or adjective
}
```

## `JapaneseConjugator::conjugate($word, $reading, $type)`

| Argument | |
|---|---|
| `word` | The dictionary form: `食べる`, `高い`, `静か` |
| `reading` | Optional. The dictionary form in kana. Without it, the `_reading` fields repeat the written forms |
| `type` | Optional. `godan`, `ichidan`, `suru`, `kuru`, `i_adjective` or `na_adjective`, also available as constants such as `JapaneseConjugator::TYPE_GODAN` |

### When to pass the type

Without a type, it is worked out from the spelling. That covers nearly all verbs and i-adjectives, including exceptions such as 走る and 帰る, and the common na-adjectives. Pass the type for:

- **Words that are spelled the same.** きる is conjugated as 着る (ichidan), not 切る (godan). Writing the kanji also settles it.
- **Less common na-adjectives.** They look like nouns, so without a type they are an error.
- **Nouns that take する.** `勉強` with the type `suru` is conjugated as `勉強する`.

### Result

An array, shown here as JSON:

```json
{
	"word": "食べる",
	"reading": "たべる",
	"type": "ichidan",
	"type_label": "Ichidan verb",
	"inflections": [
		{
			"form": "Non-past",
			"affirmative": "食べる",
			"negative": "食べない",
			"affirmative_reading": "たべる",
			"negative_reading": "たべない"
		}
	]
}
```

`inflections` has one entry per form, always in this order:

- **Verbs:** Non-past; Non-past, polite; Past; Past, polite; Te-form; Potential; Passive; Causative; Causative passive; Imperative; Volitional; Conditional (ば); Conditional (たら)
- **I-adjectives:** Non-past; Non-past, polite; Past; Past, polite; Te-form; Adverbial; Conditional (ば); Conditional (たら); Volitional
- **Na-adjectives:** as i-adjectives, with Conditional (なら) in place of Conditional (ば)

A form that does not exist, such as the negative volitional, is an empty string.

### Errors

`conjugate()` throws an `InvalidArgumentException` when the word is empty, is not a verb or adjective, does not have the ending its type requires, or the type is not one of the six.

## Irregular words

These are handled: する, 来る, 行く, ある, いい and its compounds (格好いい), くれる, the honorific verbs (下さる, いらっしゃる, なさる, おっしゃる, ござる), 問う and similar (問うて), 信ずる and similar, and single kanji with する (愛さない, 達しない).

## Tests

```sh
php tests/run.php
```

The expected results are in `tests/cases.json`, which is the same file in both libraries. To report a wrong conjugation, open an issue with the word, its reading, the type you passed and the form you expected.

## License

[MIT](LICENSE)
