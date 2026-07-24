<?php
class Validator {
    private $errors = [];

    public function validate($data, $rules) {
        foreach ($rules as $field => $fieldRules) {
            $rulesArray = explode('|', $fieldRules);
            $value = isset($data->$field) ? $data->$field : (isset($data[$field]) ? $data[$field] : null);

            foreach ($rulesArray as $rule) {
                if ($rule === 'required' && ($value === null || $value === '')) {
                    $this->addError($field, "The {$field} field is required.");
                }
                if ($value !== null && $value !== '') {
                    if ($rule === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                        $this->addError($field, "The {$field} must be a valid email.");
                    }
                    if ($rule === 'numeric' && !is_numeric($value)) {
                        $this->addError($field, "The {$field} must be numeric.");
                    }
                    if (strpos($rule, 'min:') === 0) {
                        $min = (int) substr($rule, 4);
                        if (strlen($value) < $min) {
                            $this->addError($field, "The {$field} must be at least {$min} characters.");
                        }
                    }
                    if (strpos($rule, 'max:') === 0) {
                        $max = (int) substr($rule, 4);
                        if (strlen($value) > $max) {
                            $this->addError($field, "The {$field} must not exceed {$max} characters.");
                        }
                    }
                }
            }
        }
        return empty($this->errors);
    }

    private function addError($field, $message) {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = [];
        }
        $this->errors[$field][] = $message;
    }

    public function getErrors() {
        $flattened = [];
        foreach ($this->errors as $field => $messages) {
            foreach ($messages as $msg) {
                $flattened[] = $msg;
            }
        }
        return $flattened;
    }
    
    public static function sanitize($input) {
        if (is_array($input)) {
            $output = [];
            foreach($input as $var=>$val) {
                $output[$var] = self::sanitize($val);
            }
        } else {
            $output = htmlspecialchars(strip_tags(trim($input)));
        }
        return $output === '' ? null : $output;
    }
}
?>
