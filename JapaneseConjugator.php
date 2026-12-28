<?php

/**
* Conjugation tables for Japanese verbs and adjectives, in one file with no dependencies (no other library, no mbstring).
* japanese-conjugator-js is the same library in JavaScript: it takes the same arguments and returns the same result, so
* change them together.
*
* $table = JapaneseConjugator::conjugate('食べる', 'たべる');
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
	const VARIANT_UTE = 'ute'; //問う, 請う, 乞う, 恋う, and 訪う read とう: 問うて, not 問って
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
	const PATTERN_GODAN_KANA = '/^(あざける|あせる|いじる|いびる|うらぎる|うねる|おちいる|おもいきる|かぎる|かじる|きしる|くぎる|くつがえる|くねる|ける|コピる|さえぎる|しくじる|しげる|しゃべる|しる|すべる|せびる|そしる|ダベる|だべる|ちぎる|ちる|つねる|トチる|とちる|なじる|にぎる|ねじる|ねそべる|ののしる|はいる|はしる|はりきる|ひっくりかえる|ひねる|ビビる|びびる|ひるがえる|へる|ほじる|ほてる|ほとばしる|まいる|まじる|みなぎる|むしる|めいる|もじる|やじる|よこぎる|よみがえる|わかがえる|わりきる)$|(かじ|しゃべ|たぎ|ちぎ|ちゃべ|つね|にじ|ひね|むし|もじ|よぎ|よじ|をひ|[にみい]ふけ|がすべ)る$|[イキギシジチニヒビピミリ]る$/u'; //ending in -iru or -eru, but godan, with their compounds (引きちぎる) and slang written in katakana (ポチる)
	const PATTERN_GODAN_KANJI = '/([切斬伐入要煎炒返帰還孵知走奔疾趨齧噛嚙囓握散減捻耽毟陥頻抓捩練煉錬滑茂繁限反穿遮滾蹴翻照縊焦覆弄罵嘲耳湿喋競蘇甦参詣詰漲迸軋誹謗阿侍契猛哮痴畝翔]|[混交雑穿]じ|見くび|耽け|寝そべ|曲がりくね|野次|脂ぎ|駄弁|拉致|拒否|詐欺|湿気|裏目|[剪截躙陰])る$|[々㐀-䶿一-鿿].*[いきぎしじちにびみりえけげせてねべめれ]きる$/u'; //the same, written with kanji, and any verb with きる added: 読みきる
	const PATTERN_GODAN_SURU = '/(^|を)(あてこ|か|こ|さ|す|な|なでさ|ゆ|当てこ|揺|撫でさ)する$/u'; //ending in する, but godan: こする
	const PATTERN_GODAN_ZURU = '/(上|引)ずる$/u'; //ending in kanji + ずる, but godan: 上ずる
	const PATTERN_ICHIDAN_KANJI = '/[見観視診看着寝寐得出似煮居射鋳経干]る$|(洒落|巫山戯)る$/u'; //no kana between the kanji and る to show the -iru or -eru
	const PATTERN_NA_ADJECTIVE = '/(嫌い|きらい|ぎらい|きれい|ぎれい|違い|幸い|さいわい|ていねい|とくい|みたい|ゆうめい|ぞんざい|ドライ)$/u'; //ending in い, but na-adjectives
	const PATTERN_NA_ADJECTIVE_WORD = '/^(いろいろ|おしゃれ|お洒落|かわいそう|げんき|さまざま|しずか|しんせつ|じょうず|すき|たいせつ|たいへん|たくさん|だいじょうぶ|だいすき|だめ|にぎやか|のんき|ひま|ふしぎ|ふべん|へた|べんり|まじめ|まっすぐ|まれ|めちゃくちゃ|わがまま|わずか|エレガント|クール|シック|シンプル|スマート|ソフト|ハンサム|ハード|ホット|モダン|ユニーク|リアル|ルーズ|ロマンチック|一様|一生懸命|一般的|丁寧|丈夫|上品|上手|上等|下品|下手|不便|不公平|不利|不可|不可欠|不吉|不器用|不安|不平|不幸|不当|不思議|不明|不正|不満|不潔|不自由|不要|不規則|不調|不足|不運|中途半端|主要|久しぶり|乱暴|余分|余計|便利|偉大|健全|健在|偶然|僅か|優位|優秀|優美|元気|公平|公正|共通|円満|円滑|冷淡|冷酷|冷静|几帳面|切実|利口|勇敢|勤勉|十分|半端|卑怯|単一|単純|単調|危険|厄介|厳か|厳密|厳重|可哀想|可哀相|可能|同じ|同一|同様|同等|呑気|善良|器用|困難|固有|地味|垂直|壮大|変|多忙|多様|夢中|大げさ|大丈夫|大事|大切|大変|大好き|大幅|大柄|大胆|大雑把|失礼|奇妙|好き|好調|妙|妥当|婉曲|嫌|孤独|安全|安易|安静|完全|完璧|容易|密か|密接|寛容|対等|小柄|巧み|巧妙|巨大|平ら|平凡|平和|平気|平等|平行|幸せ|幸福|幸運|弱気|強力|強引|強気|強烈|強硬|当たり前|得意|得手|微か|微妙|必死|必要|忠実|快適|怠慢|急|急激|急速|悲惨|惨め|愉快|意地悪|意外|愚か|慎重|憂鬱|手ごろ|手軽|手頃|敏感|新た|新鮮|明朗|明白|明瞭|明確|普通|暇|曖昧|有利|有力|有効|有名|有望|有益|有能|朗らか|未熟|本当|本気|柔軟|格別|案外|極端|楽|様々|正常|正式|正当|正直|正確|正規|残念|残酷|気の毒|気楽|気さく|気軽|水平|永久|永遠|沢山|活発|派手|深刻|清潔|温和|温暖|満足|滅茶苦茶|滑稽|無事|無効|無口|無念|無意味|無数|無理|無知|無能|無邪気|無難|無駄|熱心|物騒|特別|特有|特殊|独特|独自|猛烈|率直|生意気|生真面目|異常|疎か|痛切|的確|皮肉|盛ん|盛大|直接|真っ暗|真っ白|真っ直ぐ|真っ赤|真っ青|真剣|真面目|短気|確か|確実|神秘的|神聖|稀|積極的|窮屈|立派|簡単|簡潔|簡素|粋|粗末|精密|精巧|純粋|素敵|素朴|素直|細か|結構|綺麗|緊急|肝心|膨大|臆病|自在|自然|自由|良好|色々|苦手|莫大|華奢|華美|著名|虚ろ|複雑|見事|規則的|親切|誠実|謙虚|豊か|豊富|豪華|貧乏|貧困|貧弱|貴重|賢明|質素|贅沢|身近|軽快|軽率|迅速|迷惑|退屈|逆|透明|過剰|過多|達者|適切|適度|適当|邪魔|重大|重要|鈍感|陰気|陽気|雑|露骨|静か|面倒|順調|頑丈|頑固|頻繁|駄目|高価|高尚|高等|高級|高速|黄色)$|(^|[^い])[らや]か$|[^目]的$|のよう$|[なよ]さそう$/u'; //the common na-adjectives, and the endings most of the others have: 穏やか, 滑らか, 積極的
	const PATTERN_SURU_REGULAR = '/[仇価位値凸与唾噂境屯得心恋損旅暇楽汗涙禊私糊組罪蓋視]する$/u'; //single kanji + する that conjugates like 勉強する: 損する
	const PATTERN_SURU_SPECIAL_SHI = '/[佚僭偏冠列卒印反叛合喫圧失存察宣屈必扮接撰欲歿没決淫渇滅瀕熟熱発産律徹節絶結緘罰脱讃讒貧賛謁達逸鈍閲関面験検]する$/u'; //single kanji whose reading ends in っ or ん, used when the reading is not given: 達しない

	/**
	* Build every conjugation of a verb or adjective.
	* @param string $word The dictionary form, usually with kanji (食べる)
	* @param string $reading The dictionary form in kana (たべる). When empty, the readings in the result repeat the written forms
	* @param string $type One of the TYPE_ constants. When empty, the type is worked out from the spelling, which cannot settle
	* every word: きる is ichidan as 着る and godan as 切る
	* @return array array('word' => ..., 'reading' => ..., 'type' => ..., 'type_label' => ..., 'inflections' =>
	* array(array('form', 'affirmative', 'negative', 'affirmative_reading', 'negative_reading'))). A form that does not exist
	* is ''
	* @throws \InvalidArgumentException When the word is not a verb or adjective, its ending does not fit its type, or the type
	* is not one of the TYPE_ constants
	*/
	public static function conjugate($word, $reading = '', $type = '') : array {
		$word = self::trimText($word);
		$reading = self::katakanaToHiragana(self::trimText($reading));
		$type = self::trimText($type);
		if ($word === '') {
			throw new \InvalidArgumentException('A word is required');
		}
		$has_reading = $reading !== '';
		if ($has_reading === FALSE) {
			$reading = $word;
		}

		if ($type === '') {
			$type = self::guessType($word, $reading);
			if ($type === NULL) {
				throw new \InvalidArgumentException('The type of this word is not clear from its spelling: pass the type if it is a verb or adjective');
			}
		} else if (in_array($type, array(self::TYPE_GODAN, self::TYPE_I_ADJECTIVE, self::TYPE_ICHIDAN, self::TYPE_KURU, self::TYPE_NA_ADJECTIVE, self::TYPE_SURU), TRUE) === FALSE) {
			throw new \InvalidArgumentException('The type is not one of godan, i_adjective, ichidan, kuru, na_adjective, suru');
		}
		if ($type === self::TYPE_SURU && preg_match('/(する|為る)$/u', $word) === 0) {
			//a noun that takes する (勉強) conjugates as 勉強する
			$word .= 'する';
			$reading .= 'する';
		}
		return self::buildTable($word, $reading, $has_reading, $type);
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
		} else if ($variant === self::VARIANT_UTE) {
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

	private static function buildTable($word, $reading, $has_reading, $type) : array {
		if (self::isValidEnding($word, $type) === FALSE || self::isValidEnding($reading, $type) === FALSE) {
			throw new \InvalidArgumentException('The word or its reading is not the dictionary form of this type of word');
		}
		if ($type === self::TYPE_GODAN && self::getLastCharacter($word) !== self::getLastCharacter($reading)) {
			throw new \InvalidArgumentException('The word and its reading do not have the same ending');
		}

		$variant = self::determineVariant($word, $reading, $has_reading, $type);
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
	* Pick out the irregular members of a word class from the spelling.
	* @param string $word
	* @param string $reading
	* @param bool $has_reading FALSE when the reading was not given and is a copy of the word
	* @param string $type One of the TYPE_ constants
	* @return string One of the VARIANT_ constants
	*/
	private static function determineVariant($word, $reading, $has_reading, $type) : string {
		switch ($type) {
			case self::TYPE_GODAN:
				if (preg_match('/([行逝往]|ゆ)く$/u', $word) === 1 || preg_match('/[いゆ]く$/u', $reading) === 1) {
					return self::VARIANT_IKU;
				}
				if (preg_match('/(くださる|らっしゃる|なさる|おっしゃる|ござる)$/u', $reading) === 1 || preg_match('/(下さる|為さる|仰る|御座る)$/u', $word) === 1) {
					return self::VARIANT_ARU_HONORIFIC;
				}
				if (preg_match('/(ある|有る|在る)$/u', $word) === 1) {
					return self::VARIANT_ARU;
				}
				if (preg_match('/[問請乞恋訪]う$/u', $word) === 1 && preg_match('/おとなう$/u', $reading) === 0) {
					return self::VARIANT_UTE; //訪う read おとなう is regular: 訪って
				}
				if (preg_match('/(^|を|に)(とう|こう)$/u', $word) === 1) {
					return self::VARIANT_UTE; //the same verbs written in kana, alone or after a particle (ゆるしをこう, つみにとう)
				}
				return self::VARIANT_NONE;
			case self::TYPE_ICHIDAN:
				if (preg_match('/ずる$/u', $reading) === 1) {
					return self::VARIANT_ZURU;
				}
				if (preg_match('/(^|[てでを])くれる$|呉れる$/u', $word) === 1) {
					return self::VARIANT_KURERU;
				}
				return self::VARIANT_NONE;
			case self::TYPE_SURU:
				//a single kanji with する, alone or at the end of a phrase: 愛する, 功を奏する
				if (preg_match('/(^|相|[をにとく])[々㐀-䶿一-鿿]する$/u', $word) === 0 || preg_match(self::PATTERN_SURU_REGULAR, $word) === 1) {
					return self::VARIANT_NONE;
				}
				if (preg_match('/[っんッン]する$/u', $reading) === 1 || ($has_reading === FALSE && preg_match(self::PATTERN_SURU_SPECIAL_SHI, $word) === 1)) {
					return self::VARIANT_SURU_SPECIAL;
				}
				return self::VARIANT_SURU_SPECIAL_SA;
			case self::TYPE_I_ADJECTIVE:
				if (preg_match('/(^|[々㐀-䶿一-鿿]|[のがにば]|[てで]も|かっこ|カッコ|かっこう|持ち|もち|ちょうど)(いい|イイ)$|[良好善]い$/u', $word) === 1) {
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
		if (preg_match('/[いイぃ]$/u', $word) === 1) {
			if (preg_match(self::PATTERN_NA_ADJECTIVE, $word) === 1 || preg_match(self::PATTERN_NA_ADJECTIVE, $reading) === 1) {
				return self::TYPE_NA_ADJECTIVE;
			}
			return self::TYPE_I_ADJECTIVE;
		}
		if (preg_match(self::PATTERN_NA_ADJECTIVE_WORD, $word) === 1) {
			return self::TYPE_NA_ADJECTIVE;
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
		//くる after て, に, が or と is 来る (頭にくる), but not in 皮肉る written ひにくる
		if (preg_match('/[来來]る$|(^|[てでがと]|[^ひ]に|頭|寄せ|迫り)くる$/u', $word) === 1 && preg_match('/([来來]|く)る$/u', $reading) === 1) {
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
				return preg_match('/.[いイぃ]$/us', $text) === 1;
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
