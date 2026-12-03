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
 * A message in an AI conversation.
 *
 * Use the named constructors to create messages.
 *
 * @package    core_ai
 * @copyright  2026 Tasio Bertomeu Gomez <tasio.bertomeu@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class message {
    /**
     * Constructor.
     *
     * @param role $role The message role.
     * @param string $content The text content.
     * @param tool_call[] $toolcalls Tool calls requested by an assistant message.
     * @param tool_call|null $toolcall The tool call answered by a tool message.
     */
    private function __construct(
        /** @var role The message role. */
        public readonly role $role,
        /** @var string The text content. */
        public readonly string $content = '',
        /** @var tool_call[] Tool calls requested by an assistant message. */
        public readonly array $toolcalls = [],
        /** @var tool_call|null The tool call answered by a tool message. */
        public readonly ?tool_call $toolcall = null,
    ) {
    }

    /**
     * Create a system message.
     *
     * @param string $content The instructions for the model.
     * @return self
     */
    public static function for_system(string $content): self {
        return new self(role::SYSTEM, $content);
    }

    /**
     * Create a user message.
     *
     * @param string $content The user input.
     * @return self
     */
    public static function of_user(string $content): self {
        return new self(role::USER, $content);
    }

    /**
     * Create an assistant message.
     *
     * @param string $content The model output.
     * @param tool_call ...$toolcalls The tool calls requested by the model.
     * @return self
     */
    public static function of_assistant(string $content = '', tool_call ...$toolcalls): self {
        return new self(role::ASSISTANT, $content, array_values($toolcalls));
    }

    /**
     * Create a tool result message.
     *
     * @param tool_call $toolcall The answered tool call.
     * @param string $content The tool result.
     * @return self
     */
    public static function of_tool(tool_call $toolcall, string $content): self {
        return new self(role::TOOL, $content, [], $toolcall);
    }
}
