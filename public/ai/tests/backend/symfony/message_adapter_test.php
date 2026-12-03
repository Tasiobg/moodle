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

namespace core_ai\backend\symfony;

use advanced_testcase;
use core_ai\message\message;
use core_ai\message\message_bag;
use core_ai\message\role;
use core_ai\message\tool_call;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\AI\Platform\Message\AssistantMessage;
use Symfony\AI\Platform\Message\SystemMessage;
use Symfony\AI\Platform\Message\ToolCallMessage;
use Symfony\AI\Platform\Message\UserMessage;

/**
 * Tests for the Symfony message adapter.
 *
 * @package    core_ai
 * @copyright  2026 Tasio Bertomeu Gomez <tasio.bertomeu@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(message_adapter::class)]
final class message_adapter_test extends advanced_testcase {
    /**
     * Test Moodle messages convert to Symfony messages and back without loss.
     */
    public function test_round_trip(): void {
        $call = new tool_call('call1', 'get_data', ['id' => 3]);
        $bag = new message_bag(
            message::for_system('Be brief.'),
            message::of_user('Question'),
            message::of_assistant('', $call),
            message::of_tool($call, '{"value":1}'),
            message::of_assistant('Answer'),
        );
        $adapter = new message_adapter();

        $symfony = $adapter->to_symfony($bag);
        $messages = $symfony->getMessages();
        $this->assertInstanceOf(SystemMessage::class, $messages[0]);
        $this->assertInstanceOf(UserMessage::class, $messages[1]);
        /** @var AssistantMessage $assistant */
        $assistant = $messages[2];
        $this->assertInstanceOf(AssistantMessage::class, $assistant);
        $this->assertSame('get_data', $assistant->getToolCalls()[0]->getName());
        /** @var ToolCallMessage $toolcall */
        $toolcall = $messages[3];
        $this->assertInstanceOf(ToolCallMessage::class, $toolcall);
        $this->assertSame('call1', $toolcall->getToolCall()->getId());

        $result = $adapter->from_symfony($symfony)->get_messages();
        $this->assertCount(5, $result);
        $roles = array_map(fn(message $message) => $message->role, $result);
        $this->assertSame([role::SYSTEM, role::USER, role::ASSISTANT, role::TOOL, role::ASSISTANT], $roles);
        $this->assertSame('Be brief.', $result[0]->content);
        $this->assertSame('Question', $result[1]->content);
        $this->assertEquals([$call], $result[2]->toolcalls);
        $this->assertEquals($call, $result[3]->toolcall);
        $this->assertSame('{"value":1}', $result[3]->content);
        $this->assertSame('Answer', $result[4]->content);
    }
}
