<?php

/**
* Conjugation tables for Japanese verbs and adjectives, in one file with no dependencies (no other library, no mbstring).
* japanese-conjugator-js is the same library in JavaScript: it takes the same arguments and returns the same result, so
* change them together.
*
* $table = JapaneseConjugator::conjugate('食べる', 'たべる', 'ichidan');
*/
class JapaneseConjugator {

	const TYPE_GODAN = 'godan';
	const TYPE_I_ADJECTIVE = 'i_adjective';
	const TYPE_ICHIDAN = 'ichidan';
	const TYPE_KURU = 'kuru';
	const TYPE_NA_ADJECTIVE = 'na_adjective';
	const TYPE_SURU = 'suru';

	//irregular members of a word class, see determineVariant()
	const VARIANT_ARU = 'aru'; //ある: the negative is ない, not あらない
	const VARIANT_ARU_HONORIFIC = 'aru_honorific'; //下さる, いらっしゃる, なさる, おっしゃる, ござる: くださいます and ください, not くださります and くだされ
	const VARIANT_IKU = 'iku'; //行く and its compounds: 行って, not 行いて
	const VARIANT_II = 'ii'; //いい and its compounds (格好いい): よくない, not いくない
	const VARIANT_KURERU = 'kureru'; //くれる: the imperative is くれ, not くれろ
	const VARIANT_NONE = '';
	const VARIANT_SURU_SPECIAL = 'suru_special'; //single kanji + する (達する): the potential is 達せる, not 達できる
	const VARIANT_SURU_SPECIAL_SA = 'suru_special_sa'; //the same, when the kanji reading does not end in っ or ん: 愛さない, 属さない, but 達しない, 関しない
	const VARIANT_ZURU = 'zuru'; //信ずる: conjugates as 信じる apart from 信ずる and 信ずれば

	//the last kana of a godan verb => its a, i, e and o rows
	const GODAN_ROWS = array(
		'う' => array('a' => 'わ', 'i' => 'い', 'e' => 'え', 'o' => 'お'),
		'く' => array('a' => 'か', 'i' => 'き', 'e' => 'け', 'o' => 'こ'),
		'ぐ' => array('a' => 'が', 'i' => 'ぎ', 'e' => 'げ', 'o' => 'ご'),
		'す' => array('a' => 'さ', 'i' => 'し', 'e' => 'せ', 'o' => 'そ'),
		'つ' => array('a' => 'た', 'i' => 'ち', 'e' => 'て', 'o' => 'と'),
		'ぬ' => array('a' => 'な', 'i' => 'に', 'e' => 'ね', 'o' => 'の'),
		'ぶ' => array('a' => 'ば', 'i' => 'び', 'e' => 'べ', 'o' => 'ぼ'),
		'む' => array('a' => 'ま', 'i' => 'み', 'e' => 'め', 'o' => 'も'),
		'る' => array('a' => 'ら', 'i' => 'り', 'e' => 'れ', 'o' => 'ろ'),
	);

