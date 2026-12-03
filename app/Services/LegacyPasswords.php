<?php

namespace App\Services;

class LegacyPasswords
{
    public function verify(string $password, ?string $stored): bool
    {
        if (! $stored) {
            return false;
        }

        if (str_starts_with($stored, '$')) {
            return password_verify($password, $stored);
        }

        // ASP.NET Identity V2 and V3 store a format marker ahead of the PBKDF2 parameters.
        $decoded = base64_decode($stored, true);
        if ($decoded === false || $decoded === '') {
            return false;
        }

        if ($decoded[0] === "\x00" && strlen($decoded) === 49) {
            return hash_equals(substr($decoded, 17), hash_pbkdf2('sha1', $password, substr($decoded, 1, 16), 1000, 32, true));
        }

        if ($decoded[0] !== "\x01" || strlen($decoded) < 45) {
            return false;
        }

        ['prf' => $prf, 'rounds' => $rounds, 'saltLength' => $saltLength] =
            unpack('Nprf/Nrounds/NsaltLength', substr($decoded, 1, 12));
        $algorithm = ['sha1', 'sha256', 'sha512'][$prf] ?? null;
        $keyLength = strlen($decoded) - 13 - $saltLength;
        if (! $algorithm || $rounds < 1 || $rounds > 1000000 || $saltLength < 16 || $keyLength < 16) {
            return false;
        }

        $salt = substr($decoded, 13, $saltLength);
        $expected = substr($decoded, 13 + $saltLength);

        return hash_equals($expected, hash_pbkdf2($algorithm, $password, $salt, $rounds, $keyLength, true));
    }
}
