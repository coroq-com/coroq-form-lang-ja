<?php
use Coroq\Form\Lang\Ja\BasicErrorMessages;
use Coroq\Form\Lang\Ja\Error\NotKatakanaError;
use Coroq\Form\Lang\Ja\Error\NotHiraganaError;
use Coroq\Form\Lang\Ja\FormItem\KatakanaInput;
use Coroq\Form\Lang\Ja\FormItem\HiraganaInput;
use Coroq\Form\Error\EmptyError;
use Coroq\Form\Error\TooShortError;
use Coroq\Form\Error\TooLongError;
use Coroq\Form\Error\TooSmallError;
use Coroq\Form\Error\TooLargeError;
use Coroq\Form\Error\TooFewSelectionsError;
use Coroq\Form\Error\TooManySelectionsError;
use Coroq\Form\Error\FileTooLargeError;
use Coroq\Form\Error\FileTooSmallError;
use Coroq\Form\Error\InvalidExtensionError;
use Coroq\Form\FormItem\TextInput;
use Coroq\Form\FormItem\Select;
use Coroq\Form\FormItem\MultiSelect;
use Coroq\Form\FormItem\IntegerInput;
use Coroq\Form\FormItem\FileInput;
use PHPUnit\Framework\TestCase;

class BasicErrorMessagesTest extends TestCase {
  // Test that get() returns an array
  public function testGetReturnsArray() {
    $messages = BasicErrorMessages::get();
    $this->assertIsArray($messages);
  }

  // Test our custom error messages
  public function testNotKatakanaErrorMessage() {
    $messages = BasicErrorMessages::get();
    $this->assertArrayHasKey(NotKatakanaError::class, $messages);
    $this->assertSame("カタカナで入力してください", $messages[NotKatakanaError::class]);
  }

  public function testNotHiraganaErrorMessage() {
    $messages = BasicErrorMessages::get();
    $this->assertArrayHasKey(NotHiraganaError::class, $messages);
    $this->assertSame("ひらがなで入力してください", $messages[NotHiraganaError::class]);
  }

  // Test EmptyError closure with different form items
  public function testEmptyErrorMessageForTextInput() {
    $messages = BasicErrorMessages::get();
    $input = new TextInput();
    $error = new EmptyError($input);
    $message = $messages[EmptyError::class]($error);
    $this->assertSame("入力してください", $message);
  }

  public function testEmptyErrorMessageForSelect() {
    $messages = BasicErrorMessages::get();
    $select = new Select();
    $error = new EmptyError($select);
    $message = $messages[EmptyError::class]($error);
    $this->assertSame("選択してください", $message);
  }

  // Test a parameterized closure
  public function testTooShortErrorMessageWithParameter() {
    $messages = BasicErrorMessages::get();
    $input = (new TextInput())->setMinLength(5);
    $input->setValue("abc");
    $input->validate();
    $error = $input->getError();
    $this->assertInstanceOf(TooShortError::class, $error);
    $message = $messages[TooShortError::class]($error);
    $this->assertSame("5 文字以上で入力してください", $message);
  }

  public function testEmptyErrorMessageForMultiSelect() {
    $messages = BasicErrorMessages::get();
    $multiSelect = new MultiSelect();
    $error = new EmptyError($multiSelect);
    $message = $messages[EmptyError::class]($error);
    $this->assertSame("選択してください", $message);
  }

  public function testTooLongErrorMessageWithParameter() {
    $messages = BasicErrorMessages::get();
    $input = (new TextInput())->setMaxLength(5);
    $input->setValue("abcdefgh");
    $input->validate();
    $error = $input->getError();
    $this->assertInstanceOf(TooLongError::class, $error);
    $message = $messages[TooLongError::class]($error);
    $this->assertSame("5 文字以内で入力してください", $message);
  }

  public function testTooSmallErrorMessageWithParameter() {
    $messages = BasicErrorMessages::get();
    $input = (new IntegerInput())->setMin(10);
    $input->setValue("5");
    $input->validate();
    $error = $input->getError();
    $this->assertInstanceOf(TooSmallError::class, $error);
    $message = $messages[TooSmallError::class]($error);
    $this->assertSame("10 以上の値を入力してください", $message);
  }

  public function testTooLargeErrorMessageWithParameter() {
    $messages = BasicErrorMessages::get();
    $input = (new IntegerInput())->setMax(100);
    $input->setValue("150");
    $input->validate();
    $error = $input->getError();
    $this->assertInstanceOf(TooLargeError::class, $error);
    $message = $messages[TooLargeError::class]($error);
    $this->assertSame("100 以下の値を入力してください", $message);
  }

  public function testTooFewSelectionsErrorMessageWithParameter() {
    $messages = BasicErrorMessages::get();
    $multiSelect = (new MultiSelect())
      ->setOptions(["a" => "A", "b" => "B", "c" => "C"])
      ->setMinCount(2);
    $multiSelect->setValue(["a"]); // Only 1 item, but minCount is 2
    $multiSelect->validate();
    $error = $multiSelect->getError();
    $this->assertInstanceOf(TooFewSelectionsError::class, $error);
    $message = $messages[TooFewSelectionsError::class]($error);
    $this->assertSame("2 個以上選択してください", $message);
  }

  public function testTooManySelectionsErrorMessageWithParameter() {
    $messages = BasicErrorMessages::get();
    $multiSelect = (new MultiSelect())
      ->setOptions(["a" => "A", "b" => "B", "c" => "C", "d" => "D"])
      ->setMaxCount(2);
    $multiSelect->setValue(["a", "b", "c"]); // 3 items, but maxCount is 2
    $multiSelect->validate();
    $error = $multiSelect->getError();
    $this->assertInstanceOf(TooManySelectionsError::class, $error);
    $message = $messages[TooManySelectionsError::class]($error);
    $this->assertSame("2 個以内で選択してください", $message);
  }

  public function testFileTooLargeErrorMessageWithMBCalculation() {
    $messages = BasicErrorMessages::get();
    $fileInput = (new FileInput())->setMaxSize(5 * 1024 * 1024); // 5 MB
    $error = new FileTooLargeError($fileInput);
    $message = $messages[FileTooLargeError::class]($error);
    $this->assertSame("5 MB 以下のファイルを選択してください", $message);
  }

  public function testFileTooSmallErrorMessageWithMBCalculation() {
    $messages = BasicErrorMessages::get();
    $fileInput = (new FileInput())->setMinSize(2 * 1024 * 1024); // 2 MB
    $error = new FileTooSmallError($fileInput);
    $message = $messages[FileTooSmallError::class]($error);
    $this->assertSame("2 MB 以上のファイルを選択してください", $message);
  }

  public function testInvalidExtensionErrorMessageWithImplode() {
    $messages = BasicErrorMessages::get();
    $fileInput = (new FileInput())->setAllowedExtensions(['jpg', 'png', 'gif']);
    $error = new InvalidExtensionError($fileInput);
    $message = $messages[InvalidExtensionError::class]($error);
    $this->assertSame("許可されている拡張子: jpg, png, gif", $message);
  }
}