	//the patterns below are only used to work out the type of a word from its spelling, see guessType()
	const PATTERN_GODAN_KANA = '/^(あざける|あせる|いじる|いびる|うらぎる|うねる|おちいる|おもいきる|かぎる|かじる|きしる|くぎる|くつがえる|くねる|ける|コピる|さえぎる|しくじる|しげる|しゃべる|しる|すべる|せびる|そしる|ダベる|だべる|ちぎる|ちる|つねる|トチる|とちる|なじる|にぎる|ねじる|ねそべる|ののしる|はいる|はしる|はりきる|ひっくりかえる|ひねる|ビビる|びびる|ひるがえる|へる|ほじる|ほてる|ほとばしる|まいる|まじる|みなぎる|むしる|めいる|もじる|やじる|よこぎる|よみがえる|わかがえる|わりきる)$/u'; //ending in -iru or -eru, but godan
	const PATTERN_GODAN_KANJI = '/([切斬伐入要煎炒返帰還孵知走奔疾趨齧噛嚙囓握散減捻耽毟陥頻抓捩練煉錬滑茂繁限反穿遮滾蹴翻照縊焦覆弄罵嘲耳湿喋競蘇甦参詣詰漲迸軋誹謗阿侍契猛哮痴畝翔]|[混交雑穿]じ|見くび|耽け|寝そべ|曲がりくね|野次)る$|[々㐀-䶿一-鿿].*[いきぎしじちにびみりえけげせてねべめれ]きる$/u'; //the same, written with kanji, and any verb with きる added: 読みきる
	const PATTERN_GODAN_SURU = '/^(あてこ|か|こ|さ|す|な|なでさ|ゆ|当てこ|揺|撫でさ)する$/u'; //ending in する, but godan: こする
	const PATTERN_GODAN_ZURU = '/(上|引)ずる$/u'; //ending in kanji + ずる, but godan: 上ずる
	const PATTERN_ICHIDAN_KANJI = '/[見観視診看着寝寐得出似煮居射鋳経干]る$/u'; //no kana between the kanji and る to show the -iru or -eru
	const PATTERN_NA_ADJECTIVE = '/(嫌い|きらい|ぎらい|きれい|ぎれい|違い|幸い|さいわい|ていねい|とくい|みたい|ゆうめい)$/u'; //ending in い, but na-adjectives
	const PATTERN_SURU_REGULAR = '/^[仇価位値凸与唾噂境屯得心恋損旅暇楽汗涙禊私糊組罪蓋視]する$/u'; //single kanji + する that conjugates like 勉強する: 損する
	const PATTERN_SURU_SPECIAL_SHI = '/^[佚僭偏冠列卒印反叛合喫圧失存察宣屈必扮接撰欲歿没決淫渇滅瀕熟熱発産律徹節絶結緘罰脱讃讒貧賛謁達逸鈍閲関面験検]する$/u'; //single kanji whose reading ends in っ or ん, used when the reading is not given: 達しない

	/**
	* Build every conjugation of a verb or adjective.
	* @param string $word The dictionary form, usually with kanji (食べる)
	* @param string $reading The dictionary form in kana (たべる). When empty, the readings in the result repeat the written forms
	* @param string $part_of_speech One of the TYPE_ constants, or part of speech text from JMdict ("Godan verb with 'ru'
	* ending") or MeCab (動詞 五段・ラ行). When empty, the type is worked out from the spelling, which can be wrong
	* @return array array('word' => ..., 'reading' => ..., 'type' => ..., 'type_label' => ..., 'inflections' =>
	* array(array('form', 'affirmative', 'negative', 'affirmative_reading', 'negative_reading')), 'alternatives' => array of
	* further tables in the same shape for a word that also conjugates as another class). A form that does not exist is ''
	* @throws \InvalidArgumentException When the word is not a verb or adjective, or its ending does not fit its type
	*/
	public static function conjugate($word, $reading = '', $part_of_speech = '') : array {
		$word = self::trimText($word);
		$reading = self::katakanaToHiragana(self::trimText($reading));
		$part_of_speech = self::trimText($part_of_speech);
		if ($word === '') {
			throw new \InvalidArgumentException('A word is required');
		}
		$has_reading = $reading !== '';
		if ($has_reading === FALSE) {
			$reading = $word;
		}

		$type = self::determineType($word, $reading, $part_of_speech);
		$takes_suru = preg_match('/takes the aux\. verb suru/i', $part_of_speech) === 1;
		if (($type === NULL && $takes_suru === TRUE) || ($type === self::TYPE_SURU && preg_match('/(する|為る)$/u', $word) === 0)) {
			//a noun that takes する (勉強) conjugates as 勉強する
			$word .= 'する';
			$reading .= 'する';
			$type = self::TYPE_SURU;
		}
		if ($type === NULL) {
			throw new \InvalidArgumentException('Only verbs and adjectives can be conjugated');
		}

		$result = self::buildTable($word, $reading, $has_reading, $type, $part_of_speech);
		$result['alternatives'] = array();
		if ($takes_suru === TRUE && $type !== self::TYPE_SURU) {
			//a word of another class that also takes する (心配 is a na-adjective) gets the する table as well
			$result['alternatives'][] = self::buildTable($word . 'する', $reading . 'する', $has_reading, self::TYPE_SURU, $part_of_speech);
		}
		return $result;
	}

