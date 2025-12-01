<?php

namespace App\Libraries;

use CodeIgniter\Encryption\EncrypterInterface;
use CodeIgniter\Encryption\Exceptions\EncryptionException;

/**
 * Encryption Service with Key Versioning Support
 * 
 * This service handles encryption/decryption with support for multiple key versions.
 * When the encryption key changes, old data can still be decrypted using the previous key.
 */
class EncryptionService
{
    protected $currentKeyVersion = 1;
    protected $encrypters = [];
    protected $keyVersions = [];

    public function __construct()
    {
        $encryptionConfig = config('Encryption');
        
        // Initialize with current key (version 1)
        $this->encrypters[1] = \Config\Services::encrypter();
        $this->keyVersions[1] = $encryptionConfig->key;
        
        // You can add previous keys here for backward compatibility
        // To add an old key, uncomment and set the old key:
        // $oldKey = 'hex2bin:YOUR_OLD_KEY_HERE';
        // $this->addKeyVersion(0, $oldKey);
    }

    /**
     * Encrypt data with current key version
     */
    public function encrypt(string $data, ?int $keyVersion = null): array
    {
        $keyVersion = $keyVersion ?? $this->currentKeyVersion;
        
        if (!isset($this->encrypters[$keyVersion])) {
            throw new EncryptionException("Encryption key version {$keyVersion} not found");
        }

        $encrypted = $this->encrypters[$keyVersion]->encrypt($data);
        
        return [
            'encrypted_text' => $encrypted,
            'key_version' => $keyVersion
        ];
    }

    /**
     * Decrypt data, trying multiple key versions if needed
     */
    public function decrypt(string $encryptedData, ?int $keyVersion = null): string
    {
        // If key version is specified, try that first
        if ($keyVersion !== null && isset($this->encrypters[$keyVersion])) {
            try {
                return $this->encrypters[$keyVersion]->decrypt($encryptedData);
            } catch (EncryptionException $e) {
                // If specified version fails, fall through to try all versions
            }
        }

        // Try all available key versions
        foreach ($this->encrypters as $version => $encrypter) {
            try {
                $decrypted = $encrypter->decrypt($encryptedData);
                
                // If we used an old key version, log it for potential re-encryption
                if ($version !== $this->currentKeyVersion) {
                    log_message('info', "Decrypted data using old key version {$version} (current is {$this->currentKeyVersion})");
                }
                
                return $decrypted;
            } catch (EncryptionException $e) {
                // Try next version
                continue;
            }
        }

        throw new EncryptionException("Failed to decrypt data with any available key version");
    }

    /**
     * Get current key version
     */
    public function getCurrentKeyVersion(): int
    {
        return $this->currentKeyVersion;
    }

    /**
     * Add a previous key version for backward compatibility
     * Call this when rotating keys to maintain access to old data
     */
    public function addKeyVersion(int $version, string $key): void
    {
        $encryptionConfig = config('Encryption');
        $this->keyVersions[$version] = $key;
        
        // Create encrypter with specific key by cloning config and setting key
        $config = clone $encryptionConfig;
        $config->key = $key;
        
        // Get the handler class based on driver
        $handlerClass = 'CodeIgniter\\Encryption\\Handlers\\' . $encryptionConfig->driver . 'Handler';
        $handler = new $handlerClass($config);
        
        $this->encrypters[$version] = new \CodeIgniter\Encryption\Encrypter($config, $handler);
    }
}

