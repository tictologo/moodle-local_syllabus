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

namespace local_syllabus\local\request;

use local_syllabus\local\delivery\delivery_service;
use local_syllabus\local\history\recorder;
use local_syllabus\local\referent\referent_service;
use local_syllabus\local\syllabus\alignment;
use local_syllabus\local\syllabus\item_service;
use local_syllabus\local\syllabus\syllabus_service;
use local_syllabus\local\syllabus\validator;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\unit\unit_service;
use local_syllabus\local\workflow\hasher;

/**
 * Academic package of an item of a request, fixed at the submission (HU-SOL-08, ADR-009, contratos §05).
 *
 * The package has the seven blocks of the contract: context, syllabus, relations, evaluation, inputs, request and
 * traceability. The row keeps the identifiers of the immutable revisions (ADR-009) and a copy of the seven blocks: the
 * blocks of the syllabus are built from the approved revision, but they also name elements of catalogues (strategies,
 * course type, modality) that may still be renamed, so they are copied too (D-088 c, review of S11). The fingerprint is
 * taken over the whole package, so that reading it again proves that nothing moved (CA-GEN-08.1, CA-SOL-08.7).
 *
 * A package is never updated: only an explicit adoption creates the next version and keeps the earlier one (RN-SOL-20,
 * HU-SEG-08, S13). The service offers no way to change a row.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class package_builder {
    /** @var string Table of the packages. */
    public const TABLE = 'local_syllabus_package';

    /**
     * @var int Version of the schema of the package: 2 adds the files fixed with their fingerprints in the inputs block
     * (resources and images of the developments) and the adoption in the traceability block (S15, contract 1.3.0).
     */
    public const SCHEMA = 2;

    /** @var string[] The seven blocks of contratos §05, in their order. */
    public const BLOCKS = ['context', 'syllabus', 'relations', 'evaluation', 'inputs', 'request', 'traceability'];

    /**
     * Builds and stores the next version of the package of an item, inside the transaction of the submission.
     *
     * @param int $requestid Request, already authorised and with its fields fixed.
     * @param int $userid User who sends.
     * @param string|null $reason Reason of a version after the first (a submission again after a return, an adoption).
     * @param array|null $basis For an adoption, what the new version fixes instead of the item: see build().
     * @param int $itemid Item, 0 for the first: a grouped request stores one package per item (CA-SOL-05.4).
     * @param int[]|null $deliveries For a submission, the deliveries the checklist took under the same lock; null to
     *     resolve them here (Codex S11-S12 H8).
     * @return \stdClass The package row: id, requestitemid, version, syllabusrevid, contenthash.
     */
    public static function store(
        int $requestid,
        int $userid,
        ?string $reason = null,
        ?array $basis = null,
        int $itemid = 0,
        ?array $deliveries = null
    ): \stdClass {
        global $DB;
        $item = request_service::item($requestid, $itemid);
        $version = 1 + (int) $DB->get_field_sql(
            "SELECT MAX(version) FROM {" . self::TABLE . "} WHERE requestitemid = :id",
            ['id' => $item->id]
        );
        $package = self::build($requestid, $version, $userid, $basis, (int) $item->id, $deliveries);
        $hash = hasher::hash($package);
        $row = (object) [
            'requestitemid' => (int) $item->id,
            'version' => $version,
            'schemaversion' => (int) ($basis['schemaversion'] ?? self::SCHEMA),
            'syllabusrevid' => (int) ($basis['syllabusrevid'] ?? $item->syllabusrevid),
            'snapshot' => json_encode($package, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'contenthash' => $hash,
            'reason' => $reason,
            'createdby' => $userid,
            'timecreated' => institutional_clock::now(),
        ];
        $row->id = (int) $DB->insert_record(self::TABLE, $row);
        return $row;
    }

    /**
     * The complete package of a stored version, as it was fixed.
     *
     * @param int $packageid Package, already authorised.
     * @return array The seven blocks, plus intact (whether the fingerprint matches), the fingerprint computed and the row
     *     data.
     */
    public static function read(int $packageid): array {
        global $DB;
        $row = $DB->get_record(self::TABLE, ['id' => $packageid], '*', MUST_EXIST);
        $snapshot = json_decode((string) $row->snapshot, true, 512, JSON_THROW_ON_ERROR);
        $package = [];
        foreach (self::BLOCKS as $block) {
            $package[$block] = $snapshot[$block] ?? null;
        }
        $computed = hasher::hash($package);
        return [
            'package' => $package,
            'intact' => hash_equals((string) $row->contenthash, $computed),
            'computed' => $computed,
            'version' => (int) $row->version,
            'schemaversion' => (int) $row->schemaversion,
            'syllabusrevid' => (int) $row->syllabusrevid,
            'contenthash' => (string) $row->contenthash,
            'reason' => $row->reason,
            'createdby' => (int) $row->createdby,
            'timecreated' => (int) $row->timecreated,
        ];
    }

    /**
     * Records that an altered version was refused: by the API, which never serves it, or by the admission, which needs
     * an intact version (Codex S11-S12 H5). Only the version and the two fingerprints are stored, never the content.
     *
     * @param int $userid User on whose behalf the version was asked for.
     * @param \stdClass $item Item, with requestid.
     * @param array|null $read Result of read(), or null when the item has no version.
     * @param string $channel Where it was refused: api, admit, adopt or context.
     */
    public static function record_altered(int $userid, \stdClass $item, ?array $read, string $channel): void {
        $request = request_service::get((int) $item->requestid);
        recorder::record(
            request_service::ENTITY,
            (int) $request->id,
            (int) $request->unitid,
            $read ? 'package_altered' : 'package_missing',
            $userid,
            null,
            [
                'channel' => $channel,
                'requestitemid' => (int) $item->id,
                'version' => $read ? $read['version'] : 0,
                'stored' => $read ? $read['contenthash'] : null,
                'computed' => $read ? $read['computed'] : null,
            ]
        );
    }

    /**
     * Records a version whose index of revision does not match its snapshot or the subject of its item: it is never used
     * to authorise the reading of a revision (Codex S15 H2). Only identifiers are stored.
     *
     * @param int $userid User on whose behalf the revision was asked for.
     * @param \stdClass $item Item, with id and requestid.
     * @param array $read Result of read().
     * @param int $revid Revision asked for, the one of the index.
     */
    public static function record_mismatch(int $userid, \stdClass $item, array $read, int $revid): void {
        $request = request_service::get((int) $item->requestid);
        recorder::record(
            request_service::ENTITY,
            (int) $request->id,
            (int) $request->unitid,
            'package_index_mismatch',
            $userid,
            null,
            [
                'requestitemid' => (int) $item->id,
                'version' => $read['version'],
                'indexed' => $revid,
                'fixed' => (int) ($read['package']['traceability']['syllabusrevid'] ?? 0),
            ]
        );
    }

    /**
     * Versions of the package of an item, newest first.
     *
     * @param int $itemid Item.
     * @return \stdClass[] id, version, syllabusrevid, contenthash, reason, createdby and timecreated.
     */
    public static function versions(int $itemid): array {
        global $DB;
        return $DB->get_records(
            self::TABLE,
            ['requestitemid' => $itemid],
            'version DESC',
            'id, version, syllabusrevid, contenthash, reason, createdby, timecreated'
        );
    }

    /**
     * One version of the package of an item, with the fields of versions().
     *
     * @param int $itemid Item.
     * @param int $version Version; 0 for the latest.
     * @return \stdClass|null Null if there is none.
     */
    public static function version_row(int $itemid, int $version): ?\stdClass {
        global $DB;
        $fields = 'id, version, syllabusrevid, contenthash, reason, createdby, timecreated';
        if ($version !== 0) {
            return $DB->get_record(self::TABLE, ['requestitemid' => $itemid, 'version' => $version], $fields) ?: null;
        }
        $rows = $DB->get_records(self::TABLE, ['requestitemid' => $itemid], 'version DESC', $fields, 0, 1);
        return $rows ? reset($rows) : null;
    }

    /**
     * Builds the package of an item from the records that exist now (CA-SOL-08.1): nothing is typed again (RN-SOL-24).
     *
     * @param int $requestid Request.
     * @param int $version Version that the package will have.
     * @param int $userid User who sends or adopts.
     * @param array|null $basis Null for a submission; for an adoption: syllabusrevid (the revision adopted), deliveries
     *     (int[] fixed by the new version), inputs (the inputs block kept from the earlier version, or null to build it
     *     from deliveries), earlier (the blocks of the intact version adopted from, whose context, request and sender
     *     are kept) and adoption (who, when, why and from which version, kept in the traceability block).
     * @param int $itemid Item, 0 for the first (HU-SOL-05).
     * @param int[]|null $deliveries For a submission, the deliveries the checklist took; null to resolve them here.
     * @return array The seven blocks.
     */
    public static function build(
        int $requestid,
        int $version,
        int $userid,
        ?array $basis = null,
        int $itemid = 0,
        ?array $deliveries = null
    ): array {
        $request = request_service::get($requestid);
        $item = request_service::item($requestid, $itemid);
        if ($basis !== null) {
            // An adoption fixes another approved revision of the same subject; the request itself does not change.
            $item = clone $item;
            $item->syllabusrevid = (int) $basis['syllabusrevid'];
        }
        $revid = (int) $item->syllabusrevid;
        if ($basis !== null) {
            $deliveries = $basis['deliveries'];
        } else if ($deliveries === null) {
            $deliveries = checklist::deliveries($requestid, (int) $item->id);
        }
        // An adoption starts from the blocks of the intact version it adopts from: what the programme sent keeps its
        // snapshot and its author; only what depends on the revision adopted is fixed again (Codex S15 H3, D-094).
        $earlier = $basis['earlier'] ?? null;
        $package = ['context' => $earlier !== null
            ? self::adopted_context($earlier['context'], $revid) : self::context($request, $item)];
        $package += self::syllabus_blocks($revid);
        // An adoption without a new delivery keeps the inputs the project already had (HU-SEG-08).
        $package['inputs'] = $basis !== null && $basis['inputs'] !== null
            ? $basis['inputs'] : self::inputs($request, $item, $deliveries);
        $package['request'] = $earlier !== null ? $earlier['request'] : self::request_block($request, $item);
        $sentby = $earlier !== null ? (int) $earlier['traceability']['sentby'] : $userid;
        $package['traceability'] = self::traceability($request, $item, $deliveries, $version, $sentby)
            + ['adoption' => $basis['adoption'] ?? null];
        if ($earlier !== null) {
            // The submission keeps its date; the adopter and the date of the adoption go in the adoption entry.
            $package['traceability']['timesent'] = (int) $earlier['traceability']['timesent'];
        }
        // An adoption that keeps inputs of schema 1 keeps that schema: the block has no pinned files.
        $package['traceability']['schemaversion'] = (int) ($basis['schemaversion'] ?? self::SCHEMA);
        $ordered = [];
        foreach (self::BLOCKS as $block) {
            $ordered[$block] = $package[$block];
        }
        return $ordered;
    }

    /**
     * Blocks of the syllabus, relations and evaluation of an approved revision.
     *
     * @param int $revid Revision, current or historic.
     * @return array syllabus, relations and evaluation.
     */
    public static function syllabus_blocks(int $revid): array {
        $revision = syllabus_service::get_revision($revid);
        $data = syllabus_service::fixed_snapshot($revision) ?? syllabus_service::snapshot_of($revid);
        $items = item_service::items($revid);
        $keys = array_map(fn(\stdClass $i): string => (string) $i->logicalkey, $items);
        $relations = item_service::relations($revid);
        $linked = function (string $kind, int $fromid) use ($relations, $keys): array {
            $list = [];
            foreach ($relations as $rel) {
                if ($rel->kind === $kind && (int) $rel->fromitemid === $fromid && isset($keys[$rel->toitemid])) {
                    $list[] = $keys[$rel->toitemid];
                }
            }
            sort($list);
            return $list;
        };
        $outcomes = item_service::selected_outcomes($revid);
        $objectives = [];
        $competences = [];
        foreach ($items as $i) {
            if ($i->kind === item_service::OBJECTIVE) {
                $objectives[] = [
                    'logicalkey' => (string) $i->logicalkey,
                    'objectivetype' => (int) $i->essential ? item_service::ESSENTIAL : item_service::TRANSVERSAL,
                    'statement' => (string) $i->title,
                    'description' => $i->description,
                    // Null is «unclassified»: a revision before D-049 (contrato §4.1).
                    'cognitivelevel' => $i->cognitivelevel ?: null,
                    'sortorder' => (int) $i->sortorder,
                ];
            } else if ($i->kind === item_service::COMPETENCE) {
                $competences[] = ['logicalkey' => (string) $i->logicalkey, 'statement' => (string) $i->title,
                    'description' => $i->description, 'typologyid' => (int) $i->catalogitemid];
            }
        }
        $tree = [];
        $counters = [];
        foreach (item_service::topic_tree($revid) as $topic) {
            $depth = (int) $topic->depth;
            $counters = array_slice($counters, 0, $depth + 1);
            $counters[$depth] = ($counters[$depth] ?? 0) + 1;
            $tree[] = [
                'logicalkey' => (string) $topic->logicalkey,
                'parent' => (int) $topic->parentid ? ($keys[$topic->parentid] ?? null) : null,
                'number' => implode('.', $counters),
                'title' => (string) $topic->title,
                'final' => (bool) $topic->final,
                'objectives' => $linked(item_service::REL_TOPIC_OBJECTIVE, (int) $topic->id),
            ];
        }
        $sources = [];
        foreach (item_service::items($revid, item_service::SOURCE) as $source) {
            $topics = [];
            foreach ($relations as $rel) {
                if ($rel->kind === item_service::REL_SOURCE_TOPIC && (int) $rel->fromitemid === (int) $source->id) {
                    $topics[] = ['topic' => $keys[$rel->toitemid] ?? null, 'chapters' => $rel->chapters,
                        'pages' => $rel->pages, 'parts' => $rel->parts, 'notes' => $rel->notes];
                }
            }
            $sources[] = ['logicalkey' => (string) $source->logicalkey, 'description' => (string) $source->description,
                'classification' => (int) $source->essential ? item_service::BASIC : item_service::COMPLEMENTARY,
                'url' => $source->url, 'topics' => $topics];
        }
        $itemoutcomes = [];
        foreach ($relations as $rel) {
            if (
                $rel->kind === item_service::REL_ITEM_OUTCOME && isset($keys[$rel->fromitemid])
                    && $items[$rel->fromitemid]->kind !== item_service::OUTCOME && isset($outcomes[$rel->outcomerevid])
            ) {
                $outcome = $outcomes[$rel->outcomerevid];
                $itemoutcomes[] = ['from' => $keys[$rel->fromitemid], 'kind' => (string) $outcome->kind,
                    'code' => (string) $outcome->code, 'revnum' => (int) $outcome->revnum];
            }
        }
        $strategies = [];
        foreach (item_service::items($revid, item_service::STRATEGY) as $strategy) {
            $strategies[] = [
                'logicalkey' => (string) $strategy->logicalkey,
                'name' => validator::strategy_name($strategy),
                'objectives' => $linked(item_service::REL_STRATEGY_OBJECTIVE, (int) $strategy->id),
                'topics' => $linked(item_service::REL_STRATEGY_TOPIC, (int) $strategy->id),
            ];
        }
        // Derived coverage strategy → RAP (D-040), only where RAP apply.
        $coverage = alignment::compute($revid)['coverage'] ?? [];
        return [
            'syllabus' => [
                'syllabusrevid' => $revid,
                'code' => (string) $data['code'],
                'name' => (string) $data['name'],
                'letter' => (string) $revision->letter,
                'revnum' => (int) $revision->revnum,
                'label' => syllabus_service::label($revision, (string) $data['code']),
                'credits' => $data['credits'],
                'hoursdirect' => (int) $data['hoursdirect'],
                'hoursindep' => (int) $data['hoursindep'],
                'totalhours' => $data['totalhours'],
                'hourssync' => $revision->hourssync === null ? null : (int) $revision->hourssync,
                'hoursasync' => $revision->hoursasync === null ? null : (int) $revision->hoursasync,
                'coursetype' => $data['coursetype']['name'] ?? null,
                'modality' => $data['modality']['name'] ?? null,
                'requisites' => $data['requisites'],
                'justification' => $revision->justification,
                'methodology' => $revision->methodology,
                'specialconditions' => $revision->specialconditions,
                'nospecialconditions' => (bool) $revision->nospecialcond,
                // Without transversal objectives the whole course rests on the essential ones (D-069 a).
                'transversal' => (bool) array_filter(
                    $objectives,
                    fn(array $o): bool => $o['objectivetype'] === item_service::TRANSVERSAL
                ),
                'objectives' => $objectives,
                'competences' => $competences,
                'outcomes' => array_values(array_map(fn(\stdClass $o): array => ['kind' => (string) $o->kind,
                    'code' => (string) $o->code, 'revnum' => (int) $o->revnum, 'text' => (string) $o->description], $outcomes)),
            ],
            'relations' => [
                'topics' => $tree,
                'sources' => $sources,
                'outcomes' => $itemoutcomes,
            ],
            'evaluation' => [
                'horizon' => $revision->evalhorizon,
                // Strategies with their objectives and topics, never weights, evidences nor grades (CA-SOL-08.6).
                'strategies' => $strategies,
                'coverage' => $coverage,
            ],
        ];
    }

    /**
     * Context block: owner unit and every context of use with its plan, participation, modality and RAP.
     *
     * @param \stdClass $request Request.
     * @param \stdClass $item Item.
     * @return array
     */
    private static function context(\stdClass $request, \stdClass $item): array {
        global $DB;
        $unit = $DB->get_record('local_syllabus_unit', ['id' => $request->unitid], 'id, code, name, unittype', MUST_EXIST);
        $justified = self::last_entry((int) $request->id, 'request_contexts');
        $contexts = [];
        foreach (request_service::contexts((int) $item->id) as $context) {
            $entry = $DB->get_record_sql(
                "SELECT e.planlevel, e.mandatory
                   FROM {local_syllabus_plan_entry} e
                   JOIN {local_syllabus_plan} p ON p.currentrevid = e.planrevid
                  WHERE p.id = :planid AND e.participationid = :participationid",
                ['planid' => $context->planid, 'participationid' => $context->participationid]
            );
            $adopted = (int) $context->adoptedrevid ? syllabus_service::get_revision((int) $context->adoptedrevid) : null;
            $formal = $context->programtype === unit_service::TYPE_PROGRAM;
            $referents = $formal ? referent_service::current((int) $context->programid) : null;
            // Computed at the submission, as the checklist did (D-030).
            $warning = (int) $context->usemodalityid ? request_service::modality_warning(
                $context,
                (int) $context->usemodalityid
            ) : null;
            $offers = $formal ? array_column(unit_service::load_offers((int) $context->programid), 'modalityid') : [];
            $contexts[] = [
                'program' => ['code' => (string) $context->programcode, 'name' => (string) $context->programname,
                    'type' => (string) $context->programtype],
                'plan' => ['code' => (string) $context->plancode, 'name' => (string) $context->planname,
                    'classification' => (string) $context->classification],
                'participationid' => (int) $context->participationid,
                'level' => $entry ? (int) $entry->planlevel : null,
                'mandatory' => $entry ? (bool) $entry->mandatory : null,
                'adoptedrevision' => $adopted ? syllabus_service::label($adopted, (string) $adopted->code) : null,
                'usemodality' => $context->modalityname === null ? null : (string) $context->modalityname,
                'authorisedmodalities' => $formal ? request_service::modality_names(array_map('intval', $offers)) : null,
                'warning' => $warning !== null,
                'warningtext' => $warning !== null ? get_string('sol:warning', 'local_syllabus', (object) [
                    'program' => format_string($context->programname, true, ['escape' => false]),
                    'authorised' => (string) $warning,
                ]) : null,
                'justification' => $context->justification,
                'justifiedby' => $warning !== null && $justified ? (int) $justified->actorid : null,
                'timejustified' => $warning !== null && $justified ? (int) $justified->timecreated : null,
                // Graduate profile, purpose and RAP only in a formal programme (D-042).
                'graduateprofile' => $referents ? $referents->graduateprofile : null,
                'purpose' => $referents ? $referents->purpose : null,
                'rap' => $formal ? self::contributions((int) $context->participationid, (int) $item->syllabusrevid) : [],
            ];
        }
        return [
            'ownerunit' => ['code' => (string) $unit->code, 'name' => (string) $unit->name, 'type' => (string) $unit->unittype],
            'contexts' => $contexts,
        ];
    }

    /**
     * Context block of an adoption: the one the programme sent, with the contributions to the RAP fixed again on the
     * revision adopted, the only part of the context that depends on it (Codex S15 H3, D-094).
     *
     * @param array $context Context block of the version adopted from.
     * @param int $revid Revision adopted.
     * @return array
     */
    private static function adopted_context(array $context, int $revid): array {
        foreach ($context['contexts'] ?? [] as $index => $entry) {
            if (($entry['program']['type'] ?? null) === unit_service::TYPE_PROGRAM) {
                $context['contexts'][$index]['rap'] = self::contributions((int) $entry['participationid'], $revid);
            }
        }
        return $context;
    }

    /**
     * Confirmed contributions of a receiving participation to its RAP on the revision fixed.
     *
     * @param int $participationid Participation.
     * @param int $revid Revision fixed.
     * @return array objective (logical key), code and text of the RAP.
     */
    private static function contributions(int $participationid, int $revid): array {
        global $DB;
        $sql = "SELECT c.id, i.logicalkey, o.code, r.revnum, r.description
                  FROM {local_syllabus_contribution} c
                  JOIN {local_syllabus_syllabus_item} i ON i.id = c.objectiveid
                  JOIN {local_syllabus_outcome_rev} r ON r.id = c.raprevid
                  JOIN {local_syllabus_outcome} o ON o.id = r.outcomeid
                 WHERE c.participationid = :participationid AND c.syllabusrevid = :revid AND c.status = :confirmed
              ORDER BY o.code, i.logicalkey";
        $list = [];
        foreach (
            $DB->get_records_sql($sql, ['participationid' => $participationid, 'revid' => $revid,
                'confirmed' => 'confirmed']) as $row
        ) {
            $list[] = ['objective' => (string) $row->logicalkey, 'code' => (string) $row->code, 'revnum' => (int) $row->revnum,
                'text' => (string) $row->description];
        }
        return $list;
    }

    /**
     * Inputs block: the approved deliveries, or the justification without new inputs and the applicable material.
     *
     * @param \stdClass $request Request.
     * @param \stdClass $item Item.
     * @param int[] $deliveries Deliveries the checklist took.
     * @return array
     */
    private static function inputs(\stdClass $request, \stdClass $item, array $deliveries): array {
        $list = array_map(fn(int $id): array => delivery_service::package($id), $deliveries);
        $nonew = !$deliveries;
        return [
            'deliveries' => $list,
            'nonewinputs' => $nonew,
            'justification' => $nonew ? $item->nonewinputsjust : null,
            'material' => $item->material,
            // The justification without new inputs awaits the confirmation of CREA reception (contratos §04).
            'pendingcrea' => $nonew,
        ];
    }

    /**
     * Request block: the fields of the request, the reason of a revision that is not current and the exception.
     *
     * @param \stdClass $request Request.
     * @param \stdClass $item Item.
     * @return array
     */
    private static function request_block(\stdClass $request, \stdClass $item): array {
        $noncurrent = $item->noncurrentreason ? self::last_entry((int) $request->id, 'request_revision') : null;
        $exception = (int) $request->exceptionby ? self::last_entry((int) $request->id, 'request_exception') : null;
        return [
            'type' => (string) $request->interventiontype,
            'code' => (string) $item->code,
            'description' => $request->description,
            'scope' => $item->scope,
            'population' => $request->population,
            'duration' => $request->duration,
            'requirements' => $request->requirements,
            // The date the programme needs the course: never an order, a priority nor a commitment (RN-SOL-08).
            'desireddate' => (int) $request->desireddate,
            'disciplinarychange' => (bool) (int) $item->disciplinary,
            'topics' => $item->topics ? (array) json_decode((string) $item->topics, true) : [],
            'adaptations' => $item->adaptations,
            'noncurrentreason' => $item->noncurrentreason ? [
                'reason' => (string) $item->noncurrentreason,
                'by' => $noncurrent ? (int) $noncurrent->actorid : null,
                'time' => $noncurrent ? (int) $noncurrent->timecreated : null,
            ] : null,
            'exception' => (int) $request->exceptionby ? [
                'reason' => (string) $request->exceptionreason,
                'by' => (int) $request->exceptionby,
                'time' => $exception ? (int) $exception->timecreated : null,
                'criteria' => (array) json_decode((string) $request->exceptioncriteria, true),
            ] : null,
        ];
    }

    /**
     * Traceability block: identifiers and fingerprints fixed, authors and decisions.
     *
     * @param \stdClass $request Request.
     * @param \stdClass $item Item.
     * @param int[] $deliveries Deliveries fixed.
     * @param int $version Version of the package.
     * @param int $userid User who sent the request; an adoption keeps the sender of the version adopted from.
     * @return array
     */
    private static function traceability(
        \stdClass $request,
        \stdClass $item,
        array $deliveries,
        int $version,
        int $userid
    ): array {
        global $DB;
        $revision = syllabus_service::get_revision((int) $item->syllabusrevid);
        $approvals = $DB->get_records_select(
            'local_syllabus_decision',
            "targettype = 'syllabus_rev' AND targetid = :id AND action IN ('approve', 'approvewarn')",
            ['id' => $revision->id],
            'id DESC',
            'id, actorid, capacity, timecreated',
            0,
            1
        );
        $approval = $approvals ? reset($approvals) : null;
        return [
            'requestid' => (int) $request->id,
            'requestitemid' => (int) $item->id,
            'requestcode' => (string) $item->code,
            'syllabusrevid' => (int) $revision->id,
            'syllabushash' => (string) $revision->contenthash,
            'syllabusapproval' => $approval ? ['decisionid' => (int) $approval->id, 'actorid' => (int) $approval->actorid,
                'capacity' => (string) $approval->capacity, 'time' => (int) $approval->timecreated] : null,
            'deliveryids' => array_values($deliveries),
            'sentby' => $userid,
            'timesent' => (int) $request->timesent,
            'packageversion' => $version,
            'schemaversion' => self::SCHEMA,
            'apiversion' => \local_syllabus\api\version::CURRENT,
        ];
    }

    /**
     * The newest entry of an action in the history of a request.
     *
     * @param int $requestid Request.
     * @param string $action Action.
     * @return \stdClass|null actorid and timecreated.
     */
    private static function last_entry(int $requestid, string $action): ?\stdClass {
        global $DB;
        $entries = $DB->get_records('local_syllabus_history', ['entitytype' => request_service::ENTITY, 'entityid' => $requestid,
            'action' => $action], 'id DESC', 'id, actorid, timecreated', 0, 1);
        return $entries ? reset($entries) : null;
    }
}