	private static function buildForms($base, $type, $variant) : array {
		switch ($type) {
			case self::TYPE_GODAN:
				return self::buildGodan($base, $variant);
			case self::TYPE_ICHIDAN:
				return self::buildIchidan($base, $variant);
			case self::TYPE_SURU:
				return self::buildSuru($base, $variant);
			case self::TYPE_KURU:
				return self::buildKuru($base);
			case self::TYPE_I_ADJECTIVE:
				return self::buildIAdjective($base, $variant);
			default:
				return self::buildNaAdjective($base);
		}
	}

	private static function buildGodan($base, $variant) : array {
		$last = self::getLastCharacter($base);
		$stem = self::removeLastCharacter($base);
		$row = self::GODAN_ROWS[$last];

		//te / ta forms depend on the final syllable, with 行く and the うて verbs (問う, 請う, 乞う, 恋う, 訪う) irregular
		if ($variant === self::VARIANT_IKU) {
			//行く is 行って; its reading ゆく borrows いって
			$te = preg_replace('/ゆ$/u', 'い', $stem) . 'って';
			$ta = preg_replace('/ゆ$/u', 'い', $stem) . 'った';
		} else if (in_array($base, array('問う', '請う', '乞う', '恋う', '訪う', 'とう', 'こう'), TRUE) === TRUE) {
			$te = $base . 'て';
			$ta = $base . 'た';
		} else if ($last === 'く') {
			$te = $stem . 'いて';
			$ta = $stem . 'いた';
		} else if ($last === 'ぐ') {
			$te = $stem . 'いで';
			$ta = $stem . 'いだ';
		} else if ($last === 'す') {
			$te = $stem . 'して';
			$ta = $stem . 'した';
		} else if ($last === 'う' || $last === 'つ' || $last === 'る') {
			$te = $stem . 'って';
			$ta = $stem . 'った';
		} else {
			$te = $stem . 'んで';
			$ta = $stem . 'んだ';
		}

		//the honorific -aru verbs (下さる, いらっしゃる) drop the り of the polite stem and imperative: くださいます, ください
		$polite = $stem . $row['i'];
		$imperative = $stem . $row['e'];
		if ($variant === self::VARIANT_ARU_HONORIFIC) {
			$polite = $stem . 'い';
			$imperative = $stem . 'い';
		}
		//ある has no あらない: its negative is ない
		$negative = $stem . $row['a'];
		if ($variant === self::VARIANT_ARU) {
			$negative = preg_replace('/(ある|有る|在る)$/u', '', $base);
		}

		return array(
			self::buildRow('Non-past', $base, $negative . 'ない'),
			self::buildRow('Non-past, polite', $polite . 'ます', $polite . 'ません'),
			self::buildRow('Past', $ta, $negative . 'なかった'),
			self::buildRow('Past, polite', $polite . 'ました', $polite . 'ませんでした'),
			self::buildRow('Te-form', $te, $negative . 'なくて'),
			self::buildRow('Potential', $stem . $row['e'] . 'る', $stem . $row['e'] . 'ない'),
			self::buildRow('Passive', $stem . $row['a'] . 'れる', $stem . $row['a'] . 'れない'),
			self::buildRow('Causative', $stem . $row['a'] . 'せる', $stem . $row['a'] . 'せない'),
			self::buildRow('Causative passive', $stem . $row['a'] . 'せられる', $stem . $row['a'] . 'せられない'),
			self::buildRow('Imperative', $imperative, $base . 'な'),
			self::buildRow('Volitional', $stem . $row['o'] . 'う', ''),
			self::buildRow('Conditional (ば)', $stem . $row['e'] . 'ば', $negative . 'なければ'),
			self::buildRow('Conditional (たら)', $ta . 'ら', $negative . 'なかったら'),
		);
	}

