<?php

namespace App\Services;

/**
 * Sends a RADIUS Disconnect-Request (RFC 5176) so the router kicks a user off
 * immediately instead of waiting for Session-Timeout.
 * MikroTik needs: /radius incoming set accept=yes port=3799
 */
class RadiusDisconnect
{
    public const ACK = 41;

    public const NAK = 42;

    /** Returns the reply code (41 ACK / 42 NAK), or null if the router didn't answer. */
    public function send(string $nasIp, string $secret, string $username, ?string $sessionId = null, int $port = 3799): ?int
    {
        $packet = self::buildPacket(random_int(0, 255), $secret, $username, $sessionId);

        $socket = @stream_socket_client("udp://{$nasIp}:{$port}", $errno, $error, 2);

        if (! $socket) {
            return null;
        }

        stream_set_timeout($socket, 2);
        fwrite($socket, $packet);
        $reply = fread($socket, 4096);
        fclose($socket);

        return $reply !== false && strlen($reply) >= 20 ? ord($reply[0]) : null;
    }

    public static function buildPacket(int $identifier, string $secret, string $username, ?string $sessionId = null): string
    {
        $attributes = self::attribute(1, $username); // User-Name

        if ($sessionId) {
            $attributes .= self::attribute(44, $sessionId); // Acct-Session-Id
        }

        $code = chr(40); // Disconnect-Request
        $id = chr($identifier);
        $length = pack('n', 20 + strlen($attributes));
        $authenticator = md5($code.$id.$length.str_repeat("\0", 16).$attributes.$secret, true);

        return $code.$id.$length.$authenticator.$attributes;
    }

    protected static function attribute(int $type, string $value): string
    {
        return chr($type).chr(strlen($value) + 2).$value;
    }
}
