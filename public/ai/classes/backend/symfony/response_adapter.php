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
use core_ai\agent_response;
use core_ai\aimodel\model_definition;
use core_ai\error\factory;
use core_ai\message\message_bag;
use Symfony\AI\Platform\Exception\AuthenticationException;
use Symfony\AI\Platform\Exception\BadRequestException;
use Symfony\AI\Platform\Exception\ContentFilterException;
use Symfony\AI\Platform\Exception\ExceedContextSizeException;
use Symfony\AI\Platform\Exception\InvalidRequestException;
use Symfony\AI\Platform\Exception\ModelNotFoundException;
use Symfony\AI\Platform\Exception\RateLimitExceededException;
use Symfony\AI\Platform\Exception\ServerException;
use Symfony\AI\Platform\Message\Message as symfony_message;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\AI\Platform\Result\ResultInterface;
use Symfony\AI\Platform\Result\TextResult;
use Symfony\AI\Platform\Result\ToolCall;
use Symfony\AI\Platform\Result\ToolCallResult;
use Symfony\AI\Platform\TokenUsage\TokenUsageInterface;
use Throwable;

/**
 * Converts Symfony AI results into Moodle agent responses.
 *
 * @package    core_ai
 * @copyright  2026 Tasio Bertomeu Gomez <tasio.bertomeu@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class response_adapter {
    /**
     * Constructor.
     *
     * @param message_adapter $messageadapter
     */
    public function __construct(
        /** @var message_adapter */
        private readonly message_adapter $messageadapter,
    ) {
    }

    /**
     * Build a successful response from the final Symfony result.
     *
     * @param MessageBag $messages The conversation after the agent run, without the final answer.
     * @param ResultInterface $result The final result.
     * @param model_definition $model
     * @return agent_response
     */
    public function from_symfony(MessageBag $messages, ResultInterface $result, model_definition $model): agent_response {
        if (!$result instanceof TextResult && !$result instanceof ToolCallResult) {
            throw new coding_exception('Unsupported AI result type: ' . $result::class);
        }
        $messages->add(symfony_message::ofAssistant($result));

        $pendingcalls = [];
        if ($result instanceof ToolCallResult) {
            $pendingcalls = array_map(
                fn(ToolCall $call) => $this->messageadapter->from_symfony_tool_call($call),
                $result->getContent(),
            );
        }

        $metadata = $result->getMetadata();
        $tokenusage = $metadata->get('token_usage');
        if (!$tokenusage instanceof TokenUsageInterface) {
            $tokenusage = null;
        }
        $finishreason = $metadata->get('finish_reason');

        return new agent_response(
            success: true,
            messages: $this->messageadapter->from_symfony($messages),
            pendingcalls: $pendingcalls,
            model: $tokenusage?->getModel() ?? $model->modelname,
            prompttokens: $tokenusage?->getPromptTokens(),
            completiontokens: $tokenusage?->getCompletionTokens(),
            finishreason: $finishreason === null ? null : (string) $finishreason,
        );
    }

    /**
     * Build a failed response from a backend exception.
     *
     * The error code is mapped to the core_ai error handlers, so the upstream
     * message is only exposed when debugging is enabled.
     *
     * @param Throwable $exception
     * @param message_bag $messages
     * @param model_definition $model
     * @return agent_response
     */
    public function from_exception(Throwable $exception, message_bag $messages, model_definition $model): agent_response {
        $errorcode = match (true) {
            $exception instanceof RateLimitExceededException => 429,
            $exception instanceof AuthenticationException => 401,
            $exception instanceof ModelNotFoundException => 404,
            $exception instanceof BadRequestException,
            $exception instanceof InvalidRequestException,
            $exception instanceof ContentFilterException,
            $exception instanceof ExceedContextSizeException => 400,
            $exception instanceof ServerException => $exception->getStatusCode() ?? 500,
            default => 500,
        };

        $error = factory::create($errorcode, $exception->getMessage());

        return new agent_response(
            success: false,
            messages: $messages,
            errorcode: $error->get_errorcode(),
            error: $error->get_error(),
            errormessage: $error->get_errormessage(),
            model: $model->modelname,
        );
    }
}