	private static function buildIAdjective($base, $variant) : array {
		$stem = self::removeLastCharacter($base);
		if ($variant === self::VARIANT_II && preg_match('/(いい|イイ)$/u', $base) === 1) {
			//いい and its compounds (格好いい) conjugate on よ: よくない, 格好よかった
			$stem = self::removeLastCharacter($stem) . 'よ';
		}
		return array(
			self::buildRow('Non-past', $base, $stem . 'くない'),
			self::buildRow('Non-past, polite', $base . 'です', $stem . 'くないです'),
			self::buildRow('Past', $stem . 'かった', $stem . 'くなかった'),
			self::buildRow('Past, polite', $stem . 'かったです', $stem . 'くなかったです'),
			self::buildRow('Te-form', $stem . 'くて', $stem . 'くなくて'),
			self::buildRow('Adverbial', $stem . 'く', ''),
			self::buildRow('Conditional (ば)', $stem . 'ければ', $stem . 'くなければ'),
			self::buildRow('Conditional (たら)', $stem . 'かったら', $stem . 'くなかったら'),
			self::buildRow('Volitional', $stem . 'かろう', ''),
		);
	}

	private static function buildIchidan($base, $variant) : array {
		$stem = self::removeLastCharacter($base);
		$conjugating_stem = $stem;
		if ($variant === self::VARIANT_ZURU) {
			//信ずる conjugates as 信じる (信じない, 信じます) except for the dictionary form and 信ずれば
			$conjugating_stem = self::removeLastCharacter($stem) . 'じ';
		}
		$imperative = $conjugating_stem . 'ろ';
		if ($variant === self::VARIANT_KURERU) {
			//くれる is the one ichidan verb whose imperative has no ろ
			$imperative = $stem;
		}
		return array(
			self::buildRow('Non-past', $base, $conjugating_stem . 'ない'),
			self::buildRow('Non-past, polite', $conjugating_stem . 'ます', $conjugating_stem . 'ません'),
			self::buildRow('Past', $conjugating_stem . 'た', $conjugating_stem . 'なかった'),
			self::buildRow('Past, polite', $conjugating_stem . 'ました', $conjugating_stem . 'ませんでした'),
			self::buildRow('Te-form', $conjugating_stem . 'て', $conjugating_stem . 'なくて'),
			self::buildRow('Potential', $conjugating_stem . 'られる', $conjugating_stem . 'られない'),
			self::buildRow('Passive', $conjugating_stem . 'られる', $conjugating_stem . 'られない'),
			self::buildRow('Causative', $conjugating_stem . 'させる', $conjugating_stem . 'させない'),
			self::buildRow('Causative passive', $conjugating_stem . 'させられる', $conjugating_stem . 'させられない'),
			self::buildRow('Imperative', $imperative, $base . 'な'),
			self::buildRow('Volitional', $conjugating_stem . 'よう', ''),
			self::buildRow('Conditional (ば)', $stem . 'れば', $conjugating_stem . 'なければ'),
			self::buildRow('Conditional (たら)', $conjugating_stem . 'たら', $conjugating_stem . 'なかったら'),
		);
	}

	private static function buildKuru($base) : array {
		//written in kana the stem changes (きます, こない, くる); written 来る the kanji hides it
		$ku = self::removeLastCharacter($base);
		$ki = $ku;
		$ko = $ku;
		if (self::getLastCharacter($ku) === 'く') {
			$ki = self::removeLastCharacter($ku) . 'き';
			$ko = self::removeLastCharacter($ku) . 'こ';
		}
		return array(
			self::buildRow('Non-past', $base, $ko . 'ない'),
			self::buildRow('Non-past, polite', $ki . 'ます', $ki . 'ません'),
			self::buildRow('Past', $ki . 'た', $ko . 'なかった'),
			self::buildRow('Past, polite', $ki . 'ました', $ki . 'ませんでした'),
			self::buildRow('Te-form', $ki . 'て', $ko . 'なくて'),
			self::buildRow('Potential', $ko . 'られる', $ko . 'られない'),
			self::buildRow('Passive', $ko . 'られる', $ko . 'られない'),
			self::buildRow('Causative', $ko . 'させる', $ko . 'させない'),
			self::buildRow('Causative passive', $ko . 'させられる', $ko . 'させられない'),
			self::buildRow('Imperative', $ko . 'い', $base . 'な'),
			self::buildRow('Volitional', $ko . 'よう', ''),
			self::buildRow('Conditional (ば)', $ku . 'れば', $ko . 'なければ'),
			self::buildRow('Conditional (たら)', $ki . 'たら', $ko . 'なかったら'),
		);
	}

