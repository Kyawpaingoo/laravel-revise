<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

/**
 * Collects what is wrong with an imported file, so that all of it can be fixed
 * at once.
 */
class ImportErrors
{
    protected const int MAX_SHOWN = 50;

    /**
     * @var array<int, list<string>>
     */
    protected array $messages = [];

    public function add(int $row, string $message): void
    {
        $this->messages[$row][] = $message;
    }

    /**
     * @throws ValidationException
     */
    public function throwIfAny(): void
    {
        if ($this->messages === []) {
            return;
        }

        ksort($this->messages);

        $errors = ['file' => trans_choice('Nothing was imported. Fix :count row and upload the file again.|Nothing was imported. Fix :count rows and upload the file again.', count($this->messages))];

        foreach (array_slice($this->messages, 0, self::MAX_SHOWN, preserve_keys: true) as $row => $messages) {
            $errors["rows.$row"] = __('Row :row: :messages', ['row' => $row, 'messages' => implode(' ', array_unique($messages))]);
        }

        if (count($this->messages) > self::MAX_SHOWN) {
            $errors['rows.more'] = __('And :count more rows.', ['count' => count($this->messages) - self::MAX_SHOWN]);
        }

        throw ValidationException::withMessages($errors);
    }
}
