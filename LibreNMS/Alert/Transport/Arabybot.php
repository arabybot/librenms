<?php

/**
 * LibreNMS ArabyBot alerting transport: WhatsApp messages from the company's own number
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 *
 * @link        https://www.librenms.org
 *
 * @copyright   2026 ArabyBot
 * @license     GPL
 */

namespace LibreNMS\Alert\Transport;

use Illuminate\Support\Str;
use LibreNMS\Alert\Transport;
use LibreNMS\Exceptions\AlertTransportDeliveryException;
use LibreNMS\Util\Http;

class Arabybot extends Transport
{
    protected string $name = 'ArabyBot (WhatsApp)';

    /**
     * @param  array<string, mixed>  $alert_data
     */
    public function deliverAlert(array $alert_data): bool
    {
        $data = [
            'to' => preg_replace('/^00|\D/', '', trim($this->config['arabybot-to'])),
            'template' => $this->config['arabybot-template'],
            'language' => $this->config['arabybot-language'],
            'variables' => [
                $this->oneLine($alert_data['title'], 120),
                $this->oneLine($alert_data['msg'], 600),
            ],
        ];

        $res = Http::client()
            ->withToken($this->config['arabybot-key'])
            ->acceptJson()
            ->post('https://app.arabybot.com/api/v1/messages/template', $data);

        // 202: WhatsApp did not confirm in time. The message may have arrived, so it must not be sent again.
        if ($res->status() === 202 || $res->json('success') === true) {
            return true;
        }

        throw new AlertTransportDeliveryException(
            $alert_data,
            $res->status(),
            $res->json('message_en') ?? $res->body(),
            $alert_data['msg'],
            $data
        );
    }

    /**
     * WhatsApp refuses line breaks, tabs and long runs of spaces inside the variable of a template.
     */
    private function oneLine(string $text, int $max): string
    {
        $text = preg_replace('/\s*\R\s*/u', '; ', trim($text));

        return Str::limit(Str::squish($text), $max - 1, '…') ?: '-';
    }

    /**
     * @return array<string, mixed>
     */
    public static function configTemplate(): array
    {
        return [
            'config' => [
                [
                    'title' => 'Send Key',
                    'name' => 'arabybot-key',
                    'descr' => 'The send key from Developer tools in ArabyBot',
                    'type' => 'password',
                ],
                [
                    'title' => 'WhatsApp Number',
                    'name' => 'arabybot-to',
                    'descr' => 'The number to alert, with its country code. Add one transport for each person',
                    'type' => 'text',
                ],
                [
                    'title' => 'Template',
                    'name' => 'arabybot-template',
                    'descr' => 'An approved message template with two variables: the title of the alert and its text',
                    'type' => 'text',
                    'default' => 'server_alert',
                ],
                [
                    'title' => 'Template Language',
                    'name' => 'arabybot-language',
                    'descr' => 'The language code of the template, such as en or ar',
                    'type' => 'text',
                    'default' => 'en',
                ],
            ],
            'validation' => [
                'arabybot-key' => 'required|string',
                'arabybot-to' => ['required', 'string', 'regex:/^\+?[\d ()-]{8,25}$/'],
                'arabybot-template' => 'required|string',
                'arabybot-language' => 'required|string',
            ],
        ];
    }
}
