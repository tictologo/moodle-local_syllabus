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
use local_syllabus\local\history\recorder;
use local_syllabus\local\syllabus\item_service;
use local_syllabus\local\unit\code_generator;
use local_syllabus\local\validation_exception;

/**
 * Sources of the syllabus used in each topic of a delivery, or pointed out as not pertinent (HU-INS-04, CA-INS-04.8).
 *
 * The sources are those of the bibliography of the exact revision of the delivery; the delivery only says which ones it
 * used and which planned ones did not fit, with a reason. The syllabus never changes (RN-INS-27, CA-INS-04.7).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class source_service {
    /** @var string Table of the uses. */
    public const TABLE = 'local_syllabus_source_use';

    /** @var int Longest reason of a source not pertinent. */
    public const MAX_NOTE = 2000;

    /**
     * Sources of the revision for one topic, with whether the syllabus planned them for it and their current use.
     *
     * @param int $revid Revision of the delivery.
     * @param int $topicid Final topic of the revision.
     * @param int $deliverytopicid Topic of the delivery.
     * @return \stdClass[] Sources keyed by id: description, url, essential, planned, used, notpertinent and note.
     */
    public static function for_topic(int $revid, int $topicid, int $deliverytopicid): array {
        global $DB;
        $sources = $DB->get_records(
            item_service::TABLE,
            ['revid' => $revid, 'kind' => item_service::SOURCE],
            'sortorder, id',
            'id, description, url, essential'
        );
        $planned = $DB->get_fieldset_select(
            item_service::RELATIONS,
            'fromitemid',
            'revid = :revid AND kind = :kind AND toitemid = :topicid',
            ['revid' => $revid, 'kind' => item_service::REL_SOURCE_TOPIC, 'topicid' => $topicid]
        );
        $planned = array_flip(array_map('intval', $planned));
        $uses = $DB->get_records(self::TABLE, ['deliverytopicid' => $deliverytopicid], '', 'sourceid, notpertinent, note');
        foreach ($sources as $source) {
            $use = $uses[$source->id] ?? null;
            $source->planned = isset($planned[(int) $source->id]);
            $source->used = $use && !(int) $use->notpertinent;
            $source->notpertinent = $use && (int) $use->notpertinent;
            $source->note = $use ? (string) $use->note : '';
        }
        return $sources;
    }

    /**
     * Records the sources used in a topic and the planned ones that are not pertinent, with their reason.
     *
     * @param int $userid Inputs collaborator, or academic lead without one.
     * @param int $deliverytopicid Topic of the delivery.
     * @param array $uses Keyed by source id: used (bool), notpertinent (bool) and note.
     * @throws access_denied_exception If the topic is missing or its delivery may not be edited.
     * @throws validation_exception If a source is foreign, marked both ways, or not pertinent without a reason.
     */
    public static function save(int $userid, int $deliverytopicid, array $uses): void {
        global $DB;
        $row = delivery_service::load_topic($userid, $deliverytopicid, action::DELIVERY_EDIT);
        code_generator::with_lock(function () use ($DB, $userid, $deliverytopicid, $row, $uses): void {
            [$target, $decision] = delivery_service::require_edit($userid, (int) $row->deliveryid);
            $revid = (int) $DB->get_field(delivery_service::TABLE, 'syllabusrevid', ['id' => $row->deliveryid]);
            $sources = $DB->get_records_menu(
                item_service::TABLE,
                ['revid' => $revid, 'kind' => item_service::SOURCE],
                '',
                'id, revid'
            );
            $wanted = [];
            $errors = [];
            foreach ($uses as $sourceid => $use) {
                $sourceid = (int) $sourceid;
                $used = !empty($use['used']);
                $notpertinent = !empty($use['notpertinent']);
                if (!$used && !$notpertinent) {
                    continue;
                }
                if (!isset($sources[$sourceid])) {
                    // Only sources of the very revision of the delivery: anything else is a forged id.
                    $errors['sources'] = get_string('ins:error:foreignsource', 'local_syllabus');
                    continue;
                }
                $note = trim((string) ($use['note'] ?? ''));
                if ($used && $notpertinent) {
                    $errors['source' . $sourceid] = get_string('ins:error:usedandnot', 'local_syllabus');
                } else if ($notpertinent && $note === '') {
                    $errors['source' . $sourceid] = get_string('ins:error:notpertinentreason', 'local_syllabus');
                } else if (\core_text::strlen($note) > self::MAX_NOTE) {
                    $errors['source' . $sourceid] = get_string('ins:error:toolong', 'local_syllabus', self::MAX_NOTE);
                }
                $wanted[$sourceid] = ['notpertinent' => $notpertinent ? 1 : 0, 'note' => $note === '' ? null : $note];
            }
            validation_exception::throw_if($errors);
            $fields = 'sourceid, id, notpertinent, note';
            $current = $DB->get_records(self::TABLE, ['deliverytopicid' => $deliverytopicid], '', $fields);
            $changed = false;
            $transaction = $DB->start_delegated_transaction();
            foreach ($current as $sourceid => $use) {
                if (!isset($wanted[$sourceid])) {
                    $DB->delete_records(self::TABLE, ['id' => $use->id]);
                    $changed = true;
                }
            }
            foreach ($wanted as $sourceid => $values) {
                $use = $current[$sourceid] ?? null;
                if (!$use) {
                    $DB->insert_record(self::TABLE, (object) (['deliverytopicid' => $deliverytopicid, 'sourceid' => $sourceid]
                        + $values));
                    $changed = true;
                } else if (
                    (int) $use->notpertinent !== $values['notpertinent']
                    || (string) $use->note !== (string) $values['note']
                ) {
                    $DB->update_record(self::TABLE, (object) (['id' => $use->id] + $values));
                    $changed = true;
                }
            }
            if ($changed) {
                // The sources are part of the topic: a developed one is marked again (CA-INS-06.4).
                delivery_service::reopen([$deliverytopicid], $userid);
                delivery_service::touch((int) $row->deliveryid, $userid);
                recorder::record(
                    delivery_service::ENTITY,
                    (int) $row->deliveryid,
                    $target->unitid,
                    'source_use',
                    $userid,
                    $decision->capacity,
                    [
                        'deliverytopicid' => $deliverytopicid,
                        'used' => array_keys(array_filter($wanted, fn(array $v): bool => !$v['notpertinent'])),
                        'notpertinent' => array_keys(array_filter($wanted, fn(array $v): bool => (bool) $v['notpertinent'])),
                    ] + $decision->history_details()
                );
            }
            $transaction->allow_commit();
        });
    }

    /**
     * Sources pointed out as not pertinent in a delivery, for the review of the academic lead (CA-INS-04.8).
     *
     * @param int $deliveryid Delivery, already authorised.
     * @return \stdClass[] Rows with deliverytopicid, description and note.
     */
    public static function not_pertinent(int $deliveryid): array {
        global $DB;
        $sql = "SELECT u.id, u.deliverytopicid, i.description, u.note
                  FROM {" . self::TABLE . "} u
                  JOIN {" . delivery_service::TOPICS . "} t ON t.id = u.deliverytopicid
                  JOIN {" . item_service::TABLE . "} i ON i.id = u.sourceid
                 WHERE t.deliveryid = :deliveryid AND u.notpertinent = 1
              ORDER BY u.deliverytopicid, u.id";
        return array_values($DB->get_records_sql($sql, ['deliveryid' => $deliveryid]));
    }

    /**
     * Canonical content of the uses, for the fingerprint: by logical key of topic and source.
     *
     * @param int $deliveryid Delivery.
     * @param array $keys Logical keys of the items of the revision, keyed by item id.
     * @return array
     */
    public static function content(int $deliveryid, array $keys): array {
        global $DB;
        $sql = "SELECT u.id, t.topicid, u.sourceid, u.notpertinent, u.note
                  FROM {" . self::TABLE . "} u
                  JOIN {" . delivery_service::TOPICS . "} t ON t.id = u.deliverytopicid
                 WHERE t.deliveryid = :deliveryid";
        $list = [];
        foreach ($DB->get_records_sql($sql, ['deliveryid' => $deliveryid]) as $use) {
            $list[] = [
                'topic' => (string) ($keys[$use->topicid] ?? $use->topicid),
                'source' => (string) ($keys[$use->sourceid] ?? $use->sourceid),
                'notpertinent' => (int) $use->notpertinent,
                'note' => (string) $use->note,
            ];
        }
        usort($list, fn(array $a, array $b): int => [$a['topic'], $a['source']] <=> [$b['topic'], $b['source']]);
        return $list;
    }
}
