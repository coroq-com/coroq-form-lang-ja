<?php
use Coroq\Form\Lang\Ja\FormItem\KatakanaInput;
use Coroq\Form\Lang\Ja\Error\NotKatakanaError;
use Coroq\Form\Error\EmptyError;
use Coroq\Form\Error\TooLongError;
use Coroq\Form\Error\TooShortError;
use PHPUnit\Framework\TestCase;

class KatakanaInputTest extends TestCase {
  public static function setUpBeforeClass(): void {
    mb_substitute_character(0xFFFD);
  }

  // Constructor and setup
  public function testConstructorSetsMbConversionToCKV() {
    $input = new KatakanaInput();
    $input->setValue('あいう');
    $this->assertSame('アイウ', $input->getValue());
  }

  // Filter tests - conversion
  public function testFilterConvertsHiraganaToKatakana() {
    $input = new KatakanaInput();
    $input->setValue('あいうえお');
    $this->assertSame('アイウエオ', $input->getValue());
  }

  public function testFilterPreservesKatakana() {
    $input = new KatakanaInput();
    $input->setValue('カタカナ');
    $this->assertSame('カタカナ', $input->getValue());
  }

  public function testFilterConvertsMixedHiraganaKatakana() {
    $input = new KatakanaInput();
    $input->setValue('ひらがなとカタカナ');
    $this->assertSame('ヒラガナトカタカナ', $input->getValue());
  }

  public function testHiraganaWithDiacriticsConvertsCorrectly() {
    $input = new KatakanaInput();
    $input->setValue('ぎゃぎゅぎょ');
    $this->assertSame('ギャギュギョ', $input->getValue());
    $this->assertTrue($input->validate());
  }

  // Validation - acceptance
  public function testValidateAcceptsValidKatakana() {
    $input = new KatakanaInput();
    $input->setValue('カタカナ');
    $this->assertTrue($input->validate());
    $this->assertNull($input->getError());
  }

  public function testSmallKatakanaCharacters() {
    $input = new KatakanaInput();
    $input->setValue('ァィゥェォャュョヮ');
    $this->assertTrue($input->validate());
  }

  public function testKatakanaVu() {
    $input = new KatakanaInput();
    $input->setValue('ヴァヴィヴェヴォ');
    $this->assertTrue($input->validate());
  }

  // Validation - rejection
  public function testValidateRejectsAlphabetCharacters() {
    $input = new KatakanaInput();
    $input->setValue('Katakana');
    $this->assertFalse($input->validate());
    $this->assertInstanceOf(NotKatakanaError::class, $input->getError());
  }

  public function testValidateRejectsNumbers() {
    $input = new KatakanaInput();
    $input->setValue('カタカナ123');
    $this->assertFalse($input->validate());
    $this->assertInstanceOf(NotKatakanaError::class, $input->getError());
  }

  public function testValidateRejectsKanji() {
    $input = new KatakanaInput();
    $input->setValue('片仮名');
    $this->assertFalse($input->validate());
    $this->assertInstanceOf(NotKatakanaError::class, $input->getError());
  }

  public function testValidateRejectsSpaces() {
    $input = new KatakanaInput();
    $input->setValue('カタ カナ');
    $this->assertFalse($input->validate());
    $this->assertInstanceOf(NotKatakanaError::class, $input->getError());
  }

  // Empty handling
  public function testValidateEmptyRequiredField() {
    $input = (new KatakanaInput())->setRequired(true);
    $input->setValue('');
    $this->assertFalse($input->validate());
    $this->assertInstanceOf(EmptyError::class, $input->getError());
  }

  public function testValidateEmptyOptionalField() {
    $input = (new KatakanaInput())->setRequired(false);
    $input->setValue('');
    $this->assertTrue($input->validate());
    $this->assertNull($input->getError());
  }

  // getKatakana tests
  public function testGetKatakanaReturnsValueWhenValid() {
    $input = new KatakanaInput();
    $input->setValue('カタカナ');
    $this->assertSame('カタカナ', $input->getKatakana());
  }

  public function testGetKatakanaReturnsConvertedHiragana() {
    $input = new KatakanaInput();
    $input->setValue('ひらがな');
    $this->assertSame('ヒラガナ', $input->getKatakana());
  }

