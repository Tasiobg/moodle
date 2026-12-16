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
use Closure;
use context_system;
use core\di;
use core_ai\agent_request;
use core_ai\agent_response;
use core_ai\aimodel\model_capability;
use core_ai\aimodel\model_definition;
use core_ai\local\agent;
use core_ai\message\message;
use core_ai\message\message_bag;
use core_ai\message\role;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\AI\Platform\Exception\AuthenticationException;
use Symfony\AI\Platform\Exception\BadRequestException;
use Symfony\AI\Platform\Exception\ContentFilterException;
use Symfony\AI\Platform\Exception\ExceedContextSizeException;
use Symfony\AI\Platform\Exception\InvalidRequestException;
use Symfony\AI\Platform\Exception\ModelNotFoundException;
use Symfony\AI\Platform\Exception\RateLimitExceededException;
use Symfony\AI\Platform\Exception\ServerException;
use Symfony\AI\Platform\FinishReason\FinishReason;
use Symfony\AI\Platform\FinishReason\FinishReasonCase;
use Symfony\AI\Platform\Result\TextResult;
use Symfony\AI\Platform\Result\ToolCall;
use Symfony\AI\Platform\Result\ToolCallResult;
use Symfony\AI\Platform\Test\MockPlatformFactory;
use Symfony\AI\Platform\TokenUsage\TokenUsage;
use Throwable;

