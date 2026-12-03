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

use core_ai\message\message_bag;
use core_ai\message\role;
use core_ai\message\tool_call;

/**
 * Result of running an agent request with a model.
 *
 * @package    core_ai
 * @copyright  2026 Tasio Bertomeu Gomez <tasio.bertomeu@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class agent_response {
    /**
     * Constructor.
     *
     * @param bool $success Whether the request succeeded.
     * @param message_bag $messages The updated conversation, including the model replies.
     * @param tool_call[] $pendingcalls Tool calls waiting to be resolved outside the backend.
     * @param int $errorcode The error code when the request failed.
     * @param string $error The internal error description when the request failed.
     * @param string $errormessage The error message to show to the user when the request failed.
     * @param string|null $model The model that produced the response.
     * @param int|null $prompttokens The number of input tokens.
     * @param int|null $completiontokens The number of output tokens.
     * @param string|null $finishreason Why the model stopped generating.
     * @param string|null $responseid The response identifier given by the AI service.
     * @param string|null $fingerprint The system fingerprint given by the AI service.
     */
    public function __construct(
        /** @var bool Whether the request succeeded. */
        public readonly bool $success,
        /** @var message_bag The updated conversation. */
        public readonly message_bag $messages,
        /** @var tool_call[] Tool calls waiting to be resolved outside the backend. */
        public readonly array $pendingcalls = [],
        /** @var int The error code when the request failed. */
        public readonly int $errorcode = 0,
        /** @var string The internal error description. */
        public readonly string $error = '',
        /** @var string The error message to show to the user. */
        public readonly string $errormessage = '',
        /** @var string|null The model that produced the response. */
        public readonly ?string $model = null,
        /** @var int|null The number of input tokens. */
        public readonly ?int $prompttokens = null,
        /** @var int|null The number of output tokens. */
        public readonly ?int $completiontokens = null,
        /** @var string|null Why the model stopped generating. */
        public readonly ?string $finishreason = null,
        /** @var string|null The response identifier given by the AI service. */
        public readonly ?string $responseid = null,
        /** @var string|null The system fingerprint given by the AI service. */
        public readonly ?string $fingerprint = null,
    ) {
    }

    /**
     * Get the text of the final assistant message.
     *
     * @return string|null The text, or null when the request failed or the model gave no answer.
     */
    public function get_text(): ?string {
        if (!$this->success) {
            return null;
        }

        $message = $this->messages->get_last(role::ASSISTANT);

        return $message === null || $message->content === '' ? null : $message->content;
    }
}
