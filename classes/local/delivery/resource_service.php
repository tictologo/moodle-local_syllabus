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

namespace local_syllabus\local\delivery;

use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\catalog\catalog_service;
use local_syllabus\local\history\recorder;
use local_syllabus\local\unit\code_generator;
use local_syllabus\local\validation_exception;

/**
 * Complementary resources of a delivery, always tied to topics of its scope (HU-INS-04, HU-INS-05).
 *
 * A resource has a name, a type of the catalogue, a file or a link, its authorship or origin, its condition of use and
 * its pedagogical intention; the guidance is optional (CA-INS-04.1). It belongs to one or more topics of the delivery
 * and never to a repository of loose materials (RN-INS-21, 22). Its file is stored once in the area resource of the
 * File API, item id = resource (ADR-007), however many topics use it (CA-INS-04.3), and is served only through the
 * effective permission (file_access::delivery_file).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class resource_service {
    /** @var string Table of the resources. */
    public const TABLE = 'local_syllabus_resource';

    /** @var string Table of the topics of each resource. */
    public const TOPICS = 'local_syllabus_resource_topic';

    /** @var string File area of the resources (ADR-007, item id = resource). */
    public const FILEAREA = 'resource';

    /** @var string Condition of use that marks a resource still to be verified (CA-INS-04.5). */
    public const PENDING = 'pending';

    /** @var string[] Conditions of use, in the order of the list (CA-INS-04.4). */
    public const CONDITIONS = ['own', 'open', 'institutional', 'authorized', 'readonly', self::PENDING];

    /** @var int Longest name and authorship. */
    public const MAX_SHORT = 255;

    /** @var int Longest link. */
    public const MAX_URL = 1333;

    /** @var int Longest intention or guidance, in characters. */
    public const MAX_TEXT = 20000;

    /** @var int Most resources in a delivery, so that a request cannot fill the database. */
    public const MAX_PER_DELIVERY = 300;

    /**
     * Options of the file manager of a resource: one file.
     *
     * @return array
     */
    public static function file_options(): array {
        global $CFG;
        return ['maxfiles' => 1, 'maxbytes' => (int) $CFG->maxbytes, 'subdirs' => 0];
    }

    /**
     * Creates or changes a resource with its topics and its file (CA-INS-04.1 to 04.3, CA-INS-05.1).
     *
     * @param int $userid Inputs collaborator, or academic lead without one.
     * @param int $deliveryid Delivery.
     * @param int $resourceid Resource to change, 0 to create.
     * @param array $data name, typeid, url, authorship, usecondition, intention, guidance.
     * @param int[] $deliverytopicids Topics of the delivery the resource belongs to.
     * @param int|null $filedraft Draft area of the user with the file, as it must stay; null keeps the stored one.
     * @return int Resource.
     * @throws access_denied_exception If the delivery or the resource is missing or may not be edited.
     * @throws validation_exception Naming each field rejected.
     */
    public static function save(
        int $userid,
        int $deliveryid,
        int $resourceid,
        array $data,
        array $deliverytopicids,
        ?int $filedraft = null
    ): int {
        global $DB;
        if ($resourceid) {
            $existing = $DB->get_record(self::TABLE, ['id' => $resourceid, 'deliveryid' => $deliveryid], 'id');
            if (!$existing) {
                permission_service::deny_not_found($userid, action::DELIVERY_EDIT, 'resource', $resourceid);
            }
        }
        return code_generator::with_lock(function () use (
            $DB,
            $userid,
            $deliveryid,
            $resourceid,
            $data,
            $deliverytopicids,
            $filedraft
        ): int {
            [$target, $decision] = delivery_service::require_edit($userid, $deliveryid);
            $scope = $DB->get_records_menu(delivery_service::TOPICS, ['deliveryid' => $deliveryid], '', 'id, topicid');
            $topics = array_values(array_unique(array_map('intval', $deliverytopicids)));
            $old = $resourceid ? $DB->get_record(self::TABLE, ['id' => $resourceid], '*', MUST_EXIST) : null;
            $values = self::clean($data, $old);
            $errors = $values['errors'];
            unset($values['errors']);
            if (!$topics) {
                $errors['topics'] = get_string('ins:error:resourcetopics', 'local_syllabus');
            } else if (array_diff($topics, array_map('intval', array_keys($scope)))) {
                // Only topics of the scope of this delivery (CA-INS-03.9): anything else is a forged id.
                $errors['topics'] = get_string('ins:error:notfinal', 'local_syllabus');
            }
            if ($filedraft !== null) {
                delivery_service::require_own_draft($userid);
            }
            $hasfile = $filedraft === null ? $old && self::file((int) $old->id) : self::draft_has_file($userid, $filedraft);
            $hasurl = $values['url'] !== null;
            if (!$hasfile && !$hasurl) {
                $errors['file'] = get_string('ins:error:fileorurl', 'local_syllabus');
            } else if ($hasfile && $hasurl) {
                $errors['url'] = get_string('ins:error:fileandurl', 'local_syllabus');
            }
            if (!$old && $DB->count_records(self::TABLE, ['deliveryid' => $deliveryid]) >= self::MAX_PER_DELIVERY) {
                $errors['name'] = get_string('ins:error:toomany', 'local_syllabus', self::MAX_PER_DELIVERY);
            }
            validation_exception::throw_if($errors);

            $now = \local_syllabus\local\time\institutional_clock::now();
            $transaction = $DB->start_delegated_transaction();
            $record = (object) ($values + ['timemodified' => $now, 'usermodified' => $userid]);
            if ($old) {
                $record->id = (int) $old->id;
                $DB->update_record(self::TABLE, $record);
                $id = (int) $old->id;
            } else {
                $record->deliveryid = $deliveryid;
                $record->timecreated = $now;
                $id = (int) $DB->insert_record(self::TABLE, $record);
            }
            $before = array_map('intval', $DB->get_fieldset_select(self::TOPICS, 'deliverytopicid', 'resourceid = ?', [$id]));
            foreach (array_diff($before, $topics) as $gone) {
                $DB->delete_records(self::TOPICS, ['resourceid' => $id, 'deliverytopicid' => $gone]);
            }
            foreach (array_diff($topics, $before) as $new) {
                $DB->insert_record(self::TOPICS, (object) ['resourceid' => $id, 'deliverytopicid' => $new]);
            }
            if ($filedraft !== null) {
                file_save_draft_area_files(
                    $filedraft,
                    \core\context\system::instance()->id,
                    'local_syllabus',
                    self::FILEAREA,
                    $id,
                    self::file_options()
                );
            }
            // A developed topic whose resources change has to be marked again (CA-INS-06.4).
            delivery_service::reopen(array_merge($before, $topics), $userid);
            delivery_service::touch($deliveryid, $userid);
            recorder::record(
                delivery_service::ENTITY,
                $deliveryid,
                $target->unitid,
                $old ? 'resource_update' : 'resource_add',
                $userid,
                $decision->capacity,
                [
                    'resourceid' => $id,
                    'usecondition' => $values['usecondition'],
                    'topics' => $topics,
                    'file' => $filedraft !== null ? (int) $hasfile : null,
                ] + $decision->history_details()
            );
            $transaction->allow_commit();
            return $id;
        });
    }

    /**
     * Deletes a resource of a draft delivery, with its file and its topics (CA-INS-04.9).
     *
     * @param int $userid Inputs collaborator, or academic lead without one.
     * @param int $resourceid Resource.
     * @throws access_denied_exception If the resource is missing or its delivery may not be edited.
     */
    public static function delete(int $userid, int $resourceid): void {
        global $DB;
        $resource = $DB->get_record(self::TABLE, ['id' => $resourceid], 'id, deliveryid');
        if (!$resource) {
            permission_service::deny_not_found($userid, action::DELIVERY_EDIT, 'resource', $resourceid);
        }
        code_generator::with_lock(function () use ($DB, $userid, $resource): void {
            [$target, $decision] = delivery_service::require_edit($userid, (int) $resource->deliveryid);
            $topics = array_map('intval', $DB->get_fieldset_select(
                self::TOPICS,
                'deliverytopicid',
                'resourceid = ?',
                [$resource->id]
            ));
            $transaction = $DB->start_delegated_transaction();
            $DB->delete_records(self::TOPICS, ['resourceid' => $resource->id]);
            $DB->delete_records(self::TABLE, ['id' => $resource->id]);
            get_file_storage()->delete_area_files(
                \core\context\system::instance()->id,
                'local_syllabus',
                self::FILEAREA,
                (int) $resource->id
            );
            delivery_service::reopen($topics, $userid);
            delivery_service::touch((int) $resource->deliveryid, $userid);
            recorder::record(
                delivery_service::ENTITY,
                (int) $resource->deliveryid,
                $target->unitid,
                'resource_delete',
                $userid,
                $decision->capacity,
                ['resourceid' => (int) $resource->id, 'topics' => $topics]
                + $decision->history_details()
            );
            $transaction->allow_commit();
        });
    }

    /**
     * Cleans and checks the fields of a resource.
     *
     * @param array $data Values received.
     * @param \stdClass|null $old Resource being changed, to keep a type no longer selectable.
     * @return array Values plus errors keyed by field.
     */
    private static function clean(array $data, ?\stdClass $old): array {
        $errors = [];
        $text = fn(string $key): string => trim((string) ($data[$key] ?? ''));
        $values = [
            'name' => $text('name'),
            'typeid' => (int) ($data['typeid'] ?? 0),
            'url' => $text('url'),
            'authorship' => $text('authorship'),
            'usecondition' => $text('usecondition'),
            'intention' => $text('intention'),
            'guidance' => $text('guidance'),
        ];
        foreach (['name', 'authorship', 'intention'] as $field) {
            if ($values[$field] === '') {
                $errors[$field] = get_string('ins:error:required', 'local_syllabus');
            }
        }
        foreach (['name', 'authorship'] as $field) {
            if (\core_text::strlen($values[$field]) > self::MAX_SHORT) {
                $errors[$field] = get_string('ins:error:toolong', 'local_syllabus', self::MAX_SHORT);
            }
        }
        foreach (['intention', 'guidance'] as $field) {
            if (\core_text::strlen($values[$field]) > self::MAX_TEXT) {
                $errors[$field] = get_string('ins:error:toolong', 'local_syllabus', self::MAX_TEXT);
            }
        }
        $keeptype = $old && (int) $old->typeid === $values['typeid'];
        if (
            !$values['typeid'] || (!$keeptype && !catalog_service::is_selectable(
                $values['typeid'],
                catalog_service::TYPE_RESOURCETYPE
            ))
        ) {
            $errors['typeid'] = get_string('ins:error:required', 'local_syllabus');
        }
        if (!in_array($values['usecondition'], self::CONDITIONS, true)) {
            $errors['usecondition'] = get_string('ins:error:required', 'local_syllabus');
        }
        if ($values['url'] !== '') {
            $clean = clean_param($values['url'], PARAM_URL);
            $scheme = strtolower((string) parse_url($clean, PHP_URL_SCHEME));
            if (
                $clean !== $values['url'] || !in_array($scheme, ['http', 'https'], true)
                    || \core_text::strlen($values['url']) > self::MAX_URL
            ) {
                // A malformed link is not saved (HU-INS-04 E3).
                $errors['url'] = get_string('ins:error:url', 'local_syllabus');
            }
        }
        $values['url'] = $values['url'] === '' ? null : $values['url'];
        $values['guidance'] = $values['guidance'] === '' ? null : $values['guidance'];
        return $values + ['errors' => $errors];
    }

    /**
     * Whether a draft area of the user holds a file.
     *
     * @param int $userid User.
     * @param int $draftitemid Draft area.
     * @return bool
     */
    private static function draft_has_file(int $userid, int $draftitemid): bool {
        if ($draftitemid <= 0) {
            return false;
        }
        $context = \core\context\user::instance($userid);
        return !get_file_storage()->is_area_empty($context->id, 'user', 'draft', $draftitemid);
    }

    /**
     * The file of a resource, if it has one.
     *
     * @param int $resourceid Resource.
     * @return \stored_file|null
     */
    public static function file(int $resourceid): ?\stored_file {
        $files = get_file_storage()->get_area_files(
            \core\context\system::instance()->id,
            'local_syllabus',
            self::FILEAREA,
            $resourceid,
            'id',
            false
        );
        return $files ? reset($files) : null;
    }

    /**
     * Files of several resources, in one query (BD-03).
     *
     * @param int[] $resourceids Resources.
     * @return array<int, \stored_file> Keyed by resource id.
     */
    public static function files(array $resourceids): array {
        global $DB;
        if (!$resourceids) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal(array_values($resourceids), SQL_PARAMS_NAMED);
        $rows = $DB->get_records_select(
            'files',
            "contextid = :contextid AND component = :component AND filearea = :area AND itemid {$insql} AND filename <> '.'",
            ['contextid' => \core\context\system::instance()->id, 'component' => 'local_syllabus', 'area' => self::FILEAREA]
                + $params,
            // Newest first, so the oldest file of a resource stays in the map, the same one that file() returns.
            'id DESC'
        );
        $fs = get_file_storage();
        $files = [];
        foreach ($rows as $row) {
            $files[(int) $row->itemid] = $fs->get_file_instance($row);
        }
        return $files;
    }

    /**
     * Resources of a delivery with their topics, without the long texts unless asked.
     *
     * @param int $deliveryid Delivery, already authorised.
     * @return \stdClass[] Resources keyed by id, each with topics (ids of delivery_topic) and typename.
     */
    public static function for_delivery(int $deliveryid): array {
        global $DB;
        $sql = "SELECT r.*, c.name AS typename
                  FROM {" . self::TABLE . "} r
             LEFT JOIN {local_syllabus_catalog_item} c ON c.id = r.typeid
                 WHERE r.deliveryid = :deliveryid
              ORDER BY r.name, r.id";
        $resources = $DB->get_records_sql($sql, ['deliveryid' => $deliveryid]);
        foreach ($resources as $resource) {
            $resource->topics = [];
        }
        if ($resources) {
            [$insql, $params] = $DB->get_in_or_equal(array_keys($resources), SQL_PARAMS_NAMED);
            foreach ($DB->get_records_select(self::TOPICS, "resourceid {$insql}", $params) as $link) {
                $resources[$link->resourceid]->topics[] = (int) $link->deliverytopicid;
            }
        }
        return $resources;
    }

    /**
     * Resources to verify in a delivery (CA-INS-04.5).
     *
     * @param int $deliveryid Delivery.
     * @return int
     */
    public static function pending_count(int $deliveryid): int {
        global $DB;
        return $DB->count_records(self::TABLE, ['deliveryid' => $deliveryid, 'usecondition' => self::PENDING]);
    }

    /**
     * Resources pending verification of a delivery, by name (D-029, CA-INS-08.5).
     *
     * @param int $deliveryid Delivery.
     * @return \stdClass[] id and name.
     */
    public static function pending_verification(int $deliveryid): array {
        global $DB;
        return array_values($DB->get_records(
            self::TABLE,
            ['deliveryid' => $deliveryid, 'usecondition' => self::PENDING],
            'name, id',
            'id, name'
        ));
    }

    /**
     * Canonical content of the resources, for the fingerprint: fields, file hash and topics by logical key.
     *
     * @param int $deliveryid Delivery.
     * @param array $keys Logical keys of the items of the revision, keyed by item id.
     * @return array
     */
    public static function content(int $deliveryid, array $keys): array {
        global $DB;
        $topicof = $DB->get_records_menu(delivery_service::TOPICS, ['deliveryid' => $deliveryid], '', 'id, topicid');
        $list = [];
        $resources = self::for_delivery($deliveryid);
        // One query for every file, not one per resource while the common lock is held (Codex S9-S10, H8).
        $files = self::files(array_keys($resources));
        foreach ($resources as $resource) {
            $file = $files[(int) $resource->id] ?? null;
            $topics = array_map(fn(int $id): string => (string) ($keys[$topicof[$id] ?? 0] ?? $id), $resource->topics);
            sort($topics);
            $list[] = [
                'name' => (string) $resource->name,
                'typeid' => (int) $resource->typeid,
                'url' => (string) $resource->url,
                'file' => $file ? $file->get_contenthash() : '',
                'authorship' => (string) $resource->authorship,
                'usecondition' => (string) $resource->usecondition,
                'intention' => (string) $resource->intention,
                'guidance' => (string) $resource->guidance,
                'topics' => $topics,
            ];
        }
        usort($list, fn(array $a, array $b): int => strcmp(json_encode($a), json_encode($b)));
        return $list;
    }
}