/**
 * Tests for the Symfony agent backend and response adapter.
 *
 * @package    core_ai
 * @copyright  2026 Tasio Bertomeu Gomez <tasio.bertomeu@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(symfony_agent_backend::class)]
#[CoversClass(response_adapter::class)]
#[CoversClass(agent::class)]
final class symfony_agent_backend_test extends advanced_testcase {
    /**
     * Run a request through the internal agent using a mock platform.
     *
     * @param Closure $script Returns the platform result, or throws.
     * @param message_bag|null $messages The request messages, or the default test conversation.
     * @return agent_response
     */
    private function run_agent(Closure $script, ?message_bag $messages = null): agent_response {
        di::get(model_adapter::class)->add_platform_factory(
            'mock',
            fn(): object => MockPlatformFactory::createPlatform($script),
        );
        $request = new agent_request(
            messages: $messages ?? new message_bag(message::for_system('Be brief.'), message::of_user('Question')),
            tools: [],
            context: context_system::instance(),
            userid: 2,
        );
        $model = new model_definition('mock-model', 'mock', [model_capability::OUTPUT_TEXT]);

        return di::get(agent::class)->run($request, $model);
    }

    /**
     * Test a text answer is returned with the conversation and metadata.
     */
    public function test_run_text_result(): void {
        $response = $this->run_agent(function (): TextResult {
            $result = new TextResult('Answer');
            $result->getMetadata()->add('token_usage', new TokenUsage(promptTokens: 12, completionTokens: 34, model: 'mock-1'));
            $result->getMetadata()->add('finish_reason', new FinishReason(FinishReasonCase::STOP, 'stop'));
            return $result;
        });

        $this->assertTrue($response->success);
        $this->assertSame('Answer', $response->get_text());
        $this->assertSame('Question', $response->messages->get_last_user_text());
        $this->assertCount(3, $response->messages);
        $this->assertSame('mock-1', $response->model);
        $this->assertSame(12, $response->prompttokens);
        $this->assertSame(34, $response->completiontokens);
        $this->assertSame('stop', $response->finishreason);
        $this->assertSame([], $response->pendingcalls);
    }

    /**
     * Test tool calls left unresolved by the backend are returned as pending calls.
     */
    public function test_run_tool_call_result(): void {
        $response = $this->run_agent(fn(): ToolCallResult => new ToolCallResult([new ToolCall('call1', 'get_data', ['id' => 3])]));

        $this->assertTrue($response->success);
        $this->assertNull($response->get_text());
        $this->assertCount(1, $response->pendingcalls);
        $this->assertSame('get_data', $response->pendingcalls[0]->name);
        $this->assertSame(['id' => 3], $response->pendingcalls[0]->arguments);
        $this->assertSame('call1', $response->messages->get_last(role::ASSISTANT)->toolcalls[0]->id);
        $this->assertSame('mock-model', $response->model);
    }

    /**
     * Test service errors become failed responses instead of exceptions.
     *
     * @param Throwable $exception
     * @param int $expectedcode
     * @param string $expecteddescription
     */
    #[DataProvider('service_error_provider')]
    public function test_run_service_error(Throwable $exception, int $expectedcode, string $expecteddescription): void {
        global $CFG;

        $this->resetAfterTest();
        $CFG->debug = DEBUG_DEVELOPER;

        $response = $this->run_agent(fn(): never => throw $exception);

        $this->assertFalse($response->success);
        $this->assertSame($expectedcode, $response->errorcode);
        $this->assertSame("{$expectedcode}: {$expecteddescription}", $response->error);
        $this->assertSame($exception->getMessage(), $response->errormessage);
        $this->assertSame('mock-model', $response->model);
        $this->assertCount(2, $response->messages);
        $this->assertNull($response->get_text());
    }

    /**
     * Test a failed attempt does not return text from an earlier assistant turn.
     */
    public function test_run_failed_attempt_with_history_has_no_text(): void {
        $messages = new message_bag(
            message::of_user('previous question'),
            message::of_assistant('previous answer'),
            message::of_user('new question'),
        );

        $response = $this->run_agent(
            fn(): never => throw new RateLimitExceededException(),
            $messages,
        );

        $this->assertFalse($response->success);
        $this->assertNull($response->get_text());
        $this->assertSame('previous answer', $response->messages->get_last(role::ASSISTANT)->content);
    }

    /**
     * Test an empty upstream message still produces a non-empty error name.
     */
    public function test_run_service_error_with_empty_message_has_error_name(): void {
        $response = $this->run_agent(fn(): never => throw new AuthenticationException());

        $this->assertFalse($response->success);
        $this->assertSame(401, $response->errorcode);
        $this->assertNotSame('', $response->error);
    }

    /**
     * Test upstream error details are hidden when debugging is off.
     */
    public function test_run_service_error_hides_details_in_production(): void {
        global $CFG;

        $this->resetAfterTest();
        $CFG->debug = DEBUG_NORMAL;

        $response = $this->run_agent(fn(): never => throw new RateLimitExceededException(
            errorMessage: 'Sensitive upstream detail',
        ));

        $this->assertFalse($response->success);
        $this->assertSame(429, $response->errorcode);
        $this->assertSame(get_string('error:429', 'core_ai'), $response->error);
        $this->assertSame(get_string('error:429:upstreamless', 'core_ai'), $response->errormessage);
        $this->assertStringNotContainsString('Sensitive upstream detail', $response->error);
        $this->assertStringNotContainsString('Sensitive upstream detail', $response->errormessage);
    }

    /**
     * Data provider for service errors.
     *
     * @return array<string, array{0: Throwable, 1: int, 2: string}>
     */
    public static function service_error_provider(): array {
        return [
            'bad request' => [new BadRequestException('Bad request'), 400, 'Bad request'],
            'invalid request' => [new InvalidRequestException('Invalid request'), 400, 'Bad request'],
            'content filter' => [new ContentFilterException('Content filtered'), 400, 'Bad request'],
            'context size' => [new ExceedContextSizeException('Context too large'), 400, 'Bad request'],
            'authentication' => [new AuthenticationException('Unauthorised'), 401, 'Unauthorised'],
            'model not found' => [new ModelNotFoundException('Model not found'), 404, 'Not found'],
            'rate limit' => [new RateLimitExceededException(errorMessage: 'Rate limited'), 429, 'Too many requests'],
            'server error' => [new ServerException(503, 'Server error'), 503, 'Service unavailable'],
            'bad gateway' => [new ServerException(502, 'Bad gateway'), 502, 'Bad gateway'],
            'gateway timeout' => [new ServerException(504, 'Gateway timeout'), 504, 'Gateway timeout'],
            'server error without status' => [new ServerException(errorMessage: 'Server error'), 500, 'Internal server error'],
        ];
    }
}
