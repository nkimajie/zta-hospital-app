# ⚠️ IMPORTANT: Encryption Key Management

## The Problem

If you change the encryption key after data has been encrypted, **you will lose access to that data permanently**. This is by design for security - encryption keys are meant to protect data.

## What Happened

The prescriptions in your database were encrypted with one encryption key, but the key was later regenerated (likely when running `php spark key:generate`). The old prescriptions cannot be decrypted with the new key.

## Solutions

### Option 1: Delete Old Data (Development Only)
If this is development/test data, delete the old prescriptions and create new ones:

```sql
DELETE FROM prescriptions;
```

### Option 2: Restore Old Key (If You Have It)
If you have a backup of the old encryption key, restore it in your `.env` file:

```env
encryption.key = hex2bin:YOUR_OLD_KEY_HERE
```

### Option 3: Never Change the Key (Recommended)
**Once you set an encryption key and start encrypting data, NEVER change it unless you have a proper key rotation system.**

## Best Practices

1. **Backup your encryption key** - Store it securely (password manager, secure vault)
2. **Never regenerate the key** once you have encrypted data
3. **For production**: Implement key rotation with versioning if you need to change keys
4. **Document key changes** - If you must change keys, document when and why

## Current Behavior

The application will now:
- Skip prescriptions that cannot be decrypted
- Log the errors for audit purposes
- Return a warning message if some prescriptions couldn't be decrypted
- Continue to work with new prescriptions encrypted with the current key

## For Production

If you need key rotation in production, you would need to:
1. Store a key version/ID with each encrypted record
2. Maintain multiple encryption keys
3. Try decrypting with multiple keys based on version
4. Re-encrypt data when rotating keys

This is complex and should be carefully planned.

