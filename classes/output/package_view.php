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

namespace local_syllabus\output;

use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\delivery\delivery_service;
use local_syllabus\local\time\institutional_clock;

/**
 * Readable presentation of the blocks of an academic package (HU-SOL-08, HU-SOL-11, AG-36).
 *
 * The package is stored as the technical snapshot of its blocks (contratos §05). This class only shows it: it names each
 * field in the language of the user, formats the dates in the institutional time zone, shows people by name instead of by
 * number, translates the closed values and gives the images of the developments the address of the file that the plugin
 * serves. It never changes the package nor its fingerprint.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class package_view {
    /** @var string[] Fields that hold an instant, shown with date and time. */
    private const TIMES = ['time', 'timesent', 'timejustified'];

    /** @var string[] Fields that hold the identifier of a person, shown by name. */
    private const PEOPLE = ['by', 'actorid', 'justifiedby', 'sentby'];

    /** @var string[] Fields shown as a date alone. */
    private const DATES = ['desireddate'];

    /** @var string[] Fields that are a code, a hash or an identifier that must not be translated. */
    private const RAW = ['contenthash', 'oldhash', 'newhash', 'syllabushash', 'logicalkey'];

    /** @var string[] Closed values by normalised path: the prefix of the strings that name them. */
    private const ENUMS = [
        'context.ownerunit.type' => 'unittype:',
        'context.contexts.program.type' => 'unittype:',
        'context.contexts.plan.classification' => 'plan:',
        'request.type' => 'sol:type:',
        'inputs.deliveries.scope' => 'ins:scope:',
        'inputs.deliveries.status' => 'ins:status:',
        'inputs.deliveries.approved.capacity' => 'capacity:',
        'inputs.deliveries.corrections.capacity' => 'capacity:',
        'traceability.syllabusapproval.capacity' => 'capacity:',
        'inputs.deliveries.resources.usecondition' => 'ins:cond:',
        'syllabus.requisites.kind' => 'syl:requisite:',
        'syllabus.objectives.objectivetype' => 'syl:',
        'relations.sources.classification' => 'syl:',
        'request.exception.criteria' => 'sol:check:',
    ];

    /** @var string[] Fields of the package that are for machines: shown folded apart (RE-006). */
    private const TECHNICAL = [
        'logicalkey', 'contenthash', 'oldhash', 'newhash', 'syllabushash', 'file', 'images', 'decisionid', 'deliveryid',
        'syllabusrevid', 'requestid', 'requestitemid', 'participationid', 'fromrevid', 'torevid', 'typologyid',
        'schemaversion', 'apiversion', 'packageversion',
    ];

    /** @var int Item of the request that holds the package, for the address of its files (0: no download links). */
    private int $requestitemid;

    /** @var int Version of the package shown. */
    private int $version;

    /** @var array<int, string> Names of the people already read, by id. */
    private array $names = [];

    /** @var bool[] Whether the files of a delivery may be downloaded, by delivery id. */
    private array $download = [];

    /**
     * Presentation of the package of an item in a version.
     *
     * @param int $requestitemid Item of the request that holds the package.
     * @param int $version Version shown.
     */
    public function __construct(int $requestitemid = 0, int $version = 0) {
        $this->requestitemid = $requestitemid;
        $this->version = $version;
    }

    /**
     * Name that a field of the package takes in the language of the user.
     *
     * @param string $key Field as stored.
     * @return string Plain text; a field without a string is shown as written.
     */
    public static function label(string $key): string {
        $id = 'pkg:' . $key;
        return get_string_manager()->string_exists($id, 'local_syllabus') ? get_string($id, 'local_syllabus') : $key;
    }

    /**
     * An instant in the institutional time zone, whatever the zone of the profile (D-036).
     *
     * @param int $time Unix time; zero or less is shown as a dash.
     * @param bool $withtime Whether to include the time of the day.
     * @return string Plain text.
     */
    public static function format_time(int $time, bool $withtime = true): string {
        if ($time <= 0) {
            return '—';
        }
        return userdate(
            $time,
            get_string($withtime ? 'strftimedatetimeshort' : 'strftimedate', 'langconfig'),
            institutional_clock::timezone()->getName()
        );
    }

    /**
     * Html of one block of the package.
     *
     * @param string $block Name of the block, one of package_builder::BLOCKS.
     * @param mixed $value Content of the block as stored.
     * @return string Html, escaped.
     */
    public function block(string $block, mixed $value): string {
        if ($block === 'inputs' && is_array($value)) {
            $value['deliveries'] = $this->with_file_links($this->with_image_urls((array) ($value['deliveries'] ?? [])));
        }
        return $this->render($value, $block, []);
    }

    /**
     * Gives each file of a resource a direct link to its download through the plugin.
     *
     * The link is only an address: the file is served by the pluginfile callback, which reads the package with the
     * permission of the user and checks that the file is fixed in that version (Codex S11-S12 H3). Without permission to
     * download, the name stays plain text.
     *
     * @param array $deliveries Deliveries of the inputs block.
     * @return array The same deliveries with the file names of the resources as links.
     */
    private function with_file_links(array $deliveries): array {
        if (!$this->requestitemid || !$this->version) {
            return $deliveries;
        }
        foreach ($deliveries as $i => $delivery) {
            $did = (int) ($delivery['deliveryid'] ?? 0);
            if (!$did || empty($delivery['resources'])) {
                continue;
            }
            if (!isset($this->download[$did])) {
                try {
                    $this->download[$did] = page::can(action::FILE_DOWNLOAD, target::delivery($did));
                } catch (\local_syllabus\local\access\access_denied_exception $e) {
                    $this->download[$did] = false;
                }
            }
            if (!$this->download[$did]) {
                continue;
            }
            foreach ($delivery['resources'] as $j => $resource) {
                $file = $resource['file'] ?? null;
                if (!is_array($file) || empty($resource['filename'])) {
                    continue;
                }
                $url = \core\url::make_pluginfile_url(
                    \core\context\system::instance()->id,
                    'local_syllabus',
                    'package',
                    $this->requestitemid,
                    '/' . $this->version . '/' . $file['area'] . '/' . (int) $file['itemid'] . $file['filepath'],
                    (string) $file['filename'],
                    true
                );
                $deliveries[$i]['resources'][$j]['filename'] = [
                    '__link' => $url->out(false),
                    'text' => (string) $resource['filename'],
                ];
            }
        }
        return $deliveries;
    }

    /**
     * Gives the images of the developments the address of the file served by the plugin.
     *
     * The developments keep `@@PLUGINFILE@@` in the snapshot; the file belongs to the topic of the delivery, found by its
     * number. Without permission to download, the image is left out instead of a broken one.
     *
     * @param array $deliveries Deliveries of the inputs block.
     * @return array The same deliveries with the developments rewritten.
     */
    private function with_image_urls(array $deliveries): array {
        foreach ($deliveries as $i => $delivery) {
            $did = (int) ($delivery['deliveryid'] ?? 0);
            if (!$did || empty($delivery['topics'])) {
                continue;
            }
            if (!isset($this->download[$did])) {
                try {
                    $this->download[$did] = page::can(action::FILE_DOWNLOAD, target::delivery($did));
                } catch (\local_syllabus\local\access\access_denied_exception $e) {
                    $this->download[$did] = false;
                }
            }
            $rows = [];
            foreach (delivery_service::topics($did, (int) $delivery['syllabusrevid']) as $dtid => $row) {
                $rows[(string) $row->number] = (int) $dtid;
            }
            foreach ($delivery['topics'] as $j => $topic) {
                $text = (string) ($topic['development'] ?? '');
                if ($text === '' || !str_contains($text, '@@PLUGINFILE@@')) {
                    continue;
                }
                $dtid = $rows[(string) ($topic['number'] ?? '')] ?? 0;
                $deliveries[$i]['topics'][$j]['development'] = self::development_html(
                    $text,
                    $dtid && $this->download[$did],
                    $dtid
                );
            }
        }
        return $deliveries;
    }

    /**
     * Gives a development the address of its files, or leaves out the images and links to them.
     *
     * @param string $text Html of the development, with `@@PLUGINFILE@@`.
     * @param bool $download Whether the user may download the files of the delivery.
     * @param int $topicid Topic of the delivery that holds the files.
     * @return string Html; without permission the images are removed and the links keep only their text.
     */
    public static function development_html(string $text, bool $download, int $topicid): string {
        if ($download) {
            return file_rewrite_pluginfile_urls(
                $text,
                'pluginfile.php',
                \core\context\system::instance()->id,
                'local_syllabus',
                delivery_service::DEVAREA,
                $topicid
            );
        }
        $text = (string) preg_replace('/<img\b[^>]*@@PLUGINFILE@@[^>]*>/i', '', $text);
        return (string) preg_replace('/<a\b[^>]*@@PLUGINFILE@@[^>]*>(.*?)<\/a>/is', '$1', $text);
    }

    /**
     * Html of a value of the package.
     *
     * @param mixed $value Value.
     * @param string $path Normalised path of the value: the keys without numbers, joined by dots.
     * @param string[] $keys Keys that lead to the value, with numbers.
     * @return string Html, escaped.
     */
    private function render(mixed $value, string $path, array $keys): string {
        if (is_array($value) && isset($value['__link'])) {
            return \html_writer::link($value['__link'], s((string) $value['text']), ['class' => 'sy-descarga']);
        }
        if (is_array($value)) {
            return $this->render_array($value, $path);
        }
        return $this->scalar($value, $path, $keys === [] ? '' : (string) end($keys));
    }

    /**
     * Html of a list or of a map of values.
     *
     * @param array $value List or map.
     * @param string $path Normalised path.
     * @return string Html, escaped.
     */
    private function render_array(array $value, string $path): string {
        if (!$value) {
            return '—';
        }
        $leaf = substr($path, (int) strrpos('.' . $path, '.'));
        if (array_is_list($value)) {
            $scalars = array_filter($value, fn($entry): bool => !is_array($entry));
            if (count($scalars) === count($value)) {
                // A list of plain values reads as one line: «A1, A2, A3».
                return implode(', ', array_map(fn($entry): string => $this->scalar($entry, $path, $leaf), $value));
            }
            $out = '';
            foreach ($value as $n => $entry) {
                $title = is_array($entry) ? $this->entry_title($entry) : '';
                $out .= \html_writer::tag(
                    'div',
                    \html_writer::tag('h4', s('#' . ($n + 1) . ($title !== '' ? ' · ' . $title : '')), ['class' => 'h6'])
                    . $this->render_array_entry($entry, $path),
                    ['class' => 'sy-paquete-entrada border-left border-start pl-3 ps-3 mb-3']
                );
            }
            return $out;
        }
        $list = '';
        $technical = '';
        foreach ($value as $key => $entry) {
            $key = (string) $key;
            if (is_array($entry) && isset($entry['__link'])) {
                $rendered = $this->render($entry, $path . '.' . $key, [$key]);
            } else {
                $rendered = is_array($entry)
                    ? $this->render_array($entry, $path . '.' . $key)
                    : $this->scalar($entry, $path . '.' . $key, $key);
            }
            $row = \html_writer::tag('dt', s($this->key_label($key)), ['class' => 'col-sm-4'])
                . \html_writer::tag('dd', $rendered, ['class' => 'col-sm-8']);
            if (in_array($key, self::TECHNICAL, true)) {
                $technical .= $row;
            } else {
                $list .= $row;
            }
        }
        $out = $list === '' ? '' : \html_writer::tag('dl', $list, ['class' => 'row mb-0']);
        if ($technical !== '') {
            // Identifiers, fingerprints and file references: kept, but folded so that they do not crowd the reading.
            $out .= \html_writer::tag(
                'details',
                \html_writer::tag('summary', s(get_string('sol:package:technical', 'local_syllabus')))
                . \html_writer::tag('dl', $technical, ['class' => 'row mb-0 small text-muted']),
                ['class' => 'sy-tecnico mt-2']
            );
        }
        return $out;
    }

    /**
     * Html of an entry of a list.
     *
     * @param mixed $entry Entry.
     * @param string $path Normalised path of the list.
     * @return string Html, escaped.
     */
    private function render_array_entry(mixed $entry, string $path): string {
        return is_array($entry) ? $this->render_array($entry, $path) : $this->scalar($entry, $path, '');
    }

    /**
     * Name of a key of a map: a field of the package, or a code (a RAP, a strategy) that is shown as it is.
     *
     * @param string $key Key.
     * @return string Plain text.
     */
    private function key_label(string $key): string {
        return self::label($key);
    }

    /**
     * Short title of an entry of a list, to tell the entries apart.
     *
     * @param array $entry Entry.
     * @return string Plain text, empty if the entry has nothing to name it.
     */
    private function entry_title(array $entry): string {
        if (isset($entry['number'], $entry['title']) && is_scalar($entry['number']) && is_scalar($entry['title'])) {
            return $entry['number'] . ' ' . $entry['title'];
        }
        foreach (['label', 'name', 'title', 'code', 'logicalkey', 'statement'] as $field) {
            if (isset($entry[$field]) && is_scalar($entry[$field]) && $entry[$field] !== '') {
                return shorten_text((string) $entry[$field], 80);
            }
        }
        if (
            isset($entry['program']['code'], $entry['plan']['code'])
            && is_scalar($entry['program']['code']) && is_scalar($entry['plan']['code'])
        ) {
            return $entry['program']['code'] . ' · ' . $entry['plan']['code'];
        }
        return '';
    }

    /**
     * Html of a plain value according to the field that holds it.
     *
     * @param mixed $value Value.
     * @param string $path Normalised path.
     * @param string $field Last key of the path, empty for a list.
     * @return string Html, escaped.
     */
    private function scalar(mixed $value, string $path, string $field): string {
        if ($value === null || $value === '') {
            return '—';
        }
        if (is_bool($value)) {
            return get_string($value ? 'yes' : 'no');
        }
        if (in_array($field, self::TIMES, true) && is_numeric($value)) {
            return s(self::format_time((int) $value));
        }
        if (in_array($field, self::DATES, true) && is_numeric($value)) {
            return s(self::format_time((int) $value, false));
        }
        if (in_array($field, self::PEOPLE, true) && is_numeric($value)) {
            return s($this->person((int) $value));
        }
        if (in_array($field, self::RAW, true)) {
            return s((string) $value);
        }
        foreach (self::ENUMS as $enumpath => $prefix) {
            if ($path === $enumpath || str_starts_with($path . '.', $enumpath . '.')) {
                $id = $prefix . $value;
                $known = get_string_manager()->string_exists($id, 'local_syllabus');
                return s($known ? get_string($id, 'local_syllabus') : (string) $value);
            }
        }
        if ($field === 'kind' && in_array($path, ['syllabus.outcomes.kind', 'relations.outcomes.kind'], true)) {
            return s(\core_text::strtoupper((string) $value));
        }
        $text = (string) $value;
        // The developments are HTML written with the editor: shown cleaned, never raw.
        return str_contains($text, '<') ? format_text($text, FORMAT_HTML) : s($text);
    }

    /**
     * Name of a person by id.
     *
     * @param int $userid User.
     * @return string Plain text.
     */
    private function person(int $userid): string {
        if (!isset($this->names[$userid])) {
            $user = $userid > 0 ? \core_user::get_user($userid) : false;
            $this->names[$userid] = $user ? fullname($user) : '—';
        }
        return $this->names[$userid];
    }
}
