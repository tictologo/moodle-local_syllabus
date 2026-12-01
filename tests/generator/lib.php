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

use local_syllabus\local\access\policy;
use local_syllabus\local\time\institutional_clock;

/**
 * Test data generator of local_syllabus.
 *
 * Every value it creates is fictitious (D-005): names, codes and dates are coherent with the
 * pilot case (Administración de Empresas and the department of Ciencias Básicas) but are not
 * official data and never become rules. Users get example.com addresses.
 *
 * Records are inserted directly: the domain services of each module (sessions S2 onwards) are the
 * only write path of the plugin itself; the generator only prepares the scenario of a test.
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class local_syllabus_generator extends component_generator_base {
    /** @var int Next unit code when none is given (D-018: three digits from 101). */
    private int $nextunitcode = 101;

    /**
     * Resets the counters between tests.
     */
    public function reset() {
        $this->nextunitcode = 101;
        $this->catalogcounter = 0;
    }

    /**
     * Creates a unit: program (default), department or continuing (D-042).
     *
     * @param array|stdClass $record Fields of local_syllabus_unit; code and name get defaults.
     * @return stdClass The unit.
     */
    public function create_unit($record = null): stdClass {
        global $DB;
        $record = (array) $record;
        $code = $record['code'] ?? (string) $this->nextunitcode;
        $this->nextunitcode = max($this->nextunitcode, (int) $code) + 1;
        $now = institutional_clock::now();
        $unit = (object) array_merge([
            'unittype' => 'program',
            'code' => $code,
            'name' => 'Unidad ficticia ' . $code,
            'status' => 1,
            'timecreated' => $now,
            'timemodified' => $now,
        ], $record, ['code' => $code]);
        $unit->id = $DB->insert_record('local_syllabus_unit', $unit);
        return $DB->get_record('local_syllabus_unit', ['id' => $unit->id]);
    }

    /**
     * Creates a subject of a unit, with the next consecutive code (unit code + two digits).
     *
     * @param array|stdClass $record Fields of local_syllabus_subject; unitid is required.
     * @return stdClass The subject.
     */
    public function create_subject($record = null): stdClass {
        global $DB;
        $record = (array) $record;
        if (empty($record['unitid'])) {
            throw new coding_exception('unitid is required');
        }
        $unit = $DB->get_record('local_syllabus_unit', ['id' => $record['unitid']], '*', MUST_EXIST);
        if (isset($record['code'])) {
            $seq = (int) substr($record['code'], 3);
        } else {
            $seq = (int) $unit->lastsubjectseq + 1;
            $record['code'] = $unit->code . sprintf('%02d', $seq);
        }
        $DB->set_field('local_syllabus_unit', 'lastsubjectseq', max($seq, (int) $unit->lastsubjectseq), ['id' => $unit->id]);
        $now = institutional_clock::now();
        $subject = (object) array_merge([
            'institutionalcode' => 'FIC ' . substr($record['code'], 2),
            'name' => 'Asignatura ficticia ' . $record['code'],
            'coursetypeid' => 0,
            'credits' => 3,
            'hoursdirect' => 48,
            'hoursindep' => 96,
            'status' => 1,
            'timecreated' => $now,
            'timemodified' => $now,
        ], $record);
        $subject->id = $DB->insert_record('local_syllabus_subject', $subject);
        return $DB->get_record('local_syllabus_subject', ['id' => $subject->id]);
    }

    /**
     * Creates a revision of the syllabus of a subject, creating the syllabus if it does not exist.
     *
     * @param array|stdClass $record Fields of local_syllabus_syllabus_rev plus subjectid (required).
     * @return stdClass The revision, with subjectid.
     */
    public function create_syllabus_revision($record = null): stdClass {
        global $DB;
        $record = (array) $record;
        if (empty($record['subjectid'])) {
            throw new coding_exception('subjectid is required');
        }
        $subjectid = (int) $record['subjectid'];
        unset($record['subjectid']);
        $now = institutional_clock::now();
        $syllabusid = $DB->get_field('local_syllabus_syllabus', 'id', ['subjectid' => $subjectid]);
        if (!$syllabusid) {
            $syllabusid = $DB->insert_record('local_syllabus_syllabus', (object) [
                'subjectid' => $subjectid,
                'timecreated' => $now,
            ]);
        }
        $revision = (object) array_merge([
            'syllabusid' => $syllabusid,
            'letter' => 'A',
            'revnum' => 1,
            'status' => 'draft',
            'classification' => 'initial',
            'timecreated' => $now,
            'timemodified' => $now,
        ], $record);
        $revision->id = $DB->insert_record('local_syllabus_syllabus_rev', $revision);
        if ($revision->status === 'current') {
            $DB->set_field('local_syllabus_syllabus', 'currentrevid', $revision->id, ['id' => $syllabusid]);
        }
        $revision = $DB->get_record('local_syllabus_syllabus_rev', ['id' => $revision->id]);
        $revision->subjectid = $subjectid;
        return $revision;
    }

    /**
     * Creates a delivery of academic inputs on a syllabus revision.
     *
     * @param array|stdClass $record Fields of local_syllabus_delivery; subjectid and syllabusrevid are required.
     * @return stdClass The delivery.
     */
    public function create_delivery($record = null): stdClass {
        global $DB;
        $record = (array) $record;
        if (empty($record['subjectid']) || empty($record['syllabusrevid'])) {
            throw new coding_exception('subjectid and syllabusrevid are required');
        }
        $now = institutional_clock::now();
        $delivery = (object) array_merge([
            'scope' => 'full',
            'status' => 'draft',
            'timecreated' => $now,
            'timemodified' => $now,
        ], $record);
        $delivery->id = $DB->insert_record('local_syllabus_delivery', $delivery);
        return $DB->get_record('local_syllabus_delivery', ['id' => $delivery->id]);
    }

    /**
     * Creates an assignment.
     *
     * Dates may be given as YYYY-MM-DD in the institutional time zone (startdate, enddate) or as
     * timestamps (timestart, timeend). Without dates the assignment starts today and is open.
     *
     * @param array|stdClass $record Fields of local_syllabus_assignment; userid, role and unitid are required.
     * @return stdClass The assignment.
     */
    public function create_assignment($record = null): stdClass {
        global $DB, $USER;
        $record = (array) $record;
        foreach (['userid', 'role', 'unitid'] as $field) {
            if (empty($record[$field])) {
                throw new coding_exception($field . ' is required');
            }
        }
        if (!in_array($record['role'], policy::roles(), true)) {
            throw new coding_exception('Unknown role ' . $record['role']);
        }
        if (isset($record['startdate'])) {
            $record['timestart'] = institutional_clock::date_start($record['startdate']);
        }
        if (isset($record['enddate'])) {
            $record['timeend'] = institutional_clock::date_start($record['enddate']);
        }
        unset($record['startdate'], $record['enddate']);
        $now = institutional_clock::now();
        $assignment = (object) array_merge([
            'timestart' => institutional_clock::day_start($now),
            'timeend' => 0,
            'timerevoked' => 0,
            'createdby' => $USER->id ?: get_admin()->id,
            'timecreated' => $now,
            'timemodified' => $now,
        ], $record);
        $assignment->id = $DB->insert_record('local_syllabus_assignment', $assignment);
        \local_syllabus\local\access\permission_service::forget_display();
        return $DB->get_record('local_syllabus_assignment', ['id' => $assignment->id]);
    }

    /** @var int Counter of fictitious catalogue elements. */
    private int $catalogcounter = 0;

    /**
     * Creates a catalogue element, active and verified unless the record says otherwise.
     *
     * @param array|stdClass $record Fields of local_syllabus_catalog_item; catalogtype is required.
     * @return stdClass The element.
     */
    public function create_catalog_item($record = null): stdClass {
        global $DB;
        $record = (array) $record;
        if (empty($record['catalogtype'])) {
            throw new coding_exception('catalogtype is required');
        }
        $this->catalogcounter++;
        $now = institutional_clock::now();
        $item = (object) array_merge([
            'code' => 'ficticio' . $this->catalogcounter,
            'name' => 'Elemento ficticio ' . $this->catalogcounter,
            'sourcedoc' => 'Documento institucional ficticio (D-005)',
            'verification' => \local_syllabus\local\catalog\catalog_service::VERIFIED,
            'status' => \local_syllabus\local\catalog\catalog_service::ACTIVE,
            'sortorder' => $this->catalogcounter,
            'timecreated' => $now,
            'timemodified' => $now,
            'usermodified' => 0,
        ], $record);
        $item->id = $DB->insert_record('local_syllabus_catalog_item', $item);
        return $DB->get_record('local_syllabus_catalog_item', ['id' => $item->id]);
    }

    /**
     * Prepares the catalogues of the pilot (D-005): the default elements verified, plus fictitious faculties
     * and categories of continuing education.
     *
     * The default elements come from the installation (types of programme, modalities and the five real
     * campuses); the campuses get a fictitious source document so that they count as verified.
     *
     * @return array<string, array<string, stdClass>> Elements keyed by catalogue type and code.
     */
    public function create_pilot_catalogs(): array {
        global $DB;
        $service = \local_syllabus\local\catalog\catalog_service::class;
        \local_syllabus\local\catalog\defaults::install();
        $DB->set_field('local_syllabus_catalog_item', 'sourcedoc', 'Documento institucional de sedes (ficticio, D-005)', [
            'catalogtype' => $service::TYPE_PLACE,
        ]);
        $DB->set_field('local_syllabus_catalog_item', 'verification', $service::VERIFIED, []);
        $extra = [
            $service::TYPE_ACADEMICUNIT => [
                'fca' => 'Facultad de Ciencias Administrativas (ficticia)',
                'fcb' => 'Facultad de Ciencias Básicas e Ingeniería (ficticia)',
            ],
            $service::TYPE_CONTINUINGCATEGORY => [
                'diplomado' => 'Diplomado (ficticio)',
                'cursocorto' => 'Curso corto (ficticio)',
            ],
            // Initial list of course types without «elective», which belongs to the participation (QN-PLA-4, Q-33).
            $service::TYPE_COURSETYPE => [
                'regular' => 'Regular (ficticio)',
                'practica' => 'Práctica (ficticio)',
                'trabajogrado' => 'Trabajo de grado (ficticio)',
            ],
            $service::TYPE_PLANSTRUCTURE => [
                'semestres' => 'Semestres (ficticio)',
                'niveles' => 'Niveles (ficticio)',
            ],
            // Strategies and typologies of competences of the syllabus (HU-EVA-02, HU-CAR-03): fictitious (D-005).
            $service::TYPE_EVALSTRATEGY => [
                'est-01' => 'Estudio de caso (ficticio)',
                'est-02' => 'Proyecto aplicado (ficticio)',
                'est-03' => 'Prueba escrita (ficticio)',
            ],
            $service::TYPE_COMPETENCETYPE => [
                'generica' => 'Competencia genérica (ficticia)',
                'especifica' => 'Competencia específica (ficticia)',
            ],
            // Types of complementary resources of the inputs (HU-INS-04): fictitious (D-005).
            $service::TYPE_RESOURCETYPE => [
                'documento' => 'Documento (ficticio)',
                'video' => 'Video (ficticio)',
                'simulador' => 'Simulador (ficticio)',
            ],
        ];
        foreach ($extra as $type => $elements) {
            foreach ($elements as $code => $name) {
                $this->create_catalog_item(['catalogtype' => $type, 'code' => $code, 'name' => $name]);
            }
        }
        $catalogs = [];
        foreach ($DB->get_records('local_syllabus_catalog_item') as $item) {
            $catalogs[$item->catalogtype][$item->code] = $item;
        }
        return $catalogs;
    }

    /**
     * Creates a learning outcome with an approved revision: a verified RAI of the catalogue (unitid 0) or an approved
     * RAP of a programme, current (HU-PRO-07, HU-PRO-10). Fictitious (D-005).
     *
     * @param string $kind rai or rap.
     * @param string $code Stable code, for example RAP-3.
     * @param int $unitid Programme of a RAP; 0 for a RAI.
     * @param string $text Statement.
     * @return stdClass The revision, with outcomeid and code.
     */
    public function create_outcome(string $kind, string $code, int $unitid = 0, string $text = ''): stdClass {
        global $DB;
        $now = institutional_clock::now();
        $outcomeid = $DB->insert_record('local_syllabus_outcome', (object) [
            'kind' => $kind,
            'unitid' => $kind === 'rai' ? 0 : $unitid,
            'code' => $code,
            'currentrevid' => 0,
            'status' => 1,
            'timecreated' => $now,
        ]);
        $revid = $DB->insert_record('local_syllabus_outcome_rev', (object) [
            'outcomeid' => $outcomeid,
            'revnum' => 1,
            'description' => $text !== '' ? $text : 'Resultado ficticio ' . $code . ' (D-005)',
            'sourcedoc' => 'Documento curricular ficticio (D-005)',
            'status' => 'approved',
            'verification' => $kind === 'rai' ? 1 : 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);
        $DB->set_field('local_syllabus_outcome', 'currentrevid', $revid, ['id' => $outcomeid]);
        $revision = $DB->get_record('local_syllabus_outcome_rev', ['id' => $revid]);
        $revision->code = $code;
        return $revision;
    }

    /**
     * Creates a technical administrator: a user with a role that holds local/syllabus:managecatalogs (D-070)
     * and local/syllabus:grantexception with plain reading (D-029).
     *
     * Seeding again rewrites the capabilities of the pilot technical role (it overrides them in the system context).
     *
     * @param array $record Fields of the user.
     * @return stdClass The user.
     */
    public function create_techadmin(array $record = []): stdClass {
        global $DB;
        $user = $this->datagenerator->create_user($record + [
            'username' => 'pilot_tomas',
            'firstname' => 'Tomás',
            'lastname' => 'Vélez',
            'email' => 'pilot_tomas@example.com',
        ]);
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'syllabustechadmin']);
        if (!$roleid) {
            $roleid = $this->datagenerator->create_role(['shortname' => 'syllabustechadmin', 'name' => 'Administrador técnico']);
        }
        // The role of the pilot also holds the manual exception of the request checklist (D-029, AG-35) and the plain
        // reading needed to open the request; it is granted here, in the pilot data, not by the plugin defaults.
        $systemid = \core\context\system::instance()->id;
        foreach (['managecatalogs', 'grantexception', 'view'] as $capability) {
            assign_capability('local/syllabus:' . $capability, CAP_ALLOW, $roleid, $systemid, true);
        }
        $this->datagenerator->role_assign($roleid, $user->id, \core\context\system::instance()->id);
        return $user;
    }

    /**
     * Creates the fictitious pilot case (D-005): Administración de Empresas (101) and Ciencias Básicas (104).
     *
     * - Units: program 101 Administración de Empresas, department 104 Ciencias Básicas.
     * - Subjects: 10106 Gestión de proyectos (101); 10401 Matemáticas básicas and 10402 Estadística (104),
     *   all with 3 credits and 144 hours (D-021).
     * - A draft syllabus revision A1 of each subject and a draft delivery of 10401.
     * - Users and assignments: Laura Gómez, academic lead of 101; Andrés Ruiz, academic lead of 104;
     *   Marta Díaz, supervisor of 104; Carlos Peña, syllabus collaborator of 10401 from 2027-02-01
     *   to 2027-03-31; Julián Mora, inputs collaborator of 10401 from 2027-02-01 to 2027-06-30;
     *   Sofía Ríos, curriculum manager (manager role in the system context).
     *
     * @return array Records keyed by name: units, subjects, revisions, deliveries, users and assignments.
     */
    public function create_pilot(): array {
        global $DB;
        $generator = $this->datagenerator;
        $since = '2026-01-01';

        $units = [
            'adm' => $this->create_unit(['code' => '101', 'unittype' => 'program', 'name' => 'Administración de Empresas']),
            'cba' => $this->create_unit(['code' => '104', 'unittype' => 'department', 'name' => 'Ciencias Básicas']),
        ];
        $catalogue = [
            '10106' => ['adm', 'Gestión de proyectos', 'ADM 106'],
            '10401' => ['cba', 'Matemáticas básicas', 'CBA 401'],
            '10402' => ['cba', 'Estadística', 'CBA 402'],
        ];
        $subjects = [];
        foreach ($catalogue as $code => [$unit, $name, $suicode]) {
            $subjects[$code] = $this->create_subject([
                'unitid' => $units[$unit]->id,
                'code' => (string) $code,
                'name' => $name,
                'institutionalcode' => $suicode,
            ]);
        }
        $revisions = [];
        foreach ($subjects as $code => $subject) {
            $revisions[$code] = $this->create_syllabus_revision(['subjectid' => $subject->id]);
        }
        $deliveries = [
            '10401' => $this->create_delivery(['subjectid' => $subjects['10401']->id, 'syllabusrevid' => $revisions['10401']->id]),
        ];

        $people = [
            'laura' => ['Laura', 'Gómez'],
            'andres' => ['Andrés', 'Ruiz'],
            'marta' => ['Marta', 'Díaz'],
            'carlos' => ['Carlos', 'Peña'],
            'julian' => ['Julián', 'Mora'],
            'sofia' => ['Sofía', 'Ríos'],
        ];
        $users = [];
        foreach ($people as $username => [$firstname, $lastname]) {
            $users[$username] = $generator->create_user([
                'username' => 'pilot_' . $username,
                'firstname' => $firstname,
                'lastname' => $lastname,
                'email' => 'pilot_' . $username . '@example.com',
            ]);
        }
        $generator->role_assign(
            (int) $DB->get_field('role', 'id', ['shortname' => 'manager']),
            $users['sofia']->id,
            \core\context\system::instance()->id
        );

        $assignments = [
            'laura' => $this->create_assignment([
                'userid' => $users['laura']->id, 'role' => policy::ROLE_RESPONSIBLE, 'unitid' => $units['adm']->id,
                'startdate' => $since,
            ]),
            'andres' => $this->create_assignment([
                'userid' => $users['andres']->id, 'role' => policy::ROLE_RESPONSIBLE, 'unitid' => $units['cba']->id,
                'startdate' => $since,
            ]),
            'marta' => $this->create_assignment([
                'userid' => $users['marta']->id, 'role' => policy::ROLE_SUPERVISOR, 'unitid' => $units['cba']->id,
                'startdate' => $since,
            ]),
            'carlos' => $this->create_assignment([
                'userid' => $users['carlos']->id, 'role' => policy::ROLE_SYLLABUSCOLLAB, 'unitid' => $units['cba']->id,
                'subjectid' => $subjects['10401']->id, 'startdate' => '2027-02-01', 'enddate' => '2027-03-31',
            ]),
            'julian' => $this->create_assignment([
                'userid' => $users['julian']->id, 'role' => policy::ROLE_INPUTCOLLAB, 'unitid' => $units['cba']->id,
                'subjectid' => $subjects['10401']->id, 'startdate' => '2027-02-01', 'enddate' => '2027-06-30',
            ]),
        ];

        return [
            'units' => $units,
            'subjects' => $subjects,
            'revisions' => $revisions,
            'deliveries' => $deliveries,
            'users' => $users,
            'assignments' => $assignments,
        ];
    }
}
