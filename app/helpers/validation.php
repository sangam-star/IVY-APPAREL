<?php
// ============================================
// VALIDATION LIBRARY
// ============================================

class Validator {
    private $errors = [];
    private $data = [];
    
    public function __construct($data) {
        $this->data = $data;
    }
    
    public function required($field, $label = null) {
        $label = $label ?: ucfirst(str_replace('_', ' ', $field));
        $value = $this->getValue($field);
        if (empty($value) && $value !== '0') {
            $this->errors[$field][] = "$label is required";
        }
        return $this;
    }
    
    public function email($field) {
        $value = $this->getValue($field);
        if (!empty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field][] = 'Invalid email address';
        }
        return $this;
    }
    
    public function minLength($field, $min, $label = null) {
        $label = $label ?: ucfirst(str_replace('_', ' ', $field));
        $value = $this->getValue($field);
        if (!empty($value) && strlen($value) < $min) {
            $this->errors[$field][] = "$label must be at least $min characters";
        }
        return $this;
    }
    
    public function maxLength($field, $max, $label = null) {
        $label = $label ?: ucfirst(str_replace('_', ' ', $field));
        $value = $this->getValue($field);
        if (!empty($value) && strlen($value) > $max) {
            $this->errors[$field][] = "$label must not exceed $max characters";
        }
        return $this;
    }
    
    public function numeric($field, $label = null) {
        $label = $label ?: ucfirst(str_replace('_', ' ', $field));
        $value = $this->getValue($field);
        if (!empty($value) && !is_numeric($value)) {
            $this->errors[$field][] = "$label must be a number";
        }
        return $this;
    }
    
    public function integer($field, $label = null) {
        $label = $label ?: ucfirst(str_replace('_', ' ', $field));
        $value = $this->getValue($field);
        if (!empty($value) && !filter_var($value, FILTER_VALIDATE_INT)) {
            $this->errors[$field][] = "$label must be a whole number";
        }
        return $this;
    }
    
    public function min($field, $min, $label = null) {
        $label = $label ?: ucfirst(str_replace('_', ' ', $field));
        $value = $this->getValue($field);
        if (is_numeric($value) && $value < $min) {
            $this->errors[$field][] = "$label must be at least $min";
        }
        return $this;
    }
    
    public function max($field, $max, $label = null) {
        $label = $label ?: ucfirst(str_replace('_', ' ', $field));
        $value = $this->getValue($field);
        if (is_numeric($value) && $value > $max) {
            $this->errors[$field][] = "$label must not exceed $max";
        }
        return $this;
    }
    
    public function phone($field) {
        $value = $this->getValue($field);
        if (!empty($value) && !preg_match('/^(\+?\d{1,3}[-.\s]?)?\d{7,15}$/', $value)) {
            $this->errors[$field][] = 'Invalid phone number';
        }
        return $this;
    }
    
    public function pincode($field) {
        $value = $this->getValue($field);
        if (!empty($value) && !preg_match('/^\d{4,10}$/', $value)) {
            $this->errors[$field][] = 'Invalid pincode/zip code';
        }
        return $this;
    }
    
    public function password($field) {
        $value = $this->getValue($field);
        if (empty($value)) return $this;
        $errors = [];
        if (strlen($value) < 8) $errors[] = 'at least 8 characters';
        if (!preg_match('/[A-Z]/', $value)) $errors[] = 'an uppercase letter';
        if (!preg_match('/[a-z]/', $value)) $errors[] = 'a lowercase letter';
        if (!preg_match('/[0-9]/', $value)) $errors[] = 'a number';
        if (!empty($errors)) {
            $this->errors[$field][] = 'Password must contain ' . implode(', ', $errors);
        }
        return $this;
    }
    
    public function matches($field, $matchField, $label = null, $matchLabel = null) {
        $label = $label ?: ucfirst(str_replace('_', ' ', $field));
        $matchLabel = $matchLabel ?: ucfirst(str_replace('_', ' ', $matchField));
        if ($this->getValue($field) !== $this->getValue($matchField)) {
            $this->errors[$field][] = "$label does not match $matchLabel";
        }
        return $this;
    }
    
    public function inArray($field, $allowed, $label = null) {
        $label = $label ?: ucfirst(str_replace('_', ' ', $field));
        $value = $this->getValue($field);
        if (!empty($value) && !in_array($value, $allowed)) {
            $this->errors[$field][] = "Invalid $label selected";
        }
        return $this;
    }
    
    public function unique($field, $table, $column = null, $excludeId = null) {
        global $pdo;
        $column = $column ?: $field;
        $value = $this->getValue($field);
        if (empty($value)) return $this;
        
        $sql = "SELECT COUNT(*) FROM $table WHERE $column = ?";
        $params = [$value];
        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        if ($stmt->fetchColumn() > 0) {
            $this->errors[$field][] = ucfirst(str_replace('_', ' ', $field)) . ' already exists';
        }
        return $this;
    }
    
    public function exists($field, $table, $column = 'id') {
        global $pdo;
        $value = $this->getValue($field);
        if (empty($value)) return $this;
        
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM $table WHERE $column = ?");
        $stmt->execute([$value]);
        if ($stmt->fetchColumn() == 0) {
            $this->errors[$field][] = 'Selected ' . str_replace('_', ' ', $field) . ' does not exist';
        }
        return $this;
    }
    
    public function image($field, $maxSize = 5242880) {
        $file = $_FILES[$field] ?? null;
        if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
            if ($file && $file['error'] === UPLOAD_ERR_INI_SIZE) {
                $this->errors[$field][] = 'File size exceeds maximum limit';
            }
            return $this;
        }
        
        $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($file['type'], $allowed)) {
            $this->errors[$field][] = 'Invalid file type. Allowed: JPG, PNG, GIF, WEBP';
        }
        if ($file['size'] > $maxSize) {
            $this->errors[$field][] = 'File size must be under ' . ($maxSize / 1048576) . 'MB';
        }
        return $this;
    }
    
    public function otp($field) {
        $value = $this->getValue($field);
        if (!empty($value) && !preg_match('/^\d{6}$/', $value)) {
            $this->errors[$field][] = 'OTP must be 6 digits';
        }
        return $this;
    }
    
    public function url($field) {
        $value = $this->getValue($field);
        if (!empty($value) && !filter_var($value, FILTER_VALIDATE_URL)) {
            $this->errors[$field][] = 'Invalid URL';
        }
        return $this;
    }
    
    public function alpha($field, $label = null) {
        $label = $label ?: ucfirst(str_replace('_', ' ', $field));
        $value = $this->getValue($field);
        if (!empty($value) && !preg_match('/^[a-zA-Z\s]+$/', $value)) {
            $this->errors[$field][] = "$label must contain only letters";
        }
        return $this;
    }
    
    public function alphanumeric($field, $label = null) {
        $label = $label ?: ucfirst(str_replace('_', ' ', $field));
        $value = $this->getValue($field);
        if (!empty($value) && !preg_match('/^[a-zA-Z0-9\s]+$/', $value)) {
            $this->errors[$field][] = "$label must contain only letters and numbers";
        }
        return $this;
    }
    
    public function passes() {
        return empty($this->errors);
    }
    
    public function errors() {
        return $this->errors;
    }
    
    public function firstError() {
        $all = $this->allErrors();
        return $all[0] ?? null;
    }
    
    public function allErrors() {
        $messages = [];
        foreach ($this->errors as $field => $errs) {
            foreach ($errs as $err) {
                $messages[] = $err;
            }
        }
        return $messages;
    }
    
    private function getValue($field) {
        return $this->data[$field] ?? '';
    }
    
    // Static convenience method
    public static function make($data) {
        return new self($data);
    }
}

// Helper function for quick validation
function validate($data, $rules) {
    $v = Validator::make($data);
    foreach ($rules as $field => $fieldRules) {
        foreach ($fieldRules as $rule) {
            if (is_string($rule)) {
                $v->$rule($field);
            } elseif (is_array($rule)) {
                $method = $rule[0];
                $args = array_slice($rule, 1);
                array_unshift($args, $field);
                call_user_func_array([$v, $method], $args);
            }
        }
    }
    return $v;
}
