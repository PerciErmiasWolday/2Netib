<?php
// This file is part of 2Netib, which is built on Moodle - http://moodle.org/
//
// 2Netib is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// 2Netib is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with 2Netib.  If not, see <http://www.gnu.org/licenses/>.

/**
 * 2Netib theme configuration. Everything not set here is inherited from Boost.
 *
 * @package    theme_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/lib.php');

$THEME->name = 'netib';
$THEME->parents = ['boost'];
$THEME->sheets = [];
$THEME->editor_sheets = [];
$THEME->editor_scss = ['editor'];
$THEME->usefallback = true;
$THEME->scss = static fn($theme) => theme_netib_get_main_scss_content($theme);
$THEME->prescsscallback = 'theme_netib_get_pre_scss';
// Added to Boost's layouts, which still serve every page of Moodle itself.
$THEME->layouts = [
    'netib' => ['file' => 'light.php', 'regions' => []],
    'login' => ['file' => 'login.php', 'regions' => [], 'options' => ['langmenu' => true]],
];
$THEME->rendererfactory = 'theme_overridden_renderer_factory';
$THEME->requiredblocks = '';
// Not inherited from Boost: without this line core also loads YUI's legacy reset, which indents every list.
$THEME->yuicssmodules = [];
$THEME->addblockposition = BLOCK_ADDBLOCK_POSITION_FLATNAV;
$THEME->iconsystem = \core\output\icon_system::FONTAWESOME;
$THEME->haseditswitch = true;
$THEME->usescourseindex = true;
$THEME->activityheaderconfig = ['notitle' => true];
// The 2Netib dashboard replaces these; the local_netib navigation hook adds its own items.
$THEME->removedprimarynavitems = ['home', 'myhome', 'courses'];
