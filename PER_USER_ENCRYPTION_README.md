# Per-User Encryption Implementation

## Overview

This system implements **Zero Trust Architecture** with per-user encryption keys. Each user's data is encrypted with a unique key derived from their UUID and a global encryption key.

## How It Works

### Key Derivation
- Each user has a unique UUID (v4) stored in the database
- Encryption key is derived using: `HMAC-SHA256(user_uuid, ENCRYPTION_KEY)`
- This ensures each user gets a unique encryption key

### Encryption Flow
1. **User Creation**: UUID is automatically generated and stored
2. **Prescription Creation**: Data is encrypted using the **patient's** derived key
3. **Prescription Retrieval**: Only the authenticated patient can decrypt their data

## Security Features

✅ **Per-User Keys**: Each user's data encrypted with unique key  
✅ **Zero Trust**: Doctors cannot decrypt patient data  
✅ **HMAC-Based Derivation**: Secure key derivation from UUID  
✅ **AES-256-CBC**: Strong encryption algorithm  
✅ **IV Per Encryption**: Unique initialization vector for each encryption  

## Files Modified/Created

### Database
- **Migration**: `2024-01-01-000006_AddUuidToUsersTable.php`
  - Adds `uuid` column to users table
  - Generates UUIDs for existing users

### Models
- **UserModel.php**
  - Added UUID generation callback
  - Added `getUuidById()` and `findByUuid()` methods
  - UUID auto-generated on user creation

### Helpers
- **encryption_helper.php** (NEW)
  - `getUserDerivedKey($userUUID)`: Derives encryption key from UUID
  - `encryptForUser($userId, $plaintext)`: Encrypts data for a user
  - `decryptForUser($userId, $encryptedText)`: Decrypts user's data

### Controllers
- **PrescriptionController.php**
  - Uses `encryptForUser($patientId, $text)` to encrypt prescriptions
  - Data encrypted with **patient's** key, not doctor's

- **PatientController.php**
  - Uses `decryptForUser($patientId, $encryptedText)` to decrypt
  - Only authenticated patient can decrypt their prescriptions

### Configuration
- **.env**: Added `ENCRYPTION_KEY` variable
- **Autoload.php**: Added `encryption` helper to autoload

## Environment Setup

Add to your `.env` file:
```env
ENCRYPTION_KEY="your_super_secret_key_here_change_in_production"
```

**⚠️ IMPORTANT**: 
- Use a strong, random key in production
- Never change this key once you have encrypted data
- Store it securely (password manager, secrets vault)

## Usage Examples

### Encrypting Data
```php
// Encrypt prescription for a patient
$encryptedText = encryptForUser($patientId, $prescriptionText);
```

### Decrypting Data
```php
// Decrypt prescription (only works for the patient)
$decryptedText = decryptForUser($patientId, $encryptedText);
```

### Getting User UUID
```php
$userModel = new \App\Models\UserModel();
$uuid = $userModel->getUuidById($userId);
```

## Security Rules

1. **Doctors cannot decrypt patient data** - Only the backend decrypts for authenticated patients
2. **Each user has unique key** - Derived from their UUID
3. **Global key is secret** - Stored in environment, never in code
4. **Zero Trust** - Every access is verified, no implicit trust

## Migration Steps

1. ✅ Run migration: `php spark migrate`
2. ✅ Verify UUIDs were generated: Check users table
3. ✅ Set ENCRYPTION_KEY in .env
4. ✅ Test encryption/decryption with new prescriptions

## Testing

1. Create a new prescription as a doctor
2. Login as the patient
3. View prescriptions - should decrypt successfully
4. Try accessing another patient's data - should fail

## Notes

- Old prescriptions encrypted with previous system cannot be decrypted
- New prescriptions use per-user encryption
- UUIDs are generated automatically for all new users
- The system maintains backward compatibility with `key_version` column

