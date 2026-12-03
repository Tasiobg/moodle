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

use basic_testcase;
use core_ai\message\message;
use core_ai\message\message_bag;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for AI agent responses.
 *
 * @package    core_ai
 * @copyright  2026 Tasio Bertomeu Gomez <tasio.bertomeu@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(agent_response::class)]
final class agent_response_test extends basic_testcase {
    /**
     * Test get_text returns the final assistant message.
     */
    public function test_get_text_returns_final_assistant_message(): void {
        $bag = new message_bag(
            message::of_user('previous question'),
            message::of_assistant('previous answer'),
            message::of_user('new question'),
            message::of_assistant('new answer'),
        );
        $response = new agent_response(success: true, messages: $bag);

        $this->assertSame('new answer', $response->get_text());
    }

    /**
     * Test get_text does not return an earlier assistant message for a failed attempt.
     */
    public function test_get_text_returns_null_for_failed_attempt_with_history(): void {
        $bag = new message_bag(
            message::of_user('previous question'),
            message::of_assistant('previous answer'),
            message::of_user('new question'),
        );
        $response = new agent_response(success: false, messages: $bag, errorcode: 500, error: 'boom');

        $this->assertNull($response->get_text());
    }

    /**
     * Test get_text returns null when the model gave no answer.
     */
    public function test_get_text_returns_null_without_assistant_message(): void {
        $bag = new message_bag(message::of_user('Question'));
        $response = new agent_response(success: true, messages: $bag);

        $this->assertNull($response->get_text());
    }

    /**
     * Test get_text returns null for an empty assistant message.
     */
    public function test_get_text_returns_null_for_empty_assistant_message(): void {
        $bag = new message_bag(message::of_assistant(''));
        $response = new agent_response(success: true, messages: $bag);

        $this->assertNull($response->get_text());
    }
}
