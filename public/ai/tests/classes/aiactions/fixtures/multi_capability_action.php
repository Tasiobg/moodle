<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

declare(strict_types=1);

namespace core_ai\tests\aiactions\fixtures;

use core_ai\aiactions\base;
use core_ai\aiactions\responses\response_base;
use core_ai\aimodel\model_capability;

/**
 * Test action with multiple required capabilities.
 *
 * @package    core_ai
 * @copyright  2026, Aleti Vinod Kumar <vinod.aleti@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class multi_capability_action extends base {
    /**
     * Get the action name.
     *
     * @return string
     */
    public static function get_name(): string {
        return 'Multi capability action';
    }

    /**
     * Store the response.
     *
     * @param response_base $response
     * @return int
     */
    public function store(response_base $response): int {
        return 0;
    }

    /**
     * Get the model capabilities required by the action.
     *
     * @return model_capability[]
     */
    public static function required_model_capabilities(): array {
        return [
            model_capability::OUTPUT_TEXT,
            model_capability::OUTPUT_IMAGE,
        ];
    }
}
