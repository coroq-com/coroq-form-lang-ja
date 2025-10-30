<?php
use Coroq\Form\Lang\Ja\FormItem\HiraganaInput;
use Coroq\Form\Lang\Ja\Error\NotHiraganaError;
use Coroq\Form\Error\EmptyError;
use PHPUnit\Framework\TestCase;

class HiraganaInputTest extends TestCase {
  public static function setUpBeforeClass(): void {
    mb_substitute_character(0xFFFD);
  }

  // Test that constructor sets up mb conversion
  public function testConstructorSetsMbConversion() {
    $input = new HiraganaInput();
    $input->setValue('ア');
    // Verify setMb("HKV") was called - one example is enough
    $this->assertSame('あ', $input->getValue());
  }

  // Test isHiragana validation logic
  public function testValidateAcceptsValidHiragana() {
    $input = new HiraganaInput();
    $input->setValue('ひらがな');
    $this->assertTrue($input->validate());
  }

  public function testValidateAcceptsSmallHiragana() {
    $input = new HiraganaInput();
    $input->setValue('ぁぃぅぇぉ');
    $this->assertTrue($input->validate());
  }

  public function testValidateAcceptsHiraganaVu() {
    $input = new HiraganaInput();
    $input->setValue('ゔ');
    $this->assertTrue($input->validate());
  }

  public function testValidateAcceptsLongDash() {
    $input = new HiraganaInput();
    $input->setValue('こーひー');
    $this->assertTrue($input->validate());
  }

  public function testValidateRejectsAlphabet() {
    $input = new HiraganaInput();
    $input->setValue('ABC');
    $this->assertFalse($input->validate());
    $this->assertInstanceOf(NotHiraganaError::class, $input->getError());
  }

  public function testValidateRejectsNumbers() {
    $input = new HiraganaInput();
    $input->setValue('123');
    $this->assertFalse($input->validate());
    $this->assertInstanceOf(NotHiraganaError::class, $input->getError());
  }

  public function testValidateRejectsKanji() {
    $input = new HiraganaInput();
    $input->setValue('漢字');
    $this->assertFalse($input->validate());
    $this->assertInstanceOf(NotHiraganaError::class, $input->getError());
  }

  public function testValidateRejectsSpaces() {
    $input = new HiraganaInput();
    $input->setValue('ひら がな');
    $this->assertFalse($input->validate());
    $this->assertInstanceOf(NotHiraganaError::class, $input->getError());
  }

  public function testValidateAcceptsCombiningMarks() {
    $input = new HiraganaInput();
    // Dakuten and handakuten combining marks
    $input->setValue("\u{3099}\u{309A}");
    $this->assertTrue($input->validate());
  }

  public function testValidateRejectsInvalidCombiningMarks() {
    $input = new HiraganaInput();
    $invalid = "\u{3042}\u{0301}"; // あ + Latin combining acute
    $input->setValue($invalid);
    $this->assertFalse($input->validate());
    $this->assertInstanceOf(NotHiraganaError::class, $input->getError());
  }

  public function testValidateEmptyRequiredField() {
    $input = (new HiraganaInput())->setRequired(true);
    $input->setValue('');
    $this->assertFalse($input->validate());
    $this->assertInstanceOf(EmptyError::class, $input->getError());
  }

  // Test getHiragana method
  public function testGetHiraganaReturnsValueWhenValid() {
    $input = new HiraganaInput();
    $input->setValue('ひらがな');
    $this->assertSame('ひらがな', $input->getHiragana());
  }

  public function testGetHiraganaReturnsNullWhenEmpty() {
    $input = new HiraganaInput();
    $input->setValue('');
    $this->assertNull($input->getHiragana());
  }

  public function testGetHiraganaReturnsNullWhenInvalid() {
    $input = new HiraganaInput();
    $input->setValue('Invalid');
    $this->assertNull($input->getHiragana());
  }

  // Test getParsedValue method
  public function testGetParsedValueReturnsSameAsGetHiragana() {
    $input = new HiraganaInput();
    $input->setValue('ひらがな');
    $this->assertSame($input->getHiragana(), $input->getParsedValue());
  }
}
