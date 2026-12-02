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

namespace local_syllabus\local\unit;

use local_syllabus\local\access\policy;
use local_syllabus\local\assignment\assignment_service;
use local_syllabus\local\notification\dispatcher;
use local_syllabus\local\time\institutional_clock;

/**
 * Alert of the coming end of the recorded validity of a qualified registration (HU-PRO-15, RN-PRO-10, D-044 c).
 *
 * The offsets are months before the end recorded, from the setting local_syllabus/registrationalertmonths (by default
 * 18 and 13), which only the technical administrator changes (CA-PRO-15.4). The renewal is requested no less than
 * 12 months before the end (Decree 1075 of 2015, art. 2.5.3.2.10.1, as modified by Decree 1330 of 2019; cotejo A5), so
 * both defaults leave time to prepare it. The alert works on the registration with the latest end of each active
 * programme: an archived programme gets no notice (CA-PRO-15.3) and a renewal recorded with a later end replaces the
 * old one. Each notice is written to local_syllabus_reminder before it is sent, once per registration, offset and
 * recipient (CA-PRO-15.1). When the task finds several offsets reached (a registration recorded late, or a day of cron
 * missed), it sends only the nearest one. The text says that the alert comes from the data recorded in Syllabus and
 * not from a query to the Ministry (CA-PRO-15.2, CA-PRO-06.5).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class registration_alert {
    /** @var string Kind of the reminders of this alert in local_syllabus_reminder (offset in months). */
    public const KIND = 'registration';

    /** @var int Longest offset accepted, in months. */
    public const MAX_MONTHS = 120;

    /**
     * @var int Least notice of a renewal request before the end under the general rule, in months (Decree 1075 of 2015,
     * art. 2.5.3.2.3.2.12, as modified by Decree 529 of 2024, art. 3). Accredited programmes and procedures before the CNA
     * may follow special rules (art. 2.5.3.2.9.3): the date is a reference, never a deadline (D-099 c).
     */
    public const LEGAL_MONTHS = 12;

    /** @var int Registrations read at once; the run goes through every page (Codex S16-S19, H6). */
    public const PAGE_SIZE = 200;

    /** @var string Capability of the curriculum manager, recipient of every alert. */
    private const CAP_MANAGER = 'local/syllabus:manageunits';

    /**
     * Offsets in months from the setting, valid, without repetitions, longest first.
     *
     * @return int[]
     */
    public static function offsets(): array {
        $months = [];
        foreach (explode(',', (string) get_config('local_syllabus', 'registrationalertmonths')) as $value) {
            $value = trim($value);
            if ($value !== '' && ctype_digit($value) && (int) $value > 0 && (int) $value <= self::MAX_MONTHS) {
                $months[(int) $value] = (int) $value;
            }
        }
        krsort($months);
        return array_values($months);
    }

    /**
     * First day of an offset: the same day of the month, the given months before the end, in the institutional zone.
     *
     * @param int $expirydate End recorded (start of its day).
     * @param int $months Offset.
     * @return int Start of that day.
     */
    public static function threshold(int $expirydate, int $months): int {
        $day = (new \DateTimeImmutable('@' . $expirydate))->setTimezone(institutional_clock::timezone())->setTime(0, 0, 0);
        // Calendar months: a day that the earlier month lacks becomes its last day (31 May less 18 months is 30 November),
        // never the first day of the following month.
        $index = (int) $day->format('Y') * 12 + (int) $day->format('n') - 1 - $months;
        $first = $day->setDate(intdiv($index, 12), $index % 12 + 1, 1);
        return $first->setDate(
            (int) $first->format('Y'),
            (int) $first->format('n'),
            min((int) $day->format('j'), (int) $first->format('t'))
        )->getTimestamp();
    }

    /**
     * Reference date to file the renewal under the general rule: the legal notice before the recorded end (HU-PRO-15,
     * A5 of the normative check). Not a deadline for every programme: special rules may apply (D-099 c, Codex S16-S19 H7).
     *
     * @param int $expirydate End recorded.
     * @return int Start of that day.
     */
    public static function deadline(int $expirydate): int {
        return self::threshold($expirydate, self::LEGAL_MONTHS);
    }

    /**
     * Values of the texts of a notice: unit, resolution, end, reference date of the general rule and whether it has passed.
     *
     * @param \stdClass $registration Registration (resolution, expirydate; code and name for the unit, if given).
     * @param int|null $now Instant; null for now.
     * @return \stdClass
     */
    public static function texts(\stdClass $registration, ?int $now = null): \stdClass {
        $now = $now ?? institutional_clock::now();
        $deadline = self::deadline((int) $registration->expirydate);
        return (object) [
            'unit' => isset($registration->code) ? $registration->code . ' ' . $registration->name : '',
            'resolution' => $registration->resolution,
            'date' => institutional_clock::format((int) $registration->expirydate, 'Y-m-d'),
            'deadline' => institutional_clock::format($deadline, 'Y-m-d'),
            'late' => $now > institutional_clock::day_end($deadline),
        ];
    }

    /**
     * Nearest offset reached by a registration at an instant: its first day has arrived and the validity has not ended.
     *
     * @param \stdClass $registration Registration (expirydate).
     * @param int|null $now Instant; null for now.
     * @return int|null Months, or null if no offset applies.
     */
    public static function reached(\stdClass $registration, ?int $now = null): ?int {
        $now = $now ?? institutional_clock::now();
        $expiry = (int) $registration->expirydate;
        if ($expiry <= 0 || $now > institutional_clock::day_end($expiry)) {
            return null;
        }
        $nearest = null;
        foreach (self::offsets() as $months) {
            if ($now >= self::threshold($expiry, $months)) {
                $nearest = $months;
            }
        }
        return $nearest;
    }

    /**
     * Registration of a programme that the alert follows: the one with the latest end recorded.
     *
     * @param int $unitid Programme.
     * @return \stdClass|null
     */
    public static function current(int $unitid): ?\stdClass {
        global $DB;
        $rows = $DB->get_records('local_syllabus_registration', ['unitid' => $unitid], 'expirydate DESC, id DESC', '*', 0, 1);
        return $rows ? reset($rows) : null;
    }

    /**
     * Notice of the record of a programme: the registration followed and its offset, if one is reached and the programme
     * is active (HU-PRO-15, step 3).
     *
     * @param \stdClass $unit Unit (id, unittype, status).
     * @return \stdClass|null registration and months, or null.
     */
    public static function notice(\stdClass $unit): ?\stdClass {
        if ($unit->unittype !== unit_service::TYPE_PROGRAM || (int) $unit->status !== unit_service::ACTIVE) {
            return null;
        }
        $registration = self::current((int) $unit->id);
        $months = $registration ? self::reached($registration) : null;
        return $months === null ? null : (object) ['registration' => $registration, 'months' => $months];
    }

    /**
     * Recipients of the alert of a programme: the curriculum managers and the academic lead of the programme, with the
     * current substitute (HU-PRO-15, QN-PRO-7). Inactive accounts are dropped by the dispatcher.
     *
     * @param int $unitid Programme.
     * @param int[]|null $managers Curriculum managers already read by the caller; null to read them.
     * @return int[] User ids.
     */
    public static function recipients(int $unitid, ?array $managers = null): array {
        $managers = $managers ?? self::managers();
        $users = array_combine($managers, $managers) ?: [];
        foreach ([policy::ROLE_RESPONSIBLE, policy::ROLE_SUBSTITUTE] as $role) {
            foreach (assignment_service::current_users($unitid, $role) as $userid) {
                $users[$userid] = $userid;
            }
        }
        return array_values($users);
    }

    /**
     * Curriculum managers: users with the capability in the system context. Site administrators without a role are not
     * curriculum managers (D-070): the role check ignores them.
     *
     * @return int[] User ids.
     */
    private static function managers(): array {
        $managers = get_users_by_capability(\context_system::instance(), self::CAP_MANAGER, 'u.id', 'u.id');
        return array_map('intval', array_keys($managers));
    }

    /**
     * Sends the alerts due at an instant (the daily task).
     *
     * The candidates are read in pages by end and id, so every programme within the longest offset is reached in each
     * run, however many there are. A notice is marked as sent only when the Messaging API accepted it: a recipient whose
     * account was inactive, or a failure of the message, is tried again in the next run while the offset applies, and a
     * notice already accepted is never repeated (Codex S16-S19, H6).
     *
     * @param int|null $now Instant; null for now.
     * @return int Notices handed to the Messaging API.
     */
    public static function run(?int $now = null): int {
        global $DB;
        $offsets = self::offsets();
        if (!$offsets) {
            return 0;
        }
        $now = $now ?? institutional_clock::now();
        $today = institutional_clock::day_start($now);
        $horizon = (new \DateTimeImmutable('@' . $today))->setTimezone(institutional_clock::timezone())
            ->modify('+' . (max($offsets) + 1) . ' months')->getTimestamp();
        // The latest registration of each active programme whose end falls between today and the longest offset (with a
        // month of margin, because months are not symmetric: reached() decides the exact day), after the last one read.
        $sql = "SELECT r.id, r.unitid, r.resolution, r.expirydate, u.code, u.name
                  FROM {local_syllabus_registration} r
                  JOIN {local_syllabus_unit} u ON u.id = r.unitid
                 WHERE u.unittype = :program AND u.status = :active
                       AND r.expirydate >= :today AND r.expirydate <= :horizon
                       AND (r.expirydate > :afterdate OR (r.expirydate = :afterdate2 AND r.id > :afterid))
                       AND NOT EXISTS (
                           SELECT 1
                             FROM {local_syllabus_registration} r2
                            WHERE r2.unitid = r.unitid
                                  AND (r2.expirydate > r.expirydate OR (r2.expirydate = r.expirydate AND r2.id > r.id))
                       )
              ORDER BY r.expirydate, r.id";
        $params = ['program' => unit_service::TYPE_PROGRAM, 'active' => unit_service::ACTIVE, 'today' => $today,
            'horizon' => $horizon];
        $sent = 0;
        $managers = null;
        $after = [-1, 0];
        do {
            $page = $DB->get_records_sql(
                $sql,
                $params + ['afterdate' => $after[0], 'afterdate2' => $after[0], 'afterid' => $after[1]],
                0,
                self::PAGE_SIZE
            );
            foreach ($page as $registration) {
                $after = [(int) $registration->expirydate, (int) $registration->id];
                $months = self::reached($registration, $now);
                if ($months === null) {
                    continue;
                }
                $done = $DB->get_records_menu(
                    'local_syllabus_reminder',
                    ['kind' => self::KIND, 'itemid' => $registration->id, 'offsetdays' => $months],
                    '',
                    'userid, id'
                );
                // The managers are read once per run, and only when a notice is due.
                $managers = $managers ?? self::managers();
                foreach (self::recipients((int) $registration->unitid, $managers) as $userid) {
                    if (isset($done[$userid]) || !self::send($userid, $registration, $now)) {
                        continue;
                    }
                    // Marked once accepted: what was not delivered stays pending for the next run.
                    $DB->insert_record('local_syllabus_reminder', (object) [
                        'kind' => self::KIND,
                        'itemid' => $registration->id,
                        'userid' => $userid,
                        'offsetdays' => $months,
                        'timesent' => $now,
                    ]);
                    $sent++;
                }
            }
        } while (count($page) === self::PAGE_SIZE);
        return $sent;
    }

    /**
     * Forgets the notices sent for a registration whose end changed, so the new end is alerted again.
     *
     * @param int $registrationid Registration.
     */
    public static function forget(int $registrationid): void {
        global $DB;
        $DB->delete_records('local_syllabus_reminder', ['kind' => self::KIND, 'itemid' => $registrationid]);
    }

    /**
     * Sends one notice; a failure is logged and never stops the others.
     *
     * @param int $userid Recipient.
     * @param \stdClass $registration Registration with unitid, resolution, expirydate, code and name.
     * @param int $now Instant of the run.
     * @return bool
     */
    private static function send(int $userid, \stdClass $registration, int $now): bool {
        $a = self::texts($registration, $now);
        // After the reference date the text asks to check what was filed or which rule applies (D-099 c).
        $body = $a->late ? 'notify:registrationexpiry:bodylate' : 'notify:registrationexpiry:body';
        unset($a->late);
        $url = new \core\url('/local/syllabus/unit.php', ['id' => $registration->unitid, 'tab' => 'registration']);
        try {
            return dispatcher::send(
                dispatcher::PROVIDER_REGISTRATION,
                $userid,
                'notify:registrationexpiry:subject',
                $body,
                $a,
                $url
            );
        } catch (\Throwable $e) {
            debugging('Syllabus registration alert not sent: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return false;
        }
    }
}
