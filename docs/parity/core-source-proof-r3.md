# REVISION 3: source proof and policy

All 13 discovery identities match raw and LF hashes of accepted Git source ba9a2d475bd255518641c94d5492ad5b2e0cf44b.
The include chain is wp-settings.php -> compat.php -> sodium_compat/autoload.php, before the SHORTINIT return.
The fallback is entered when sodium_crypto_box is absent. Native extension status is captured before bootstrap for the final policy.
No claim about absence of a system package follows from this PHP process observation.

Policy: retain all 45 required files. Permit only the 13 reviewed conditional files, with exact hashes.
For PHP 8.2/8.3 with native Sodium absent, all 13 are required. With native Sodium present, all 13 must be absent.
Other PHP versions/conditions are rejected. Partial fallback sets and extra autoloaded classes are rejected.
The complete 3,337-file catalog is identity-only and is not the execution allowlist.
Compatibility files declare functions/classes/constants and autoloaders; crypto functions are not invoked by the inspected bootstrap edges.
Recursive require_once edges return to the already included autoload file. No plugin, theme, drop-in or post-SHORTINIT include is approved.

| Core relative ID | Include parent:line | Condition | Raw/LF SHA-256 |
| --- | --- | --- | --- |
| wp-includes/sodium_compat/autoload-php7.php | wp-includes/sodium_compat/autoload.php:41 | PHP >= 7 | 1578b1c6f97fe3bd1417e6b493c4f55b1666659b1e6dafa3b22d7730f90f1144 |
| wp-includes/sodium_compat/autoload.php | wp-includes/compat.php:451 | sodium_crypto_box absent | 6d07afe8f71a5cd49d55261a1d18467d1b5fbb9aff1ddfe71dae92a1a04f6731 |
| wp-includes/sodium_compat/lib/constants.php | wp-includes/sodium_compat/lib/sodium_compat.php:998 | Sodium namespace CRYPTO_AUTH_BYTES absent | e211d55b064f9f8c6994e16efc6d3308ef943ebf1845c8d224e694f2660c10c3 |
| wp-includes/sodium_compat/lib/namespaced.php | wp-includes/sodium_compat/autoload.php:55 | PHP >= 5.3 | 476eb188ce7b66400c21748efb5accfc282ea02474a793042594452ee582392a |
| wp-includes/sodium_compat/lib/php72compat.php | wp-includes/sodium_compat/autoload.php:72,75 | Sodium extension absent | 45369eb57707c4b2b43333e57a018a3f2bc8372c35524189c70aa44e36592b74 |
| wp-includes/sodium_compat/lib/php72compat_const.php | wp-includes/sodium_compat/autoload.php:65 | Sodium extension and SCALARMULT_BYTES absent | 040aaf18aa07506264d40a64e83e8dc8e60a0c704bc5685f9301ec00fc527f07 |
| wp-includes/sodium_compat/lib/php84compat.php | wp-includes/sodium_compat/autoload.php:78 | PHP < 8.4 or Sodium extension absent | 153ca2d911ca75988264abc5be241fd0331bbd5d2580fe502ec6e6f89361d388 |
| wp-includes/sodium_compat/lib/php84compat_const.php | wp-includes/sodium_compat/autoload.php:58 | SODIUM_CRYPTO_AEAD_AEGIS128L_KEYBYTES absent | 5164dd202126ef19dfdb7303347bb3c6977f9ef45c6b117c02fde01d3ab499d6 |
| wp-includes/sodium_compat/lib/ristretto255.php | wp-includes/sodium_compat/autoload.php:81 | unconditional in compatibility autoload | 02ec4fdd5a82cc16b00f186a34e0595d41e93d154b09847f1bf4a021068d81df |
| wp-includes/sodium_compat/lib/sodium_compat.php | wp-includes/sodium_compat/autoload.php:56 | PHP >= 5.3 | f5674de460faa89c032b8c62e885a16b6e60e04a71e953b8a0d8b82f389aae50 |
| wp-includes/sodium_compat/lib/stream-xchacha20.php | wp-includes/sodium_compat/autoload.php:80 | unconditional in compatibility autoload | 2e1269a2d5bb91448bea51525d76c6eb33a70acf69eb412d8425ba04b8aaa28b |
| wp-includes/sodium_compat/src/Compat.php | wp-includes/sodium_compat/autoload.php:46 | Compat class absent | 139362e4612380a35df023885794cf1b9de903fa661f059ff7b6389bea198bc8 |
| wp-includes/sodium_compat/src/SodiumException.php | wp-includes/sodium_compat/autoload.php:50 | SodiumException class absent | 4dc4b39dfd4ec7932aa9680ee915ec5c407e3bf6699f3f694102b292543e8b04 |
