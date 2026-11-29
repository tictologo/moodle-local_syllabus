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

/**
 * English strings for local_syllabus.
 *
 * @package    local_syllabus
 * @category   string
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['error:accessdenied'] = 'You cannot perform this operation. If you think you should be able to, ask whoever manages your assignment or your role in Syllabus to review it.';
$string['error:numberlist'] = 'Enter positive whole numbers separated by commas, without repetitions, for example 7,1.';
$string['homeempty'] = 'The modules of Syllabus will appear here as they are released.';
$string['homeintro'] = 'The programme prepares and approves; CREA transforms and produces.';
$string['pluginname'] = 'Syllabus';
$string['privacy:metadata:assignment'] = 'Assignments of a user to a role, scope and validity period. They are the source of academic authority and are kept as evidence.';
$string['privacy:metadata:catalog_item'] = 'Institutional catalogue items, with the last user who changed them.';
$string['privacy:metadata:comment'] = 'Comments on deliveries and request items. Private comments that were never shared are deleted on request; the rest are kept as evidence.';
$string['privacy:metadata:contribution'] = 'Contributions of a receiving programme to its outcomes, with the user who confirmed them.';
$string['privacy:metadata:core_files'] = 'Syllabus stores minutes, topic development images, resources and curricular documents with the file API.';
$string['privacy:metadata:decision'] = 'Submissions, withdrawals, returns, approvals and admissibility decisions, with the user who made them. They are kept as evidence.';
$string['privacy:metadata:delivery'] = 'Deliveries of academic inputs, with the last user who changed them.';
$string['privacy:metadata:delivery_topic'] = 'Topic developments of a delivery, with the last user who changed them.';
$string['privacy:metadata:field:actorid'] = 'The user who performed the action.';
$string['privacy:metadata:field:adoptedby'] = 'The user who adopted the syllabus revision.';
$string['privacy:metadata:field:confirmedby'] = 'The user who confirmed the contribution.';
$string['privacy:metadata:field:createdby'] = 'The user who created the record.';
$string['privacy:metadata:field:exceptionby'] = 'The user who granted the manual exception.';
$string['privacy:metadata:field:revokedby'] = 'The user who revoked the assignment.';
$string['privacy:metadata:field:userid'] = 'The user the record belongs to.';
$string['privacy:metadata:field:usermodified'] = 'The last user who changed the record.';
$string['privacy:metadata:history'] = 'Immutable history of changes and transitions, with the user who made them. It is kept as evidence.';
$string['privacy:metadata:outcome_rev'] = 'Revisions of learning outcomes, with the last user who changed them.';
$string['privacy:metadata:package'] = 'Versions of the academic package, with the user who created them.';
$string['privacy:metadata:participation'] = 'Subjects in study plans, with the user who adopted the syllabus revision.';
$string['privacy:metadata:plan'] = 'Study plans, with the last user who changed them.';
$string['privacy:metadata:plan_rev'] = 'Revisions of study plans, with the last user who changed them.';
$string['privacy:metadata:registration'] = 'Qualified registrations of programmes, with the last user who changed them.';
$string['privacy:metadata:reminder'] = 'Reminders already sent to a user, so that they are not repeated. They are deleted on request.';
$string['privacy:metadata:request'] = 'Virtualisation requests, with the users who granted a manual exception or last changed them.';
$string['privacy:metadata:request_item'] = 'Subjects of a virtualisation request, with the last user who changed them.';
$string['privacy:metadata:resource'] = 'Complementary resources of a delivery, with the last user who changed them.';
$string['privacy:metadata:sim_state'] = 'Simulated project states of the pilot, with the last user who changed them.';
$string['privacy:metadata:subject'] = 'Subjects, with the last user who changed them.';
$string['privacy:metadata:subject_request'] = 'Requests for a new subject, with the last user who changed them.';
$string['privacy:metadata:syllabus_rev'] = 'Revisions of syllabi, with the last user who changed them.';
$string['privacy:metadata:unit'] = 'Academic units, with the last user who changed them.';
$string['settingmaxactsize'] = 'Maximum size of minutes';
$string['settingmaxactsize_desc'] = 'Maximum size of the PDF minutes attached to an approval. By default, the site limit.';
$string['settingregistrationalertmonths'] = 'Qualified registration alerts (months)';
$string['settingregistrationalertmonths_desc'] = 'Months before the expiry of the qualified registration when the alert is sent, separated by commas.';
$string['settingreminderdays'] = 'Assignment reminders (days)';
$string['settingreminderdays_desc'] = 'Days before the start and the end of an assignment when the reminder is sent, separated by commas.';
$string['settingsimulatedtracking'] = 'Simulated tracking';
$string['settingsimulatedtracking_desc'] = 'Use the simulated tracking provider of the pilot. Every state it shows is labelled as simulated. Turn it off when the Virtualization plugin is installed.';
$string['settingtimezone'] = 'Time zone';
$string['settingtimezone_desc'] = 'Time zone used to calculate the validity of assignments and the dates of reminders. Assignments start at 00:00:00 of their first day and end at 23:59:59 of their last day in this zone, whatever the time zone of each user\'s profile.';
$string['syllabus:adoptpackage'] = 'Adopt an updated academic package';
$string['syllabus:contribute'] = 'Contribute to syllabi and academic inputs within an assignment';
$string['syllabus:grantexception'] = 'Grant a manual exception to the request checklist';
$string['syllabus:lead'] = 'Act as academic lead within an assignment';
$string['syllabus:managecatalogs'] = 'Manage catalogues';
$string['syllabus:manageunits'] = 'Manage units and institutional assignments';
$string['syllabus:readadmitted'] = 'Read admitted requests';
$string['syllabus:receive'] = 'Receive virtualisation requests (CREA reception)';
$string['syllabus:simulatetracking'] = 'Change the simulated tracking states';
$string['syllabus:supervise'] = 'Supervise a unit';
$string['syllabus:view'] = 'View Syllabus';
$string['syllabus:viewindicators'] = 'View operational indicators';
$string['timezone:bogota'] = 'Colombia time (America/Bogota)';
$string['timezone:institutional'] = 'institutional time ({$a})';
$string['upgrade:managecatalogskept'] = 'The role {$a} keeps local/syllabus:managecatalogs because the grant was not written when Syllabus was installed, so it may be deliberate. Review it in Site administration, Users, Define roles (D-070).';
