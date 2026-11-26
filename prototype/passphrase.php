<?php
$long = str_repeat('a', 72).'X'; $alt = str_repeat('a', 72).'Y';
$legacy = password_hash($long, PASSWORD_BCRYPT);
$argon = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
$pre = fn($p) => base64_encode(hash('sha256', $p, true));
$v = [
 'A prehash (sha256 then bcrypt)' => [
  fn($p) => password_hash($pre($p), PASSWORD_BCRYPT),
  fn($p, $h) => password_verify($pre($p), $h),
  'legacy bcrypt indistinguishable without a marker column; old hashes need a version flag'],
 'B Argon2id + silent rehash at sign-in' => [
  fn($p) => password_hash($p, $argon),
  fn($p, $h) => password_verify($p, $h),
  'bcrypt prefix detected, verify then rehash; a long legacy credential still accepts any ending until rehash'],
 'C Argon2id + forced change for legacy' => [
  fn($p) => password_hash($p, $argon),
  fn($p, $h) => password_verify($p, $h),
  'bcrypt prefix: sign in once, must_change_password set; user sets a new full passphrase (extra step)'],
];
foreach ($v as $n => [$hash, $check, $note]) {
  $h = $hash($long);
  echo "== $n\n";
  echo " new 73-char: full ok=", var_export($check($long, $h), true), " changed ending rejected=", var_export(!$check($alt, $h), true), "\n";
  echo " legacy bcrypt, changed ending accepted=", var_export(password_verify($alt, $legacy), true), " | $note\n";
  $d = $hash('dummy'); $t = microtime(true); $check('x', $d);
  echo " unknown-user dummy check ms=", round((microtime(true) - $t) * 1000, 1), " (dummy must use the same algorithm)\n";
}
echo "argon2id available: ", defined('PASSWORD_ARGON2ID') ? 'yes' : 'NO, fell back to bcrypt', "\n";
