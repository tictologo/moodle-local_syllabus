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

namespace local_syllabus\local\catalog;

use local_syllabus\local\time\institutional_clock;

/**
 * Catalogue elements created when the plugin is installed (HU-PRO-07).
 *
 * Only the lists that the approved requirements fix: the six types of academic programme with their
 * derived level (CA-PRO-07.1, D-037), the five modalities (CA-PRO-07.7, D-063, D-069) and the five
 * real campuses (D-055, D-063). They start unverified (D-023): the curriculum manager verifies them
 * against their source document (HU-PRO-08). The norm cited as source is a reference for that
 * verification, not a statement that Syllabus verified it. Campuses have no source document until the
 * technical administrator records the institutional one, so they cannot be verified before that.
 *
 * Academic units, course types, evaluation strategies and the other lists are institutional data
 * still pending (P-03): the technical administrator loads them (fictitious data only in tests, D-005).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class defaults {
    /** @var string Source cited for the types of academic programme (to be verified by the curriculum manager). */
    private const SOURCE_PROGRAMTYPE = 'Ley 30 de 1992 (arts. 9 y 10) y Ley 749 de 2002';

    /** @var string Source cited for the modalities (to be verified by the curriculum manager). */
    private const SOURCE_MODALITY =
        'Decreto 1075 de 2015 modificado por los decretos 1330 de 2019 y 0529 de 2024 (art. 2.5.3.2.2.5)';

    /**
     * Default elements per catalogue type: code => [name, derived level, description].
     *
     * @return array<string, array<string, array{0: string, 1: ?string, 2: ?string}>>
     */
    public static function elements(): array {
        return [
            catalog_service::TYPE_PROGRAMTYPE => [
                'tecnicaprofesional' => ['Técnica profesional', 'undergrad', null],
                'tecnologica' => ['Tecnológica', 'undergrad', null],
                'universitaria' => ['Profesional universitaria', 'undergrad', null],
                'especializacion' => ['Especialización', 'postgrad', null],
                'maestria' => ['Maestría', 'postgrad', null],
                'doctorado' => ['Doctorado', 'postgrad', null],
            ],
            catalog_service::TYPE_MODALITY => [
                catalog_service::MODALITY_PRESENTIAL => ['Presencial', null, null],
                catalog_service::MODALITY_VIRTUAL => ['Virtual', null, null],
                catalog_service::MODALITY_HYBRID => ['Híbrida', null, null],
                'distancia' => ['A distancia', null, null],
                'dual' => ['Dual', null, null],
            ],
            catalog_service::TYPE_PLACE => [
                'medellin' => ['Medellín', null, 'Sede central'],
                'bogota' => ['Bogotá', null, 'Centro regional'],
                'manizales' => ['Manizales', null, 'Centro regional'],
                'apartado' => ['Apartadó', null, 'Centro regional'],
                'monteria' => ['Montería', null, 'Centro regional'],
            ],
        ];
    }

    /**
     * Inserts the default elements that are missing; existing elements are never changed.
     *
     * @return int Number of elements inserted.
     */
    public static function install(): int {
        global $DB;
        $sources = [
            catalog_service::TYPE_PROGRAMTYPE => self::SOURCE_PROGRAMTYPE,
            catalog_service::TYPE_MODALITY => self::SOURCE_MODALITY,
            catalog_service::TYPE_PLACE => null,
        ];
        $now = institutional_clock::now();
        $inserted = 0;
        foreach (self::elements() as $type => $elements) {
            $sortorder = 0;
            foreach ($elements as $code => [$name, $level, $description]) {
                $sortorder++;
                if ($DB->record_exists('local_syllabus_catalog_item', ['catalogtype' => $type, 'code' => $code])) {
                    continue;
                }
                $DB->insert_record('local_syllabus_catalog_item', (object) [
                    'catalogtype' => $type,
                    'code' => $code,
                    'name' => $name,
                    'description' => $description,
                    'derivedlevel' => $level,
                    'sourcedoc' => $sources[$type],
                    'verification' => catalog_service::UNVERIFIED,
                    'status' => catalog_service::ACTIVE,
                    'sortorder' => $sortorder,
                    'timecreated' => $now,
                    'timemodified' => $now,
                    'usermodified' => 0,
                ]);
                $inserted++;
            }
        }
        return $inserted;
    }
}