	private static function buildNaAdjective($base) : array {
		return array(
			self::buildRow('Non-past', $base . 'だ', $base . 'ではない'),
			self::buildRow('Non-past, polite', $base . 'です', $base . 'ではありません'),
			self::buildRow('Past', $base . 'だった', $base . 'ではなかった'),
			self::buildRow('Past, polite', $base . 'でした', $base . 'ではありませんでした'),
			self::buildRow('Te-form', $base . 'で', $base . 'ではなくて'),
			self::buildRow('Adverbial', $base . 'に', ''),
			self::buildRow('Conditional (なら)', $base . 'なら', $base . 'でなければ'),
			self::buildRow('Conditional (たら)', $base . 'だったら', $base . 'ではなかったら'),
			self::buildRow('Volitional', $base . 'だろう', ''),
		);
	}

	private static function buildRow($form, $affirmative, $negative) : array {
		return array('form' => $form, 'affirmative' => $affirmative, 'negative' => $negative);
	}

	private static function buildSuru($base, $variant) : array {
		$stem = preg_replace('/(する|為る)$/u', '', $base);
		$potential = $stem . 'でき';
		if ($variant === self::VARIANT_SURU_SPECIAL || $variant === self::VARIANT_SURU_SPECIAL_SA) {
			//single kanji + する (愛する, 達する) has the godan potential 愛せる, not 愛できる
			$potential = $stem . 'せ';
		}
		$negative = $stem . 'し';
		if ($variant === self::VARIANT_SURU_SPECIAL_SA) {
			//愛する has the negative of 愛す, 愛さない; 達する and 関する keep しない
			$negative = $stem . 'さ';
		}
		return array(
			self::buildRow('Non-past', $base, $negative . 'ない'),
			self::buildRow('Non-past, polite', $stem . 'します', $stem . 'しません'),
			self::buildRow('Past', $stem . 'した', $negative . 'なかった'),
			self::buildRow('Past, polite', $stem . 'しました', $stem . 'しませんでした'),
			self::buildRow('Te-form', $stem . 'して', $negative . 'なくて'),
			self::buildRow('Potential', $potential . 'る', $potential . 'ない'),
			self::buildRow('Passive', $stem . 'される', $stem . 'されない'),
			self::buildRow('Causative', $stem . 'させる', $stem . 'させない'),
			self::buildRow('Causative passive', $stem . 'させられる', $stem . 'させられない'),
			self::buildRow('Imperative', $stem . 'しろ', $base . 'な'),
			self::buildRow('Volitional', $stem . 'しよう', ''),
			self::buildRow('Conditional (ば)', $stem . 'すれば', $negative . 'なければ'),
			self::buildRow('Conditional (たら)', $stem . 'したら', $negative . 'なかったら'),
		);
	}

	private static function buildTable($word, $reading, $has_reading, $type, $part_of_speech) : array {
		if (self::isValidEnding($word, $type) === FALSE || self::isValidEnding($reading, $type) === FALSE) {
			throw new \InvalidArgumentException('The word or its reading is not the dictionary form of this type of word');
		}
		if ($type === self::TYPE_GODAN && self::getLastCharacter($word) !== self::getLastCharacter($reading)) {
			throw new \InvalidArgumentException('The word and its reading do not have the same ending');
		}

		$variant = self::determineVariant($word, $reading, $has_reading, $type, $part_of_speech);
		$written = self::buildForms($word, $type, $variant);
		$spoken = self::buildForms($reading, $type, $variant);

		$inflections = array();
		foreach ($written as $index => $form) {
			$inflections[] = array(
				'form' => $form['form'],
				'affirmative' => $form['affirmative'],
				'negative' => $form['negative'],
				'affirmative_reading' => $spoken[$index]['affirmative'],
				'negative_reading' => $spoken[$index]['negative'],
			);
		}

		return array(
			'word' => $word,
			'reading' => $reading,
			'type' => $type,
			'type_label' => self::getTypeLabel($type, $word),
			'inflections' => $inflections,
		);
	}

