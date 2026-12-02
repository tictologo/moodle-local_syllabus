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

use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\history\recorder;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\validation_exception;

/**
 * Optional link of a unit with Moodle course categories, one per purpose (HU-PRO-14, RN-GEN-04, QN-PRO-6).
 *
 * The link only helps to find courses: nothing in Syllabus requires it (CA-PRO-14.1) and it never grants authority,
 * because the permission is evaluated on Syllabus assignments and capabilities, never on roles in a category
 * (CA-PRO-14.4, CA-GEN-01.8). The curriculum manager records and removes it on an active unit (unit_manage); both
 * changes stay in the history of the unit (CA-PRO-14.2). A category deleted in Moodle keeps the link, shown as
 * "category not available" (E1).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class category_link {
    /** @var string Table. */
    public const TABLE = 'local_syllabus_unit_category';

    /** @var string[] Purposes of a link (HU-PRO-14, step 2). */
    public const PURPOSES = ['offer', 'design', 'seed', 'history'];

    /**
     * Links a unit with a category for a purpose, replacing the earlier link of that purpose.
     *
     * @param int $userid Curriculum manager.
     * @param int $unitid Unit.
     * @param string $purpose One of PURPOSES.
     * @param int $categoryid Moodle course category.
     * @throws \local_syllabus\local\access\access_denied_exception If the user may not manage the unit.
     * @throws validation_exception If the purpose or the category are not valid.
     */
    public static function link(int $userid, int $unitid, string $purpose, int $categoryid): void {
        global $DB;
        code_generator::with_lock(function () use ($DB, $userid, $unitid, $purpose, $categoryid): void {
            $target = target::unit($unitid);
            $decision = permission_service::require_access($userid, action::UNIT_MANAGE, $target);
            $errors = [];
            if (!in_array($purpose, self::PURPOSES, true)) {
                $errors['purpose'] = get_string('required');
            }
            // Only a category that exists and that the manager sees, never a hidden one sent by hand.
            $category = $DB->get_record('course_categories', ['id' => $categoryid], 'id, visible');
            $hidden = $category && !$category->visible && !has_capability(
                'moodle/category:viewhiddencategories',
                \core\context\coursecat::instance($categoryid),
                $userid
            );
            if (!$category || $hidden) {
                $errors['categoryid'] = get_string('unitcat:error:category', 'local_syllabus');
            }
            validation_exception::throw_if($errors);
            $now = institutional_clock::now();
            $old = $DB->get_record(self::TABLE, ['unitid' => $unitid, 'purpose' => $purpose]);
            if ($old && (int) $old->categoryid === $categoryid) {
                return;
            }
            $transaction = $DB->start_delegated_transaction();
            if ($old) {
                $DB->update_record(self::TABLE, (object) ['id' => $old->id, 'categoryid' => $categoryid,
                    'timemodified' => $now, 'usermodified' => $userid]);
            } else {
                $DB->insert_record(self::TABLE, (object) ['unitid' => $unitid, 'purpose' => $purpose,
                    'categoryid' => $categoryid, 'timecreated' => $now, 'timemodified' => $now, 'usermodified' => $userid]);
            }
            recorder::record(target::UNIT, $unitid, $unitid, 'category_link', $userid, $decision->capacity, [
                'purpose' => $purpose,
                'categoryid' => $categoryid,
                'old' => $old ? (int) $old->categoryid : null,
            ]);
            $transaction->allow_commit();
        });
    }

    /**
     * Removes the link of a purpose.
     *
     * @param int $userid Curriculum manager.
     * @param int $unitid Unit.
     * @param string $purpose One of PURPOSES.
     * @throws \local_syllabus\local\access\access_denied_exception If the user may not manage the unit.
     * @throws validation_exception If there is no such link.
     */
    public static function unlink(int $userid, int $unitid, string $purpose): void {
        global $DB;
        code_generator::with_lock(function () use ($DB, $userid, $unitid, $purpose): void {
            $target = target::unit($unitid);
            $decision = permission_service::require_access($userid, action::UNIT_MANAGE, $target);
            $old = $DB->get_record(self::TABLE, ['unitid' => $unitid, 'purpose' => $purpose]);
            if (!$old) {
                throw new validation_exception(['purpose' => get_string('unitcat:error:nolink', 'local_syllabus')]);
            }
            $transaction = $DB->start_delegated_transaction();
            $DB->delete_records(self::TABLE, ['id' => $old->id]);
            recorder::record(target::UNIT, $unitid, $unitid, 'category_unlink', $userid, $decision->capacity, [
                'purpose' => $purpose,
                'categoryid' => (int) $old->categoryid,
            ]);
            $transaction->allow_commit();
        });
    }

    /**
     * Links of a unit in the order of PURPOSES, with the name of the category as the reader may see it.
     *
     * The caller has already required the reading of the unit. The category is resolved for the reader with the
     * category API of Moodle: a category that no longer exists, or that the reader may not see (hidden when it was
     * linked or afterwards), gives the same null name, shown as "category not available" (Codex S16-S19, H2).
     *
     * @param int $unitid Unit.
     * @param int $userid Reader.
     * @return \stdClass[] purpose, categoryid and name (null: category not available to the reader).
     */
    public static function for_unit(int $unitid, int $userid): array {
        global $DB;
        $rows = $DB->get_records(self::TABLE, ['unitid' => $unitid], '', 'purpose, categoryid');
        $user = \core_user::get_user($userid);
        $links = [];
        foreach (self::PURPOSES as $purpose) {
            if (!isset($rows[$purpose])) {
                continue;
            }
            $categoryid = (int) $rows[$purpose]->categoryid;
            $category = $user ? \core_course_category::get($categoryid, IGNORE_MISSING, false, $user) : null;
            $links[] = (object) [
                'purpose' => $purpose,
                'categoryid' => $categoryid,
                'name' => $category ? $category->get_formatted_name() : null,
            ];
        }
        return $links;
    }

    /**
     * Categories that may be linked, with their path, for a select.
     *
     * @return array<int, string>
     */
    public static function options(): array {
        return \core_course_category::make_categories_list();
    }
}
