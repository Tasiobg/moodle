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

use core_ai\agent_request;
use core_ai\agent_response;
use core_ai\aimodel\model_definition;
use core_ai\backend\agent_backend;
use Symfony\AI\Agent\Agent;
use Symfony\AI\Agent\Exception\ExceptionInterface as agent_exception;
use Symfony\AI\Platform\Exception\ExceptionInterface as platform_exception;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface as http_exception;

/**
 * Agent backend that runs requests through Symfony AI.
 *
 * @package    core_ai
 * @copyright  2026 Tasio Bertomeu Gomez <tasio.bertomeu@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class symfony_agent_backend implements agent_backend {
    /**
     * Constructor.
     *
     * @param message_adapter $messageadapter
     * @param model_adapter $modeladapter
     * @param response_adapter $responseadapter
     */
    public function __construct(
        /** @var message_adapter */
        private readonly message_adapter $messageadapter,
        /** @var model_adapter */
        private readonly model_adapter $modeladapter,
        /** @var response_adapter */
        private readonly response_adapter $responseadapter,
    ) {
    }

    #[\Override]
    public function run(agent_request $request, model_definition $model): agent_response {
        $messages = $this->messageadapter->to_symfony($request->messages);

        try {
            $platform = $this->modeladapter->to_symfony_platform($model);
            $agent = new Agent($platform, $model->modelname);
            $result = $agent->call($messages, array_merge($model->options, $request->options))->getResult();
        } catch (agent_exception | platform_exception | http_exception $exception) {
            return $this->responseadapter->from_exception($exception, $request->messages, $model);
        }

        return $this->responseadapter->from_symfony($messages, $result, $model);
    }
}
