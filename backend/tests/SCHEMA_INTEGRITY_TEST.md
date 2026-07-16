# Database Schema Integrity Verification Test

## Overview

This document describes the database schema integrity verification test (`verify-schema-integrity.php`) that validates the ShopMart authentication system database schema.

## Requirements Coverage

This test verifies **Requirements 5.1-5.5** from the ShopMart Authentication System Completion specification:

- **5.1**: All required auth tables are created without errors
- **5.2**: Default roles (Super Admin, Admin, Manager, Seller, Customer) are inserted
- **5.3**: Foreign key constraints enforce referential integrity (CASCADE DELETE, RESTRICT UPDATE)
- **5.4**: Indexes are created on appropriate columns to optimize query performance
- **5.5**: UUID primary keys are unique and properly formatted (version 4)

## Test Components

### Test 1: Verify All Auth Tables Exist

Checks that all 10 authentication tables are present in the database:

- `auth_users` - User account information
- `auth_roles` - System roles (Super Admin, Admin, Manager, Seller, Customer)
- `auth_user_roles` - Junction table mapping users to roles
- `auth_sessions` - Active user sessions with refresh tokens
- `auth_login_history` - Login attempt history
- `auth_audit_logs` - Security event audit trail
- `auth_password_reset_tokens` - Password reset tokens
- `auth_email_verification_tokens` - Email verification tokens
- `auth_otps` - One-time passwords for 2FA
- `auth_rate_limits` - Rate limiting tracking

### Test 2: Verify Foreign Key Constraints

Validates that all foreign key relationships are correctly configured:

| Table | Foreign Key | Referenced Table | Delete Rule | Update Rule |
|-------|-------------|-----------------|-------------|-------------|
| auth_user_roles | user_id | auth_users | CASCADE | RESTRICT |
| auth_user_roles | role_id | auth_roles | CASCADE | RESTRICT |
| auth_sessions | user_id | auth_users | CASCADE | RESTRICT |
| auth_login_history | user_id | auth_users | SET NULL | RESTRICT |
| auth_password_reset_tokens | user_id | auth_users | CASCADE | RESTRICT |
| auth_email_verification_tokens | user_id | auth_users | CASCADE | RESTRICT |
| auth_otps | user_id | auth_users | CASCADE | RESTRICT |

**Rationale for Delete Rules:**
- **CASCADE**: When a user is deleted, related records (sessions, tokens, roles) should also be deleted automatically
- **SET NULL**: Login history is preserved for audit purposes even after user deletion

**Rationale for Update Rules:**
- **RESTRICT**: UUID primary keys should never be updated; prevent accidental modifications

### Test 3: Verify Indexes Created

Confirms that performance indexes are created on frequently queried columns:

#### auth_users
- `idx_auth_users_status` on (status) - Filter active/suspended/blocked users
- `idx_auth_users_deleted` on (deleted_at) - Exclude soft-deleted users

#### auth_sessions
- `idx_auth_sessions_user_active` on (user_id, revoked_at, expires_at) - Composite index for active session lookup
- `idx_auth_sessions_activity` on (last_activity_at) - Cleanup expired sessions

#### auth_login_history
- `idx_auth_login_history_user_date` on (user_id, created_at) - User login history queries
- `idx_auth_login_history_ip_date` on (ip_address, created_at) - IP-based suspicious activity detection

#### auth_audit_logs
- `idx_auth_audit_actor_date` on (actor_user_id, created_at) - Actions by user
- `idx_auth_audit_target_date` on (target_user_id, created_at) - Actions affecting user
- `idx_auth_audit_event_date` on (event_type, created_at) - Events by type

#### auth_password_reset_tokens
- `idx_auth_reset_user_expiry` on (user_id, expires_at) - Valid reset token lookup

#### auth_email_verification_tokens
- `idx_auth_verify_user_expiry` on (user_id, expires_at) - Valid verification token lookup

#### auth_otps
- `idx_auth_otp_user_purpose` on (user_id, purpose, expires_at) - Valid OTP lookup by purpose

#### auth_rate_limits
- `idx_auth_rate_limits_locked` on (locked_until) - Cleanup expired locks

### Test 4: Verify Default Roles Inserted

Validates that all 5 default roles are present with correct descriptions:

| Role | Description |
|------|-------------|
| Super Admin | Full system access |
| Admin | User and catalogue administration |
| Manager | Catalogue management |
| Seller | Seller operations |
| Customer | Storefront customer |

### Test 5: Test UUID Generation Uniqueness

Tests the `authUuid()` function to ensure:
- **Uniqueness**: Generates 10,000 UUIDs and verifies no duplicates
- **Format**: Validates UUID v4 format (8-4-4-4-12 with version bit '4' and variant bits '8', '9', 'a', or 'b')
- **Randomness**: Uses cryptographically secure random number generation

Example UUID v4: `1f96e26b-e338-40d1-8fee-38e2b9c47bd5`

## Running the Test

### Prerequisites

1. PHP 8.0 or higher installed
2. MySQL database server running
3. Authentication schema migrated (run `backend/migrate-auth-schema.php` first)
4. Database credentials configured in environment variables or using defaults

### Execution

```bash
# From project root
php backend/tests/verify-schema-integrity.php
```

Or with XAMPP:

```bash
C:\xampp\php\php.exe backend/tests/verify-schema-integrity.php
```

### Expected Output

When all tests pass, you should see:

