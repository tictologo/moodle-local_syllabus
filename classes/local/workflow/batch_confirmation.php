<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_syllabus\local\workflow;

use local_syllabus\local\time\institutional_clock;

/**
 * Confirmation of a grouped approval kept on the server (Codex S16-S19, H1).
 *
 * The confirmation page records, in the session of the decider, the records it showed: type, id, fingerprint and
 * version of each one. The confirmation travels as a random token. When the decider confirms, the token is consumed
 * once and only the records it covers can be approved: a list changed in the browser, a second submission of the same
 * confirmation or the confirmation of another user approve nothing that was not shown. Nothing is stored in the
 * database: an expired or lost confirmation only asks to select again.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class batch_confirmation {
    /** @var string Key in the session. */
    private const KEY = 'local_syllabus_batchconfirm';

    /** @var int Seconds a confirmation stays valid. */
    public const TTL = 1800;

    /** @var int Most confirmations kept at once in a session (several tabs). */
    private const MAX_OPEN = 5;

    /**
     * Records the rows shown in a confirmation and gives its token.
     *
     * @param int $userid Decider.
     * @param array[] $rows Each with type, id, contenthash and lockversion, as shown.
     * @return string Token of the confirmation.
     */
    public static function issue(int $userid, array $rows): string {
        global $SESSION;
        $now = institutional_clock::now();
        $open = self::open($now);
        $shown = [];
        foreach ($rows as $row) {
            $row = (array) $row;
            $shown[self::tuple($row)] = true;
        }
        $token = random_string(32);
        $open[$token] = ['userid' => $userid, 'expires' => $now + self::TTL, 'shown' => $shown];
        // The oldest go first when too many are open.
        $SESSION->{self::KEY} = array_slice($open, -self::MAX_OPEN, null, true);
        return $token;
    }

    /**
     * Consumes a confirmation: it can be used only once, by the user it was issued to, before it expires.
     *
     * @param int $userid Decider.
     * @param string $token Token.
     * @return array<string, true>|null Tuples «type:id:contenthash:lockversion» shown, or null if not valid.
     */
    public static function consume(int $userid, string $token): ?array {
        global $SESSION;
        $now = institutional_clock::now();
        $open = self::open($now);
        $entry = $token !== '' ? ($open[$token] ?? null) : null;
        unset($open[$token]);
        $SESSION->{self::KEY} = $open;
        if (!$entry || (int) $entry['userid'] !== $userid) {
            return null;
        }
        return $entry['shown'];
    }

    /**
     * Tuple that identifies a row as it was shown.
     *
     * @param array $row type, id, contenthash and lockversion.
     * @return string
     */
    public static function tuple(array $row): string {
        return (string) ($row['type'] ?? '') . ':' . (int) ($row['id'] ?? 0) . ':' . (string) ($row['contenthash'] ?? '')
            . ':' . (int) ($row['lockversion'] ?? -1);
    }

    /**
     * Confirmations of the session that have not expired.
     *
     * @param int $now Instant.
     * @return array
     */
    private static function open(int $now): array {
        global $SESSION;
        $open = isset($SESSION->{self::KEY}) && is_array($SESSION->{self::KEY}) ? $SESSION->{self::KEY} : [];
        return array_filter($open, fn($entry): bool => is_array($entry) && (int) ($entry['expires'] ?? 0) >= $now);
    }
}
