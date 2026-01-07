<?php

declare(strict_types=1);

namespace GodClass\Tests\Fixtures;

/**
 * Example Clean Class - follows Single Responsibility Principle
 * 
 * This class only handles user data validation.
 * It has high cohesion and low coupling.
 */
class CleanClass
{
    private array $rules;
    private array $errors;

    public function __construct(array $rules = [])
    {
        $this->rules = $rules;
        $this->errors = [];
    }

    /**
     * Set validation rules
     */
    public function setRules(array $rules): self
    {
        $this->rules = $rules;
        return $this;
    }

    /**
     * Get current rules
     */
    public function getRules(): array
    {
        return $this->rules;
    }

    /**
     * Validate data against rules
     */
    public function validate(array $data): bool
    {
        $this->errors = [];

        foreach ($this->rules as $field => $rule) {
            $value = $data[$field] ?? null;
            
            if (!$this->validateField($field, $value, $rule)) {
                // Error was added in validateField
            }
        }

        return empty($this->errors);
    }

    /**
     * Validate a single field
     */
    private function validateField(string $field, mixed $value, array $rule): bool
    {
        $isValid = true;

        if (($rule['required'] ?? false) && $this->isEmpty($value)) {
            $this->addError($field, 'This field is required');
            $isValid = false;
        }

        if ($value !== null && isset($rule['min']) && strlen($value) < $rule['min']) {
            $this->addError($field, "Minimum length is {$rule['min']}");
            $isValid = false;
        }

        if ($value !== null && isset($rule['max']) && strlen($value) > $rule['max']) {
            $this->addError($field, "Maximum length is {$rule['max']}");
            $isValid = false;
        }

        return $isValid;
    }

    /**
     * Check if value is empty
     */
    private function isEmpty(mixed $value): bool
    {
        return $value === null || $value === '' || $value === [];
    }

    /**
     * Add validation error
     */
    private function addError(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }

    /**
     * Get validation errors
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * Check if there are errors
     */
    public function hasErrors(): bool
    {
        return !empty($this->errors);
    }

    /**
     * Clear errors
     */
    public function clearErrors(): void
    {
        $this->errors = [];
    }
}
