<?php
declare(strict_types=1);
namespace Coroq\Form\Lang\Ja\FormItem;

use Coroq\Form\Error\Error;
use Coroq\Form\FormItem\TextInput;
use Coroq\Form\Lang\Ja\Error\NotKatakanaError;

/**
 * Katakana input with automatic conversion and validation
 */
class KatakanaInput extends TextInput {
  public function __construct() {
    parent::__construct();
    $this->setMb("CKV");
  }

  /**
   * @param mixed $value
   * @return bool
   */
  private function isKatakana($value): bool {
    // Accept both NFC (composed) and NFD (decomposed) forms
    // This makes validation work regardless of TextInput's normalization setting
    return !preg_match("/[^ァ-ヴー\x{3099}\x{309A}]/u", $value);
  }

  public function doValidate($value): ?Error {
    if (!$this->isKatakana($value)) {
      return new NotKatakanaError($this);
    }
    return parent::doValidate($value);
  }

  /**
   * @return string|null
   */
  public function getKatakana(): ?string {
    if ($this->isEmpty()) {
      return null;
    }
    $value = $this->getValue();
    if (!$this->isKatakana($value)) {
      return null;
    }
    return $value;
  }

  /**
   * @return string|null
   */
  public function getParsedValue(): ?string {
    return $this->getKatakana();
  }
}
