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

namespace local_syllabus\local\notification;

/**
 * Sends the notifications of the catalogue N1 to N10 through the Messaging API (HU-GEN-06, base of S3).
 *
 * Each sender resolves its recipients at the instant of sending; the dispatcher drops the ones that are not
 * active (deleted, suspended, without login or the guest), so a notification never reaches an account that
 * could not open it. The link of every message points to a page that evaluates the permission again
 * (CA-GEN-06.7). Providers are declared in db/messages.php, one per approved row with an event of origin
 * (CA-GEN-06.9): submitted (N1), returned (N2 and N8), withdrawn (N3), approvalwarnings (N4), newrevision (N5),
 * exceptiongranted (N6), requestsent (N7), assignment (N9), trackingblocked (N10), and since S18 observationattended
 * and registrationexpiry.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class dispatcher {
    /** @var string Provider N9: assignment created, changed or revoked, start and end coming soon. */
    public const PROVIDER_ASSIGNMENT = 'assignment';

    /** @var string Provider N1: record submitted for review. */
    public const PROVIDER_SUBMITTED = 'submitted';

    /** @var string Provider N2: result of a review, returned with observations or approved (RN-APR-18). */
    public const PROVIDER_RESULT = 'returned';

    /** @var string Provider N3: record withdrawn from review (D-034). */
    public const PROVIDER_WITHDRAWN = 'withdrawn';

    /** @var string Provider N4: approval with warnings (D-025). */
    public const PROVIDER_WARNINGS = 'approvalwarnings';

    /** @var string Provider N5: new current revision of a syllabus, to the receiving plans (HU-PLA-12). */
    public const PROVIDER_NEWREVISION = 'newrevision';

    /** @var string Provider N6: manual exception granted to the checklist of a request (D-029). */
    public const PROVIDER_EXCEPTION = 'exceptiongranted';

    /** @var string Provider N7: request sent to CREA (HU-SOL-06). */
    public const PROVIDER_REQUESTSENT = 'requestsent';

    /** @var string Provider N10: simulated block of a project by an academic novelty (D-033). */
    public const PROVIDER_BLOCKED = 'trackingblocked';

    /** @var string Provider: response of CREA to an observation of tracking (HU-SEG-06). */
    public const PROVIDER_ATTENDED = 'observationattended';

    /** @var string Provider: coming end of the recorded validity of a qualified registration (HU-PRO-15). */
    public const PROVIDER_REGISTRATION = 'registrationexpiry';

    /** @var string[] Providers declared in db/messages.php. */
    public const PROVIDERS = [
        self::PROVIDER_SUBMITTED,
        self::PROVIDER_RESULT,
        self::PROVIDER_WITHDRAWN,
        self::PROVIDER_WARNINGS,
        self::PROVIDER_NEWREVISION,
        self::PROVIDER_EXCEPTION,
        self::PROVIDER_REQUESTSENT,
        self::PROVIDER_ASSIGNMENT,
        self::PROVIDER_BLOCKED,
        self::PROVIDER_ATTENDED,
        self::PROVIDER_REGISTRATION,
    ];

    /**
     * Sends a notification to one user, if the user is active.
     *
     * Strings are resolved in the language of the recipient: the caller passes the identifiers.
     *
     * @param string $provider One of PROVIDERS.
     * @param int $touserid Recipient.
     * @param string $subjectkey String identifier of the subject (local_syllabus).
     * @param string $bodykey String identifier of the body (local_syllabus).
     * @param \stdClass $a Values of the strings.
     * @param \core\url $url Link, to a page that checks the permission again.
     * @return bool Whether the message was handed to the Messaging API.
     */
    public static function send(
        string $provider,
        int $touserid,
        string $subjectkey,
        string $bodykey,
        \stdClass $a,
        \core\url $url
    ): bool {
        if (!in_array($provider, self::PROVIDERS, true)) {
            throw new \coding_exception('Unknown Syllabus message provider: ' . $provider);
        }
        $user = self::active_user($touserid);
        if (!$user) {
            return false;
        }
        $strings = get_string_manager();
        $lang = $user->lang ?: null;
        $subject = $strings->get_string($subjectkey, 'local_syllabus', $a, $lang);
        $body = $strings->get_string($bodykey, 'local_syllabus', $a, $lang);

        $message = new \core\message\message();
        $message->component = 'local_syllabus';
        $message->name = $provider;
        $message->userfrom = \core_user::get_noreply_user();
        $message->userto = $user;
        $message->subject = $subject;
        $message->fullmessage = $body . "\n\n" . $url->out(false);
        $message->fullmessageformat = FORMAT_PLAIN;
        $message->fullmessagehtml = \html_writer::tag('p', s($body))
            . \html_writer::tag('p', \html_writer::link($url, s($subject)));
        $message->smallmessage = $subject;
        $message->notification = 1;
        $message->contexturl = $url->out(false);
        // A short text for the link: the popover of the notifications shows it next to the subject (AG-23).
        $message->contexturlname = $strings->get_string('notify:linkname', 'local_syllabus', null, $lang);
        return (bool) message_send($message);
    }

    /**
     * The recipient if active, with the fields the Messaging API needs.
     *
     * @param int $userid User.
     * @return \stdClass|null
     */
    private static function active_user(int $userid): ?\stdClass {
        if ($userid <= 0 || isguestuser($userid)) {
            return null;
        }
        $user = \core_user::get_user($userid);
        if (!$user || $user->deleted || $user->suspended || $user->auth === 'nologin') {
            return null;
        }
        return $user;
    }
}
