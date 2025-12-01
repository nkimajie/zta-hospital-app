<?php

/**
 * Per-User Encryption Helper Functions
 * 
 * Implements Zero Trust encryption where each user's data is encrypted
 * with a unique key derived from their UUID + global encryption key.
 */

if (!function_exists('getUserDerivedKey')) {
    /**
     * Derive encryption key for a user based on their UUID
     * 
     * @param string $userUUID User's UUID
     * @return string Derived encryption key (32 bytes for AES-256)
     */
    function getUserDerivedKey(string $userUUID): string
    {
        // Get global encryption key from environment
        // CodeIgniter 4 loads .env into $_ENV automatically
        $globalKey = $_ENV['ENCRYPTION_KEY'] ?? getenv('ENCRYPTION_KEY') ?? '';
        
        if (empty($globalKey)) {
            throw new \RuntimeException('ENCRYPTION_KEY not configured in environment. Please set ENCRYPTION_KEY in .env file.');
        }
        
        // Derive key using HMAC-SHA256
        // This ensures each user gets a unique key based on their UUID
        // Formula: derived_key = HMAC-SHA256(user_uuid, global_key)
        $derivedKey = hash_hmac('sha256', $userUUID, $globalKey, true);
        
        return $derivedKey;
    }
}

if (!function_exists('encryptForUser')) {
    /**
     * Encrypt data for a specific user using their derived key
     * 
     * @param int $userId User ID
     * @param string $plaintext Plain text to encrypt
     * @return string Base64 encoded encrypted string
     * @throws \Exception
     */
    function encryptForUser(int $userId, string $plaintext): string
    {
        $userModel = new \App\Models\UserModel();
        $user = $userModel->find($userId);
        
        if (!$user || empty($user['uuid'])) {
            throw new \RuntimeException("User ID {$userId} not found or missing UUID");
        }
        
        $userUUID = $user['uuid'];
        $derivedKey = getUserDerivedKey($userUUID);
        
        // Use AES-256-CBC for encryption
        $ivLength = openssl_cipher_iv_length('AES-256-CBC');
        $iv = openssl_random_pseudo_bytes($ivLength);
        
        // Encrypt the data
        $encrypted = openssl_encrypt(
            $plaintext,
            'AES-256-CBC',
            $derivedKey,
            OPENSSL_RAW_DATA,
            $iv
        );
        
        if ($encrypted === false) {
            throw new \RuntimeException('Encryption failed');
        }
        
        // Combine IV and encrypted data, then base64 encode
        $encryptedWithIv = $iv . $encrypted;
        return base64_encode($encryptedWithIv);
    }
}

if (!function_exists('decryptForUser')) {
    /**
     * Decrypt data for a specific user using their derived key
     * 
     * @param int $userId User ID
     * @param string $encryptedText Base64 encoded encrypted string
     * @return string Decrypted plain text
     * @throws \Exception
     */
    function decryptForUser(int $userId, string $encryptedText): string
    {
        $userModel = new \App\Models\UserModel();
        $user = $userModel->find($userId);
        
        if (!$user || empty($user['uuid'])) {
            throw new \RuntimeException("User ID {$userId} not found or missing UUID");
        }
        
        $userUUID = $user['uuid'];
        $derivedKey = getUserDerivedKey($userUUID);
        
        // Decode from base64
        $encryptedWithIv = base64_decode($encryptedText, true);
        if ($encryptedWithIv === false) {
            throw new \RuntimeException('Invalid base64 encoded data');
        }
        
        // Extract IV (first 16 bytes for AES-256-CBC)
        $ivLength = openssl_cipher_iv_length('AES-256-CBC');
        if (strlen($encryptedWithIv) < $ivLength) {
            throw new \RuntimeException('Encrypted data too short');
        }
        
        $iv = substr($encryptedWithIv, 0, $ivLength);
        $encrypted = substr($encryptedWithIv, $ivLength);
        
        // Decrypt the data
        $decrypted = openssl_decrypt(
            $encrypted,
            'AES-256-CBC',
            $derivedKey,
            OPENSSL_RAW_DATA,
            $iv
        );
        
        if ($decrypted === false) {
            throw new \RuntimeException('Decryption failed - invalid key or corrupted data');
        }
        
        return $decrypted;
    }
}

