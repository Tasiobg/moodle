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

use ArrayIterator;
use Countable;
use IteratorAggregate;

/**
 * Ordered list of messages in an AI conversation.
 *
 * @package    core_ai
 * @copyright  2026 Tasio Bertomeu Gomez <tasio.bertomeu@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class message_bag implements Countable, IteratorAggregate {
    /** @var message[] The messages in order. */
    private array $messages;

    /**
     * Constructor.
     *
     * @param message ...$messages
     */
    public function __construct(message ...$messages) {
        $this->messages = array_values($messages);
    }

    /**
     * Append a message.
     *
     * @param message $message
     */
    public function add(message $message): void {
        $this->messages[] = $message;
    }

    /**
     * Get all the messages in order.
     *
     * @return message[]
     */
    public function get_messages(): array {
        return $this->messages;
    }

    /**
     * Get the latest message with the given role.
     *
     * @param role $role
     * @return message|null
     */
    public function get_last(role $role): ?message {
        for ($i = count($this->messages) - 1; $i >= 0; $i--) {
            if ($this->messages[$i]->role === $role) {
                return $this->messages[$i];
            }
        }
        return null;
    }

    /**
     * Get the text of the latest user message.
     *
     * @return string|null
     */
    public function get_last_user_text(): ?string {
        return $this->get_last(role::USER)?->content;
    }

    #[\Override]
    public function count(): int {
        return count($this->messages);
    }

    #[\Override]
    public function getIterator(): ArrayIterator {
        return new ArrayIterator($this->messages);
    }
}
