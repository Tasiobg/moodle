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

namespace core_ai\message;

/**
 * A tool call requested by the model.
 *
 * @package    core_ai
 * @copyright  2026 Tasio Bertomeu Gomez <tasio.bertomeu@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class tool_call {
    /**
     * Constructor.
     *
     * @param string $id The tool call identifier.
     * @param string $name The tool name.
     * @param array $arguments The arguments sent by the model.
     */
    public function __construct(
        /** @var string The tool call identifier. */
        public readonly string $id,
        /** @var string The tool name. */
        public readonly string $name,
        /** @var array The arguments sent by the model. */
        public readonly array $arguments = [],
    ) {
    }
}