	/**
	* Decide the word class from the part of speech, then from the spelling.
	* @param string $word
	* @param string $reading
	* @param string $part_of_speech
	* @return string|null One of the TYPE_ constants, or NULL when the word cannot be conjugated
	*/
	private static function determineType($word, $reading, $part_of_speech) : ?string {
		if ($part_of_speech === '') {
			return self::guessType($word, $reading);
		}
		if (in_array($part_of_speech, array(self::TYPE_GODAN, self::TYPE_I_ADJECTIVE, self::TYPE_ICHIDAN, self::TYPE_KURU, self::TYPE_NA_ADJECTIVE, self::TYPE_SURU), TRUE) === TRUE) {
			return $part_of_speech;
		}

		//JMdict part of speech text, and MeCab's conjugation classes; its サ変・−ズル (信ずる) conjugates as 信じる, see VARIANT_ZURU
		if (preg_match('/ichidan|一段|サ変・.?ズル/iu', $part_of_speech) === 1) {
			return self::TYPE_ICHIDAN;
		}
		if (preg_match('/kuru verb|カ変/iu', $part_of_speech) === 1) {
			return self::TYPE_KURU;
		}
		if (preg_match('/suru verb|サ変・/iu', $part_of_speech) === 1) {
			return self::TYPE_SURU;
		}
		//MeCab tags する and くる as 五段 when they stand alone, and 持って来る by its first word (持つ)
		if (preg_match('/五段/u', $part_of_speech) === 1) {
			if ($word === 'する' || $word === '為る') {
				return self::TYPE_SURU;
			}
			if (self::guessType($word, $reading) === self::TYPE_KURU) {
				return self::TYPE_KURU;
			}
		}
		//a 'su verb - precursor to the modern suru' (愛す) conjugates as a godan verb with a す ending (愛さない), not as
		//a suru verb; the archaic nidan and yodan classes are not read as godan, so a word that has only those is left to
		//the archaic check below (受く has no modern table), while one with a modern class too (得る) matches it above
		if (preg_match('/godan|su verb - precursor|五段/iu', $part_of_speech) === 1) {
			return self::TYPE_GODAN;
		}
		if (preg_match('/keiyodoshi|adjectival noun|na-adjective|形状詞|形容動詞/iu', $part_of_speech) === 1) {
			return self::TYPE_NA_ADJECTIVE;
		}
		if (preg_match('/keiyoushi|^adjective \(|i-adjective|yoi\/ii class/i', $part_of_speech) === 1) {
			return self::TYPE_I_ADJECTIVE;
		}

		//text that names no conjugation class above is an auxiliary (ます), a noun that takes する (勉強), an expression, a
		//'taru' adjective, an interjection (感動詞, which contains 動詞) or an archaic class; none of these conjugate as a verb
		if (preg_match('/auxiliary|suffix|prefix|expression|noun|particle|copula|unspecified|archaic|\'taru\'|助動詞|感動詞|四段・|[上下]二・|ラ変/iu', $part_of_speech) === 1) {
			return NULL;
		}

		//only "verb" or "adjective": the spelling has to tell the class
		$type = self::guessType($word, $reading);
		if (preg_match('/adjective|形容詞/iu', $part_of_speech) === 1) {
			if ($type === self::TYPE_I_ADJECTIVE) {
				return self::TYPE_I_ADJECTIVE;
			}
			return self::TYPE_NA_ADJECTIVE;
		}
		if (preg_match('/verb(?!ial)|動詞/iu', $part_of_speech) === 1 && preg_match('/adverb/i', $part_of_speech) === 0 && $type !== self::TYPE_I_ADJECTIVE && $type !== self::TYPE_NA_ADJECTIVE) {
			return $type;
		}
		return NULL;
	}