  public function testGetKatakanaReturnsNullWhenEmpty() {
    $input = new KatakanaInput();
    $input->setValue('');
    $this->assertNull($input->getKatakana());
  }

  public function testGetKatakanaReturnsNullWhenInvalid() {
    $input = new KatakanaInput();
    $input->setValue('Invalid123');
    $this->assertNull($input->getKatakana());
  }

  // getParsedValue tests
  public function testGetParsedValueReturnsSameAsGetKatakana() {
    $input = new KatakanaInput();
    $input->setValue('カタカナ');
    $this->assertSame($input->getKatakana(), $input->getParsedValue());
  }

  // TextInput integration
  public function testInheritsLengthValidationFromTextInput() {
    $input = (new KatakanaInput())->setMaxLength(5);
    $input->setValue('カタカナナナ');
    $this->assertFalse($input->validate());
    $this->assertInstanceOf(TooLongError::class, $input->getError());
  }

  public function testInheritsMinLengthValidationFromTextInput() {
    $input = (new KatakanaInput())->setMinLength(5);
    $input->setValue('カタ');
    $this->assertFalse($input->validate());
    $this->assertInstanceOf(TooShortError::class, $input->getError());
  }

  public function testKatakanaValidationRunsAfterLengthValidation() {
    $input = (new KatakanaInput())->setMaxLength(5);
    $input->setValue('Invalid');
    $this->assertFalse($input->validate());
    $this->assertInstanceOf(NotKatakanaError::class, $input->getError());
  }

  public function testInheritsTrimBehavior() {
    $input = new KatakanaInput();
    $input->setValue('　　カタカナ　　');
    $this->assertSame('カタカナ', $input->getValue());
  }

  // Unicode normalization
  public function testNfdDecomposedFormIsAccepted() {
    $input = new KatakanaInput();
    $nfd = "\u{30AB}\u{3099}"; // ガ in NFD
    $input->setValue($nfd);

    $this->assertTrue($input->validate());
    $this->assertSame('ガ', $input->getKatakana());
  }

  public function testMixedNfcAndNfdInSameStringIsAccepted() {
    $input = new KatakanaInput();
    $mixed = "\u{30AB}" . "\u{30AC}" . "\u{30AB}\u{3099}";
    $input->setValue($mixed);

    $this->assertTrue($input->validate());
    $this->assertSame('カガガ', $input->getKatakana());
  }

  public function testStandaloneDakutenIsAccepted() {
    $input = new KatakanaInput();
    $standalone = "\u{3099}";
    $input->setValue($standalone);

    // Known limitation: standalone combining marks are accepted
    $this->assertTrue($input->validate());
  }

  public function testInvalidCombiningMarkIsRejected() {
    $input = new KatakanaInput();
    $invalid = "\u{30AB}\u{0301}"; // カ + combining acute accent
    $input->setValue($invalid);

    $this->assertFalse($input->validate());
    $this->assertInstanceOf(NotKatakanaError::class, $input->getError());
  }

  public function testNormalizationWorksWithLengthValidation() {
    $input = (new KatakanaInput())->setMaxLength(3);
    $nfd = "\u{30AB}\u{3099}\u{30AB}\u{3099}\u{30AB}\u{3099}";
    $input->setValue($nfd);

    $this->assertTrue($input->validate());
    $this->assertSame('ガガガ', $input->getKatakana());
  }

  // State management
  public function testClearResetsValue() {
    $input = new KatakanaInput();
    $input->setValue('カタカナ');
    $input->clear();
    $this->assertTrue($input->isEmpty());
  }

  public function testClearResetsError() {
    $input = new KatakanaInput();
    $input->setValue('Invalid');
    $input->validate();
    $this->assertInstanceOf(NotKatakanaError::class, $input->getError());

    $input->clear();
    $this->assertNull($input->getError());
  }

  public function testSetValueClearsError() {
    $input = new KatakanaInput();
    $input->setValue('Invalid');
    $input->validate();
    $this->assertInstanceOf(NotKatakanaError::class, $input->getError());

    $input->setValue('カタカナ');
    $this->assertNull($input->getError());
  }
}
