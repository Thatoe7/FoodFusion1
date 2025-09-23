<?php
/**
 * FoodFusion Password Utilities
 * Secure password hashing and validation functions
 */

class PasswordUtils {
    
    /**
     * Hash password securely
     */
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536, // 64 MB
            'time_cost' => 4,       // 4 iterations
            'threads' => 3          // 3 threads
        ]);
    }
    
    /**
     * Verify password against hash
     */
    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    /**
     * Check if password meets requirements
     */
    public static function validatePassword($password) {
        $errors = [];
        
        // Check length
        if (strlen($password) < 8) {
            $errors[] = "Password must be at least 8 characters long";
        }
        
        if (strlen($password) > 128) {
            $errors[] = "Password cannot exceed 128 characters";
        }
        
        // Check for uppercase letter
        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = "Password must contain at least one uppercase letter";
        }
        
        // Check for lowercase letter
        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = "Password must contain at least one lowercase letter";
        }
        
        // Check for number
        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = "Password must contain at least one number";
        }
        
        // Check for special character
        if (!preg_match('/[^a-zA-Z0-9]/', $password)) {
            $errors[] = "Password must contain at least one special character";
        }
        
        // Check for common patterns
        $commonPatterns = [
            'password', '123456', 'qwerty', 'abc123', 
            'password123', '12345678', 'admin'
        ];
        
        foreach ($commonPatterns as $pattern) {
            if (stripos($password, $pattern) !== false) {
                $errors[] = "Password cannot contain common patterns";
                break;
            }
        }
        
        return $errors;
    }
    
    /**
     * Generate secure random password
     */
    public static function generateSecurePassword($length = 12) {
        $uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $lowercase = 'abcdefghijklmnopqrstuvwxyz';
        $numbers = '0123456789';
        $special = '!@#$%^&*()_+-=[]{}|;:,.<>?';
        
        $all = $uppercase . $lowercase . $numbers . $special;
        $password = '';
        
        // Ensure at least one character from each set
        $password .= $uppercase[random_int(0, strlen($uppercase) - 1)];
        $password .= $lowercase[random_int(0, strlen($lowercase) - 1)];
        $password .= $numbers[random_int(0, strlen($numbers) - 1)];
        $password .= $special[random_int(0, strlen($special) - 1)];
        
        // Fill remaining length with random characters
        for ($i = 4; $i < $length; $i++) {
            $password .= $all[random_int(0, strlen($all) - 1)];
        }
        
        // Shuffle the password
        return str_shuffle($password);
    }
    
    /**
     * Check password strength (returns score 0-100)
     */
    public static function getPasswordStrength($password) {
        $score = 0;
        $length = strlen($password);
        
        // Length scoring
        if ($length >= 8) $score += 25;
        if ($length >= 12) $score += 15;
        if ($length >= 16) $score += 10;
        
        // Character variety scoring
        if (preg_match('/[a-z]/', $password)) $score += 10;
        if (preg_match('/[A-Z]/', $password)) $score += 10;
        if (preg_match('/[0-9]/', $password)) $score += 10;
        if (preg_match('/[^a-zA-Z0-9]/', $password)) $score += 15;
        
        // Bonus for multiple character types
        $types = 0;
        if (preg_match('/[a-z]/', $password)) $types++;
        if (preg_match('/[A-Z]/', $password)) $types++;
        if (preg_match('/[0-9]/', $password)) $types++;
        if (preg_match('/[^a-zA-Z0-9]/', $password)) $types++;
        
        if ($types >= 3) $score += 5;
        if ($types >= 4) $score += 10;
        
        // Penalty for common patterns
        $commonPatterns = [
            'password', '123456', 'qwerty', 'abc123'
        ];
        
        foreach ($commonPatterns as $pattern) {
            if (stripos($password, $pattern) !== false) {
                $score -= 20;
                break;
            }
        }
        
        return min(100, max(0, $score));
    }
    
    /**
     * Get password strength text
     */
    public static function getPasswordStrengthText($score) {
        if ($score < 30) return 'Very Weak';
        if ($score < 50) return 'Weak';
        if ($score < 70) return 'Good';
        if ($score < 85) return 'Strong';
        return 'Very Strong';
    }
}
?>