	/**
	* Pick out the irregular members of a word class from the JMdict part of speech, then from the spelling.
	* @param string $word
	* @param string $reading
	* @param bool $has_reading FALSE when the reading was not given and is a copy of the word
	* @param string $type One of the TYPE_ constants
	* @param string $part_of_speech
	* @return string One of the VARIANT_ constants
	*/
	private static function determineVariant($word, $reading, $has_reading, $type, $part_of_speech) : string {
		switch ($type) {
			case self::TYPE_GODAN:
				if (preg_match('/iku\/yuku|カ行促音便/iu', $part_of_speech) === 1 || preg_match('/行く$/u', $word) === 1 || preg_match('/(^|[てで])いく$|^ゆく$/u', $reading) === 1) {
					return self::VARIANT_IKU;
				}
				if (preg_match('/-aru special class|五段・ラ行特殊/iu', $part_of_speech) === 1 || preg_match('/(くださる|いらっしゃる|なさる|おっしゃる|ござる)$/u', $reading) === 1 || preg_match('/(下さる|為さる|仰る|御座る)$/u', $word) === 1) {
					return self::VARIANT_ARU_HONORIFIC;
				}
				if (preg_match('/(^|[がでのはも])(ある|有る|在る)$/u', $word) === 1 || (preg_match('/irregular verb/i', $part_of_speech) === 1 && preg_match('/(ある|有る|在る)$/u', $word) === 1)) {
					return self::VARIANT_ARU;
				}
				return self::VARIANT_NONE;
			case self::TYPE_ICHIDAN:
				if (preg_match('/ずる$/u', $reading) === 1) {
					return self::VARIANT_ZURU;
				}
				if (preg_match('/kureru special class/i', $part_of_speech) === 1 || $word === 'くれる' || $word === '呉れる') {
					return self::VARIANT_KURERU;
				}
				return self::VARIANT_NONE;
			case self::TYPE_SURU:
				if (preg_match('/suru verb|aux\. verb suru/i', $part_of_speech) === 1) {
					$is_special = preg_match('/suru verb - special class/i', $part_of_speech) === 1;
				} else {
					$is_special = preg_match('/^[々㐀-䶿一-鿿]する$/u', $word) === 1 && preg_match(self::PATTERN_SURU_REGULAR, $word) === 0;
				}
				if ($is_special === FALSE) {
					return self::VARIANT_NONE;
				}
				if (preg_match('/[っんッン]する$/u', $reading) === 1 || ($has_reading === FALSE && preg_match(self::PATTERN_SURU_SPECIAL_SHI, $word) === 1)) {
					return self::VARIANT_SURU_SPECIAL;
				}
				return self::VARIANT_SURU_SPECIAL_SA;
			case self::TYPE_I_ADJECTIVE:
				if (preg_match('/yoi\/ii class/i', $part_of_speech) === 1 || preg_match('/(^|[々㐀-䶿一-鿿]|の|が|かっこ|カッコ|かっこう|もち|気持ち|ちょうど)(いい|イイ)$|[良好善]い$/u', $word) === 1) {
					return self::VARIANT_II;
				}
				return self::VARIANT_NONE;
			default:
				return self::VARIANT_NONE;
		}
	}

	private static function getLastCharacter($text) : string {
		preg_match('/.$/us', $text, $matches);
		if (count($matches) === 0) {
			return '';
		}
		return $matches[0];
	}

	private static function getTypeLabel($type, $word) : string {
		switch ($type) {
			case self::TYPE_GODAN:
				return 'Godan verb';
			case self::TYPE_ICHIDAN:
				return 'Ichidan verb';
			case self::TYPE_SURU:
				if ($word === 'する' || $word === '為る') {
					return 'Irregular verb (する)';
				}
				return 'Suru verb';
			case self::TYPE_KURU:
				return 'Irregular verb (来る)';
			case self::TYPE_I_ADJECTIVE:
				return 'I-adjective';
			default:
				return 'Na-adjective';
		}
	}

