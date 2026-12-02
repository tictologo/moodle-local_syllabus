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

use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\delivery\delivery_service;
use local_syllabus\local\delivery\resource_service;
use local_syllabus\local\plan\plan_service;
use local_syllabus\local\syllabus\syllabus_service;
use local_syllabus\local\syllabus\validator;
use local_syllabus\local\unit\unit_service;

/**
 * Checklist of a request by type of intervention (HU-SOL-03, contratos §04, RN-SOL-02 to 04, 11, 21).
 *
 * One computation on the server serves the page, the progress of the list and the submission (RN-SOL-11,
 * CA-SOL-03.8): the same function with the same data gives the same result. Each criterion says whether it is met and
 * why not; the criteria about a justification without new inputs are marked «pending confirmation by CREA reception»
 * when met (CA-SOL-03.4), since only reception checks them.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class checklist {
    /** @var string Description, scope and duration of the request. */
    public const FIELDS = 'fields';

    /** @var string At least one context of use, each with its modality of use. */
    public const CONTEXTS = 'contexts';

    /** @var string Institutional reference of each receiving plan verified (RN-SOL-04). */
    public const INSTITUTIONAL = 'institutional';

    /** @var string Every modality warning justified (D-030). */
    public const MODALITY = 'modality';

    /** @var string Applicable syllabus without blocking errors (RN-SOL-02). */
    public const SYLLABUS = 'syllabus';

    /** @var string Inputs required by the type of intervention (RN-SOL-03). */
    public const INPUTS = 'inputs';

    /** @var string No resource of the inputs pending verification (D-029). */
    public const RESOURCES = 'resources';

    /** @var string Origin material, correspondence and adaptations of a reuse (CA-SOL-03.5). */
    public const REUSE = 'reuse';

    /**
     * Evaluates the checklist of a request now.
     *
     * @param int $requestid Request, already authorised.
     * @param int $itemid Item, 0 for the first (each item of a grouped request has its own list, HU-SOL-05).
     * @return array<string, \stdClass> Criteria keyed by name, each with key, met, label, detail, refs and pendingcrea.
     */
    public static function evaluate(int $requestid, int $itemid = 0): array {
        return self::evaluate_with_deliveries($requestid, $itemid)[0];
    }

    /**
     * Evaluates the checklist and returns, with it, the deliveries its inputs criterion took, so that the submission
     * fixes in the package exactly what the checklist evaluated, without resolving them again (Codex S11-S12 H8).
     *
     * @param int $requestid Request, already authorised.
     * @param int $itemid Item, 0 for the first.
     * @return array{0: array, 1: int[]} Criteria keyed by name (see evaluate()) and the deliveries.
     */
    public static function evaluate_with_deliveries(int $requestid, int $itemid = 0): array {
        $request = request_service::get($requestid);
        $item = request_service::item($requestid, $itemid);
        $contexts = request_service::contexts((int) $item->id);
        $revision = syllabus_service::get_revision((int) $item->syllabusrevid);
        $type = (string) $request->interventiontype;
        $criteria = [];

        $missing = [];
        $fields = ['description' => $request->description, 'scope' => $item->scope, 'duration' => $request->duration];
        foreach ($fields as $field => $value) {
            if (!self::filled($value)) {
                $missing[] = get_string('sol:field:' . $field, 'local_syllabus');
            }
        }
        $criteria[self::FIELDS] = self::criterion(
            self::FIELDS,
            !$missing,
            implode(', ', $missing),
            false,
            array_keys(array_filter($fields, fn($value): bool => !self::filled($value)))
        );

        // Checked again against the plans now: a plan that became historic or left the subject no longer admits it
        // (CA-SOL-02.2, CA-SOL-06.2).
        $admissible = request_service::admissible_contexts((int) $item->subjectid);
        $wrong = array_filter($contexts, fn(\stdClass $c): bool => !(int) $c->usemodalityid
            || !isset($admissible[(int) $c->participationid]));
        $detail = !$contexts ? get_string('sol:check:nocontexts', 'local_syllabus')
            : implode(', ', array_map(fn(\stdClass $c): string => $c->plancode, $wrong));
        $criteria[self::CONTEXTS] = self::criterion(
            self::CONTEXTS,
            $contexts && !$wrong,
            $detail,
            false,
            $contexts ? self::participations($wrong) : ['none']
        );

        // Only formal programmes have their plans verified by the curriculum manager (HU-PLA-04, D-042).
        $unverified = array_filter($contexts, fn(\stdClass $c): bool => $c->programtype === unit_service::TYPE_PROGRAM
            && (int) $c->verification !== plan_service::VERIFIED);
        $criteria[self::INSTITUTIONAL] = self::criterion(
            self::INSTITUTIONAL,
            !$unverified,
            implode(', ', array_map(fn(\stdClass $c): string => $c->plancode, $unverified)),
            false,
            self::participations($unverified)
        );

        // The warning is computed again with the modalities that the programme authorises now (D-030).
        $unjustified = array_filter($contexts, fn(\stdClass $c): bool => (int) $c->usemodalityid
            && request_service::modality_warning($c, (int) $c->usemodalityid) !== null
            && !self::filled($c->justification));
        $criteria[self::MODALITY] = self::criterion(
            self::MODALITY,
            !$unjustified,
            implode(', ', array_map(fn(\stdClass $c): string => $c->programname, $unjustified)),
            false,
            array_map(
                fn(\stdClass $c): string => (int) $c->participationid . ':' . (int) $c->usemodalityid,
                array_values($unjustified)
            )
        );

        $criteria[self::SYLLABUS] = self::syllabus_criterion($revision, $item);

        [$met, $detail, $pending, $deliveries, $refs] = self::inputs($type, $item);
        $criteria[self::INPUTS] = self::criterion(self::INPUTS, $met, $detail, $pending && $met, $refs);

        $pendingresources = [];
        $resourceids = [];
        foreach ($deliveries as $deliveryid) {
            foreach (resource_service::pending_verification($deliveryid) as $resource) {
                $pendingresources[] = format_string($resource->name, true, ['escape' => false]);
                $resourceids[] = (string) (int) $resource->id;
            }
        }
        $criteria[self::RESOURCES] = self::criterion(
            self::RESOURCES,
            !$pendingresources,
            implode(', ', $pendingresources),
            false,
            $resourceids
        );

        if ($type === request_service::TYPE_REUSE) {
            $ok = self::filled($item->material) && self::filled($item->adaptations);
            $missing = array_keys(array_filter(
                ['material' => $item->material, 'adaptations' => $item->adaptations],
                fn($value): bool => !self::filled($value)
            ));
            $criteria[self::REUSE] = self::criterion(self::REUSE, $ok, '', $ok, $missing);
        }
        return [$criteria, $deliveries];
    }

    /**
     * Whether a reader of the request sees the names of the resources pending verification: whoever reads the
     * deliveries of the subject, and the curriculum manager, who reads every request with the whole checklist even
     * without reading the deliveries (D-099 b, which widens D-095 b). Any other reader gets them counted.
     *
     * @param int $userid Reader.
     * @param int $subjectid Subject of the item.
     * @return bool
     */
    public static function reads_resources(int $userid, int $subjectid): bool {
        if (permission_service::check($userid, action::DELIVERY_VIEW, target::subject_deliveries($subjectid))->allowed) {
            return true;
        }
        return has_capability('local/syllabus:manageunits', \core\context\system::instance(), $userid);
    }

    /**
     * The criteria as a reader who may not see the names of the resources sees them (reads_resources()): the state
     * and the kind of impediment of each criterion stay, the names of the resources of the deliveries do not (Codex
     * S16-S19 H3, D-099 b). The rest of the details come from the request, the plans and the syllabus, which that reader reads.
     *
     * @param \stdClass[] $criteria Result of evaluate(), keyed by criterion.
     * @param bool $readsdeliveries Whether the reader sees the names of the resources (reads_resources()).
     * @return \stdClass[] Copies of the criteria.
     */
    public static function for_reader(array $criteria, bool $readsdeliveries): array {
        $result = [];
        foreach ($criteria as $key => $criterion) {
            $criterion = clone $criterion;
            if (!$readsdeliveries && $criterion->key === self::RESOURCES && !$criterion->met) {
                $criterion->detail = get_string('sol:check:resourcescount', 'local_syllabus', count($criterion->refs));
                $criterion->refs = [];
            }
            $result[$key] = $criterion;
        }
        return $result;
    }

    /**
     * Criteria not met.
     *
     * @param \stdClass[] $criteria Result of evaluate(), keyed by criterion.
     * @return string[] Keys.
     */
    public static function unmet(array $criteria): array {
        return array_keys(array_filter($criteria, fn(\stdClass $c): bool => !$c->met));
    }

    /**
     * Fingerprint of each criterion not met: its key and its references, independent of the language of the page.
     *
     * The exception is bound to these fingerprints: it covers the criteria not met with the references that the
     * technical administrator saw, and a change of the plan, the resource or the revision behind a criterion makes
     * the exception no longer cover it (D-088 f, Codex S11-S12 H2).
     *
     * @param \stdClass[] $criteria Result of evaluate(), keyed by criterion.
     * @return array<string, string> Fingerprint by key of each criterion not met, ordered by key.
     */
    public static function fingerprints(array $criteria): array {
        $prints = [];
        foreach (self::unmet($criteria) as $key) {
            $refs = array_map('strval', (array) ($criteria[$key]->refs ?? []));
            sort($refs, SORT_STRING);
            $prints[$key] = hash('sha256', json_encode([$key, $refs], JSON_THROW_ON_ERROR));
        }
        ksort($prints, SORT_STRING);
        return $prints;
    }

    /**
     * Fingerprint of the whole set of criteria not met, the summary that the confirmation of the exception carries.
     *
     * @param \stdClass[] $criteria Result of evaluate(), keyed by criterion.
     * @return string Hexadecimal SHA-256.
     */
    public static function fingerprint(array $criteria): string {
        return hash('sha256', json_encode(self::fingerprints($criteria), JSON_THROW_ON_ERROR));
    }

    /**
     * Progress of the list: criteria met and total (RN-SOL-11, CA-SOL-01.9).
     *
     * @param \stdClass[] $criteria Result of evaluate(), keyed by criterion.
     * @return array{0: int, 1: int, 2: int} Met, total and percentage.
     */
    public static function progress(array $criteria): array {
        $met = count(array_filter($criteria, fn(\stdClass $c): bool => $c->met));
        $total = count($criteria);
        return [$met, $total, delivery_service::percent($met, $total)];
    }

    /**
     * Approved deliveries that the request takes as inputs, by type (fixed at the submission, RN-SOL-12).
     *
     * @param int $requestid Request.
     * @param int $itemid Item, 0 for the first.
     * @return int[] Deliveries, the full one first.
     */
    public static function deliveries(int $requestid, int $itemid = 0): array {
        $request = request_service::get($requestid);
        return self::inputs((string) $request->interventiontype, request_service::item($requestid, $itemid))[3];
    }

    /**
     * Evaluates the list of every item of a request now (HU-SOL-05, CA-SOL-05.1).
     *
     * @param int $requestid Request, already authorised.
     * @return array<int, array<string, \stdClass>> Criteria of each item, keyed by item.
     */
    public static function evaluate_items(int $requestid): array {
        $lists = [];
        foreach (request_service::items($requestid) as $item) {
            $lists[(int) $item->id] = self::evaluate($requestid, (int) $item->id);
        }
        return $lists;
    }

    /**
     * Progress of the lists of every item together: criteria met and total.
     *
     * @param array[] $lists Result of evaluate_items(): the criteria of each item, keyed by item.
     * @return array{0: int, 1: int, 2: int} Met, total and percentage.
     */
    public static function progress_items(array $lists): array {
        $met = 0;
        $total = 0;
        foreach ($lists as $criteria) {
            [$m, $t] = self::progress($criteria);
            $met += $m;
            $total += $t;
        }
        return [$met, $total, delivery_service::percent($met, $total)];
    }

    /**
     * References of contexts of use: their participations, ordered.
     *
     * @param \stdClass[] $contexts Contexts.
     * @return string[]
     */
    private static function participations(array $contexts): array {
        return array_values(array_map(fn(\stdClass $c): string => (string) (int) $c->participationid, $contexts));
    }

    /**
     * Criterion of the syllabus: the revision fixed is admissible and the validation of syllabi finds nothing blocking.
     *
     * @param \stdClass $revision Revision fixed.
     * @param \stdClass $item Item.
     * @return \stdClass
     */
    private static function syllabus_criterion(\stdClass $revision, \stdClass $item): \stdClass {
        if ($revision->status === syllabus_service::HISTORIC) {
            // A revision that is not current needs an approved delivery on it and the reason (D-014).
            if (!request_service::approved_deliveries((int) $revision->id) || !self::filled($item->noncurrentreason)) {
                return self::criterion(
                    self::SYLLABUS,
                    false,
                    get_string('sol:error:noncurrent', 'local_syllabus'),
                    false,
                    ['rev:' . (int) $revision->id, 'noncurrent']
                );
            }
        } else if ($revision->status !== syllabus_service::CURRENT) {
            return self::criterion(
                self::SYLLABUS,
                false,
                get_string('sol:error:working', 'local_syllabus'),
                false,
                ['rev:' . (int) $revision->id, 'working']
            );
        }
        $blocking = array_filter(
            validator::findings((int) $revision->id),
            fn(\stdClass $f): bool => $f->severity === validator::BLOCKING
        );
        $detail = implode(' · ', array_map(fn(\stdClass $f): string => (string) $f->message, $blocking));
        $refs = array_map(fn(\stdClass $f): string => $f->code . ':' . (int) ($f->itemid ?? 0), array_values($blocking));
        return self::criterion(self::SYLLABUS, !$blocking, $detail, false, array_merge(['rev:' . (int) $revision->id], $refs));
    }

    /**
     * Criterion of the inputs by type of intervention (contratos §04).
     *
     * @param string $type Type of intervention.
     * @param \stdClass $item Item.
     * @return array{0: bool, 1: string, 2: bool, 3: int[], 4: string[]} Met, detail, whether it awaits CREA, deliveries
     *     used and the references of what is missing.
     */
    private static function inputs(string $type, \stdClass $item): array {
        global $DB;
        $revid = (int) $item->syllabusrevid;
        $approved = request_service::approved_deliveries($revid);
        if (in_array($type, request_service::NEEDS_FULL_DELIVERY, true)) {
            foreach ($approved as $delivery) {
                if ($delivery->scope === delivery_service::FULL) {
                    return [true, '', false, [(int) $delivery->id], []];
                }
            }
            return [false, get_string('sol:check:nofull', 'local_syllabus'), false, [], ['rev:' . $revid, 'nofull']];
        }
        if (in_array($type, request_service::NEEDS_TOPICS, true) && (int) $item->disciplinary) {
            $keys = $item->topics ? (array) json_decode((string) $item->topics, true) : [];
            if (!$keys) {
                return [false, get_string('sol:check:notopics', 'local_syllabus'), false, [], ['notopics']];
            }
            $finals = [];
            foreach (delivery_service::final_topics($revid) as $topic) {
                $finals[$topic->logicalkey] = $topic;
            }
            $covered = [];
            if ($approved) {
                [$in, $params] = $DB->get_in_or_equal(array_keys($approved), SQL_PARAMS_NAMED, 'dl');
                foreach (
                    $DB->get_records_select(
                        delivery_service::TOPICS,
                        "deliveryid {$in}",
                        $params,
                        'id',
                        'id, deliveryid, topicid'
                    ) as $row
                ) {
                    $covered[(int) $row->topicid][] = (int) $row->deliveryid;
                }
            }
            $used = [];
            $uncovered = [];
            $missingkeys = [];
            foreach ($keys as $key) {
                $topic = $finals[$key] ?? null;
                if (!$topic || empty($covered[$topic->id])) {
                    $uncovered[] = $topic ? $topic->number . ' ' . $topic->title : $key;
                    $missingkeys[] = (string) $key;
                    continue;
                }
                // The newest approved delivery that covers the topic.
                $used[] = max($covered[$topic->id]);
            }
            $used = array_values(array_unique($used));
            sort($used);
            $detail = $uncovered ? get_string('sol:check:uncovered', 'local_syllabus', implode(', ', $uncovered)) : '';
            $refs = $uncovered ? array_merge(['rev:' . $revid], array_map(fn($key): string => 'topic:' . $key, $missingkeys)) : [];
            return [!$uncovered, $detail, false, $uncovered ? [] : $used, $refs];
        }
        // No new inputs: a ticked box is not enough; the justification and the applicable material are (contratos §04).
        $ok = (int) $item->nonewinputs && self::filled($item->nonewinputsjust) && self::filled($item->material);
        $detail = $ok ? '' : get_string('sol:check:nojustification', 'local_syllabus');
        return [$ok, $detail, true, [], $ok ? [] : ['nojustification']];
    }

    /**
     * Builds a criterion.
     *
     * @param string $key Key.
     * @param bool $met Whether it is met.
     * @param string $detail Why it is not met, or empty.
     * @param bool $pendingcrea Whether, met, it still awaits the confirmation of CREA reception.
     * @param string[] $refs References of what is not met (fields, participations, resources, findings), independent
     *     of the language: the fingerprint of the exception is computed on them.
     * @return \stdClass
     */
    private static function criterion(
        string $key,
        bool $met,
        string $detail = '',
        bool $pendingcrea = false,
        array $refs = []
    ): \stdClass {
        return (object) [
            'key' => $key,
            'met' => $met,
            'label' => get_string('sol:check:' . $key, 'local_syllabus'),
            'detail' => $met ? '' : $detail,
            'refs' => $met ? [] : array_values(array_map('strval', $refs)),
            'pendingcrea' => $pendingcrea,
        ];
    }

    /**
     * Whether a text has content beyond spaces and empty markup.
     *
     * @param string|null $text Text.
     * @return bool
     */
    private static function filled(?string $text): bool {
        return delivery_service::filled($text);
    }
}
