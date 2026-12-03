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

use core\exception\coding_exception;
use core_ai\message\message;
use core_ai\message\message_bag;
use core_ai\message\role;
use core_ai\message\tool_call;
use Symfony\AI\Platform\Message\AssistantMessage;
use Symfony\AI\Platform\Message\Message as symfony_message;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\AI\Platform\Message\MessageInterface;
use Symfony\AI\Platform\Message\SystemMessage;
use Symfony\AI\Platform\Message\Template;
use Symfony\AI\Platform\Message\ToolCallMessage;
use Symfony\AI\Platform\Message\UserMessage;
use Symfony\AI\Platform\Result\ToolCall;

/**
 * Converts messages between Moodle and Symfony AI.
 *
 * @package    core_ai
 * @copyright  2026 Tasio Bertomeu Gomez <tasio.bertomeu@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class message_adapter {
    /**
     * Convert a Moodle message bag into a Symfony message bag.
     *
     * @param message_bag $messages
     * @return MessageBag
     */
    public function to_symfony(message_bag $messages): MessageBag {
        $bag = new MessageBag();
        foreach ($messages as $message) {
            $bag->add($this->to_symfony_message($message));
        }
        return $bag;
    }

    /**
     * Convert a Symfony message bag into a Moodle message bag.
     *
     * @param MessageBag $messages
     * @return message_bag
     */
    public function from_symfony(MessageBag $messages): message_bag {
        $bag = new message_bag();
        foreach ($messages as $message) {
            $bag->add($this->from_symfony_message($message));
        }
        return $bag;
    }

    /**
     * Convert a Moodle message into a Symfony message.
     *
     * @param message $message
     * @return MessageInterface
     */
    private function to_symfony_message(message $message): MessageInterface {
        return match ($message->role) {
            role::SYSTEM => symfony_message::forSystem($message->content),
            role::USER => symfony_message::ofUser($message->content),
            role::ASSISTANT => symfony_message::ofAssistant(
                ...($message->content === '' ? [] : [$message->content]),
                ...array_map(fn(tool_call $call): ToolCall => $this->to_symfony_tool_call($call), $message->toolcalls),
            ),
            role::TOOL => symfony_message::ofToolCall($this->to_symfony_tool_call($message->toolcall), $message->content),
        };
    }

    /**
     * Convert a Symfony message into a Moodle message.
     *
     * @param MessageInterface $message
     * @return message
     */
    private function from_symfony_message(MessageInterface $message): message {
        return match (true) {
            $message instanceof SystemMessage => message::for_system($this->get_system_text($message)),
            $message instanceof UserMessage => message::of_user($message->asText() ?? ''),
            $message instanceof AssistantMessage => message::of_assistant(
                $message->asText() ?? '',
                ...array_map(fn(ToolCall $call): tool_call => $this->from_symfony_tool_call($call), $message->getToolCalls()),
            ),
            $message instanceof ToolCallMessage => message::of_tool(
                $this->from_symfony_tool_call($message->getToolCall()),
                $message->asText() ?? '',
            ),
            default => throw new coding_exception(
                'Unsupported Symfony AI message type: ' . $message::class,
            ),
        };
    }

    /**
     * Get the text of a Symfony system message.
     *
     * @param SystemMessage $message
     * @return string
     */
    private function get_system_text(SystemMessage $message): string {
        $content = $message->getContent();
        return $content instanceof Template ? $content->getTemplate() : $content;
    }

    /**
     * Convert a Moodle tool call into a Symfony tool call.
     *
     * @param tool_call $call
     * @return ToolCall
     */
    private function to_symfony_tool_call(tool_call $call): ToolCall {
        return new ToolCall($call->id, $call->name, $call->arguments);
    }

    /**
     * Convert a Symfony tool call into a Moodle tool call.
     *
     * @param ToolCall $call
     * @return tool_call
     */
    public function from_symfony_tool_call(ToolCall $call): tool_call {
        return new tool_call($call->getId(), $call->getName(), $call->getArguments());
    }
}