```
Database Schema Integrity Verification
================================================================================

✓ Connected to database: react-bootstrap-form-backend
  Host: localhost

Test 1: Verify all auth tables exist
--------------------------------------------------------------------------------
  ✓ Table 'auth_users' exists
  ✓ Table 'auth_roles' exists
  ... (all 10 tables)

✓ PASS: All 10 auth tables exist

Test 2: Verify foreign key constraints
--------------------------------------------------------------------------------
  ✓ FK 'fk_auth_user_roles_user' is correct (DELETE CASCADE, UPDATE RESTRICT)
  ... (all 7 foreign keys)

✓ PASS: All foreign key constraints are correctly configured

Test 3: Verify indexes created on appropriate columns
--------------------------------------------------------------------------------
  ✓ Index 'idx_auth_users_status' on (status)
  ... (all 16 indexes)

✓ PASS: All indexes are correctly created

Test 4: Verify default roles inserted
--------------------------------------------------------------------------------
  ✓ Role 'Super Admin' exists with correct description
  ... (all 5 roles)

✓ PASS: All default roles are present with correct descriptions

Test 5: Test UUID generation uniqueness
--------------------------------------------------------------------------------
Generated: 10000 UUIDs
Unique: 10000 UUIDs
Duplicates: 0

✓ PASS: All UUIDs are unique and properly formatted (UUID v4)

================================================================================
TEST SUMMARY
================================================================================

Total Tests:  5
✓ Passed:     5
✗ Failed:     0

✓ SUCCESS: All database schema integrity tests passed!
```

### Troubleshooting

#### Database Connection Failed

**Error**: `✗ ERROR: Could not connect to database`

**Solution**:
1. Verify MySQL server is running
2. Check database credentials in `.env` or environment variables
3. Ensure database exists: `CREATE DATABASE IF NOT EXISTS react-bootstrap-form-backend;`

#### Missing Tables

**Error**: `✗ FAIL: Missing tables: auth_users, auth_roles, ...`

**Solution**: Run the migration script first:
```bash
php backend/migrate-auth-schema.php
```

#### Foreign Key Constraint Issues

**Error**: `✗ FK '...' has issues: DELETE rule mismatch`

**Solution**: 
1. Drop and recreate the affected table
2. Re-run the migration script
3. If using an existing database, manually add the constraint:
```sql
ALTER TABLE auth_sessions 
ADD CONSTRAINT fk_auth_sessions_user 
FOREIGN KEY (user_id) REFERENCES auth_users(id) 
ON DELETE CASCADE ON UPDATE RESTRICT;
```

#### Missing Indexes

**Error**: `✗ Index '...' is MISSING`

**Solution**: Add the missing index manually:
```sql
CREATE INDEX idx_auth_users_status ON auth_users(status);
```

Or re-run the migration script.

#### Missing Default Roles

**Error**: `✗ Role '...' is MISSING`

**Solution**: Insert the missing roles:
```sql
INSERT IGNORE INTO auth_roles (id, name, description) VALUES
('00000000-0000-4000-8000-000000000001', 'Super Admin', 'Full system access'),
('00000000-0000-4000-8000-000000000002', 'Admin', 'User and catalogue administration'),
('00000000-0000-4000-8000-000000000003', 'Manager', 'Catalogue management'),
('00000000-0000-4000-8000-000000000004', 'Seller', 'Seller operations'),
('00000000-0000-4000-8000-000000000005', 'Customer', 'Storefront customer');
```

#### UUID Generation Issues

**Error**: `✗ FAIL: Found duplicate UUID(s)`

**Solution**: This is extremely rare. Verify PHP's `random_bytes()` function is working correctly and check for cryptographic library issues.

## Test Maintenance

### Adding New Tables

When adding new auth tables to the schema:

1. Add table name to `$requiredTables` array in Test 1
2. If the table has foreign keys, add them to `$expectedForeignKeys` in Test 2
3. If the table has indexes, add them to `$expectedIndexes` in Test 3

### Modifying Foreign Keys

If foreign key rules change:

1. Update the expected rules in `$expectedForeignKeys`
2. Document the rationale for the change
3. Run the test to verify

### Adding New Default Roles

If new roles are added:

1. Add them to `$expectedRoles` array in Test 4
2. Update the role count in the documentation

## Performance Considerations

- **Test Duration**: ~1-2 seconds for standard execution
- **UUID Generation Test**: Generates 10,000 UUIDs, takes ~500ms
- **Database Queries**: Uses INFORMATION_SCHEMA queries which may be slower on large databases

## Security Considerations

- Test runs read-only queries (except UUID generation test which is in-memory)
- No test data is created or modified in the database
- Safe to run on production databases (read-only verification)
- UUID generation uses cryptographically secure `random_bytes()`

## Integration with CI/CD

This test can be integrated into continuous integration pipelines:

```yaml
# Example GitHub Actions workflow
- name: Verify Database Schema
  run: php backend/tests/verify-schema-integrity.php
```

Exit codes:
- `0`: All tests passed
- `1`: One or more tests failed

## Related Documentation

- [Authentication Schema](../database/auth-schema.sql)
- [Migration Script](../migrate-auth-schema.php)
- [Database Configuration](../config/database.php)
- [Requirements Document](../../.kiro/specs/shopmart-auth-completion/requirements.md)
- [Design Document](../../.kiro/specs/shopmart-auth-completion/design.md)

## Author

Created as part of Task 1.3 in the ShopMart Authentication System Completion specification.

## Change Log

| Date | Version | Changes |
|------|---------|---------|
| 2024 | 1.0.0 | Initial implementation of schema integrity verification test |