	/**
	* Work out the word class from the spelling alone. Most words are clear, but some are not: きる is ichidan as 着る and
	* godan as 切る, and a na-adjective looks like any noun.
	* @param string $word
	* @param string $reading
	* @return string|null One of the TYPE_ constants, or NULL when the spelling does not tell
	*/
	private static function guessType($word, $reading) : ?string {
		if (preg_match('/[いイ]$/u', $word) === 1) {
			if (preg_match(self::PATTERN_NA_ADJECTIVE, $word) === 1 || preg_match(self::PATTERN_NA_ADJECTIVE, $reading) === 1) {
				return self::TYPE_NA_ADJECTIVE;
			}
			return self::TYPE_I_ADJECTIVE;
		}
		if (array_key_exists(self::getLastCharacter($word), self::GODAN_ROWS) === FALSE) {
			return NULL;
		}

		//irregular verbs, judged on the written form: 刷る is read する and 譲る ゆずる, and both are godan
		if (preg_match('/(する|為る)$/u', $word) === 1) {
			if (preg_match(self::PATTERN_GODAN_SURU, $word) === 1) {
				return self::TYPE_GODAN;
			}
			return self::TYPE_SURU;
		}
		if (preg_match('/[々㐀-䶿一-鿿ん]ずる$/u', $word) === 1 && preg_match(self::PATTERN_GODAN_ZURU, $word) === 0) {
			return self::TYPE_ICHIDAN; //信ずる conjugates as 信じる, see VARIANT_ZURU
		}
		if (preg_match('/出[来來]る$/u', $word) === 1) {
			return self::TYPE_ICHIDAN;
		}
		if (preg_match('/[来來]る$|(^|[てで])くる$/u', $word) === 1 && preg_match('/([来來]|く)る$/u', $reading) === 1) {
			return self::TYPE_KURU;
		}

		//verbs ending in -iru / -eru are usually ichidan
		if (preg_match(self::PATTERN_GODAN_KANA, $word) === 1 || preg_match(self::PATTERN_GODAN_KANJI, $word) === 1) {
			return self::TYPE_GODAN;
		}
		if (preg_match('/[いきしちにひみりぎじぢびぴえけせてねへめれげぜでべぺ]る$/u', self::katakanaToHiragana($reading)) === 1) {
			return self::TYPE_ICHIDAN;
		}
		if ($word === $reading && preg_match(self::PATTERN_ICHIDAN_KANJI, $word) === 1) {
			return self::TYPE_ICHIDAN;
		}
		return self::TYPE_GODAN;
	}

	private static function isValidEnding($text, $type) : bool {
		switch ($type) {
			case self::TYPE_GODAN:
				return array_key_exists(self::getLastCharacter($text), self::GODAN_ROWS);
			case self::TYPE_ICHIDAN:
				return preg_match('/.る$/us', $text) === 1;
			case self::TYPE_SURU:
				return preg_match('/(する|為る)$/u', $text) === 1;
			case self::TYPE_KURU:
				return preg_match('/(来る|來る|くる)$/u', $text) === 1;
			case self::TYPE_I_ADJECTIVE:
				return preg_match('/.[いイ]$/us', $text) === 1;
			default:
				return TRUE;
		}
	}

	private static function katakanaToHiragana($text) : string {
		$katakana = preg_split('//u', 'ァアィイゥウェエォオカガキギクグケゲコゴサザシジスズセゼソゾタダチヂッツヅテデトドナニヌネノハバパヒビピフブプヘベペホボポマミムメモャヤュユョヨラリルレロヮワヰヱヲンヴ', -1, PREG_SPLIT_NO_EMPTY);
		$hiragana = preg_split('//u', 'ぁあぃいぅうぇえぉおかがきぎくぐけげこごさざしじすずせぜそぞただちぢっつづてでとどなにぬねのはばぱひびぴふぶぷへべぺほぼぽまみむめもゃやゅゆょよらりるれろゎわゐゑをんゔ', -1, PREG_SPLIT_NO_EMPTY);
		return strtr($text, array_combine($katakana, $hiragana));
	}

	private static function removeLastCharacter($text) : string {
		return preg_replace('/.$/us', '', $text);
	}

	private static function trimText($text) : string {
		//the result is NULL, and so an empty string here, when the text is not valid UTF-8
		return (string) preg_replace('/^[\s\x{3000}\x{FEFF}]+|[\s\x{3000}\x{FEFF}]+$/u', '', (string) $text);
	}

}
