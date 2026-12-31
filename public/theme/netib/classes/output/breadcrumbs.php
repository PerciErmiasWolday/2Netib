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

namespace theme_netib\output;

/**
 * The way back on Moodle's own pages, without what the frame shows already.
 *
 * @package    theme_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class breadcrumbs extends \theme_boost\boostnavbar {
    #[\Override]
    protected function prepare_nodes_for_boost(): void {
        parent::prepare_nodes_for_boost();
        // Today is in the main navigation, and the course in the course menu.
        $starts = [(new \core\url('/'))->out(), (new \core\url('/my/'))->out()];
        $this->items = array_values(array_filter($this->items, fn($item) => !in_array($item->key, ['home', 'myhome'], true)
            && !($item->action instanceof \core\url && in_array($item->action->out_omit_querystring(), $starts, true))
            && !($item->type == \navigation_node::TYPE_COURSE && $item->key == $this->page->course->id)));
        // The title says where the reader is. One entry more would only repeat it.
        if (count($this->items) < 2) {
            $this->clear_items();
        }
    }
}
