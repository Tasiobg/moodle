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

namespace core_ai;

use context;
use core_ai\message\message_bag;

/**
 * Work an AI action asks the agent to run, independent of the model.
 *
 * @package    core_ai
 * @copyright  2026 Tasio Bertomeu Gomez <tasio.bertomeu@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class agent_request {
    /**
     * Constructor.
     *
     * @param message_bag $messages The initial conversation.
     * @param object[] $tools The tool instances exposed by the action.
     * @param context $context The context the action runs in.
     * @param int $userid The user running the action.
     * @param array $options Request options that override the model defaults.
     */
    public function __construct(
        /** @var message_bag The initial conversation. */
        public readonly message_bag $messages,
        /** @var object[] The tool instances exposed by the action. */
        public readonly array $tools,
        /** @var context The context the action runs in. */
        public readonly context $context,
        /** @var int The user running the action. */
        public readonly int $userid,
        /** @var array Request options that override the model defaults. */
        public readonly array $options = [],
    ) {
    }
}
