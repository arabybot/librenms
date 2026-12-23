<?php

declare(strict_types=1);

/**
 * ArabybotTest.php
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
 * @link       https://www.librenms.org
 *
 * @copyright  2026 ArabyBot
 */

namespace LibreNMS\Tests\Unit\Alert\Transports;

use App\Models\AlertTransport;
use App\Models\Device;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use LibreNMS\Alert\AlertData;
use LibreNMS\Alert\Transport;
use LibreNMS\Exceptions\AlertTransportDeliveryException;
use LibreNMS\Tests\TestCase;

final class ArabybotTest extends TestCase
{
    public function testAlertDelivery(): void
    {
        Http::fake(['app.arabybot.com/*' => Http::response(['success' => true, 'id' => 1, 'status' => 'accepted'])]);

        $this->assertTrue($this->transport('0020 (100) 123-4567')->deliverAlert($this->alert()));

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://app.arabybot.com/api/v1/messages/template'
            && $request->method() === 'POST'
            && $request->header('Authorization') === ['Bearer abk_test']
            && $request->data() === [
                'to' => '201001234567',
                'template' => 'server_alert',
                'language' => 'en',
                'variables' => ['Testing transport from LibreNMS', 'This is a test alert'],
            ]);
    }

    public function testMessageFitsAWhatsappTemplate(): void
    {
        Http::fake(['app.arabybot.com/*' => Http::response(['success' => true])]);

        $alert_data = $this->alert();
        $alert_data['msg'] = "\nDevice: core-sw1\r\n\r\nLoss:   20 %\tnow\n" . str_repeat('é', 700);
        $this->transport()->deliverAlert($alert_data);
        $alert_data['msg'] = '';
        $this->transport()->deliverAlert($alert_data);

        /** @var string[] $texts */
        $texts = Http::recorded()->map(fn (array $pair): string => $pair[0]->data()['variables'][1])->all();
        $this->assertStringStartsWith('Device: core-sw1; Loss: 20 % now; éé', $texts[0]);
        $this->assertSame(600, mb_strlen($texts[0]));
        $this->assertSame('-', $texts[1]);
    }

    public function testRefusedMessage(): void
    {
        Http::fake(['app.arabybot.com/*' => Http::response([
            'success' => false,
            'error_code' => 'INVALID_NUMBER',
            'message_en' => 'This is not a WhatsApp number.',
        ], 422)]);

        $this->expectException(AlertTransportDeliveryException::class);
        $this->expectExceptionMessageIsOrContains('This is not a WhatsApp number.');

        $this->transport()->deliverAlert($this->alert());
    }

    public function testUnconfirmedMessageIsNotAFailure(): void
    {
        Http::fake(['app.arabybot.com/*' => Http::response(['success' => false, 'error_code' => 'UNCERTAIN'], 202)]);

        $this->assertTrue($this->transport()->deliverAlert($this->alert()));
    }

    /**
     * @return array<string, mixed>
     */
    private function alert(): array
    {
        /** @var Device $mock_device */
        $mock_device = Device::factory()->make();

        return AlertData::testData($mock_device);
    }

    private function transport(string $number = '+20 100 123 4567'): Transport\Arabybot
    {
        return new Transport\Arabybot(new AlertTransport([
            'transport_config' => [
                'arabybot-key' => 'abk_test',
                'arabybot-to' => $number,
                'arabybot-template' => 'server_alert',
                'arabybot-language' => 'en',
            ],
        ]));
    }
}
