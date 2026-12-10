<?php

declare(strict_types=1);

namespace App\Tests;

use App\Config\AppConfig;
use App\Services\KitApiException;
use App\Services\KitService;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class KitServiceTest extends TestCase
{
    /**
     * @return array<int, array{key: string}>
     */
    private function allRequiredCustomFieldEntries(): array
    {
        $keys = [
            'date_of_birth', 'gender', 'love_card', 'life_card', 'wealth_card',
            'love_reading', 'life_reading', 'wealth_reading',
            'love_card_image', 'life_card_image', 'wealth_card_image',
            'sun_sign', 'sun_personal_life', 'sun_profession', 'sun_health',
            'sun_emotions', 'sun_travel', 'sun_luck', 'reading_member_url',
            'soul_card', 'soul_card_number', 'soul_card_theme', 'focus',
        ];

        return array_map(static fn (string $k): array => ['key' => $k], $keys);
    }

    private function kitConfig(): AppConfig
    {
        return TestAppConfig::make(
            tarotSource: 'local',
            sunSource: 'local',
            kitFormSubscribeVia: 'api',
        );
    }

    public function testEnsureCustomFieldsAndUpsertSubscriberSucceedOn200(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode(['custom_fields' => $this->allRequiredCustomFieldEntries()], JSON_THROW_ON_ERROR)),
            new Response(200, [], '{"subscriber":{"id":1}}'),
        ]);
        $client = new Client(['handler' => HandlerStack::create($mock)]);
        $kit = new KitService($this->kitConfig(), $client);

        $kit->ensureCustomFields();
        $kit->upsertSubscriber([
            'name' => 'Jane',
            'email' => 'vowabi3627@inraud.com',
            'dob' => '03/25/1990',
            'gender' => 'Female',
            'card1Name' => 'The Fool',
            'card2Name' => 'The Magician',
            'card3Name' => 'The High Priestess',
            'loveReading' => 'L',
            'lifeReading' => 'C',
            'wealthReading' => 'F',
            'loveCardImage' => 'https://example.com/1.png',
            'lifeCardImage' => 'https://example.com/2.png',
            'wealthCardImage' => 'https://example.com/3.png',
            'sunSign' => 'aries',
            'sunPersonalLife' => '',
            'sunProfession' => '',
            'sunHealth' => '',
            'sunEmotions' => '',
            'sunTravel' => '',
            'sunLuck' => '',
        ]);

        $this->assertSame(0, $mock->count());
    }

    public function testUpsertSubscriberThrowsKitApiExceptionOn401(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode(['custom_fields' => $this->allRequiredCustomFieldEntries()], JSON_THROW_ON_ERROR)),
            new Response(401, [], json_encode(['errors' => 'Unauthorized'], JSON_THROW_ON_ERROR)),
        ]);
        $client = new Client(['handler' => HandlerStack::create($mock)]);
        $kit = new KitService($this->kitConfig(), $client);

        $kit->ensureCustomFields();
        try {
            $kit->upsertSubscriber([
                'name' => 'Jane',
                'email' => 'vowabi3627@inraud.com',
                'dob' => '03/25/1990',
                'gender' => 'Female',
                'card1Name' => 'The Fool',
                'card2Name' => 'The Magician',
                'card3Name' => 'The High Priestess',
                'loveReading' => 'L',
                'lifeReading' => 'C',
                'wealthReading' => 'F',
                'loveCardImage' => 'https://example.com/1.png',
                'lifeCardImage' => 'https://example.com/2.png',
                'wealthCardImage' => 'https://example.com/3.png',
                'sunSign' => '',
                'sunPersonalLife' => '',
                'sunProfession' => '',
                'sunHealth' => '',
                'sunEmotions' => '',
                'sunTravel' => '',
                'sunLuck' => '',
            ]);
            $this->fail('Expected KitApiException');
        } catch (KitApiException $e) {
            $this->assertSame(401, $e->statusCode);
            $this->assertStringContainsString('401', $e->getMessage());
            $this->assertStringContainsString('Unauthorized', $e->getMessage());
        }
    }

    public function testTagSubscriberThrowsWhenAddToTagReturns422(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode(['subscriber' => ['id' => 7]], JSON_THROW_ON_ERROR)),
            new Response(200, [], json_encode([
                'tags' => [['id' => 42, 'name' => 'soul-mirror-leads']],
            ], JSON_THROW_ON_ERROR)),
            new Response(422, [], json_encode(['errors' => ['Email invalid']], JSON_THROW_ON_ERROR)),
        ]);
        $client = new Client(['handler' => HandlerStack::create($mock)]);
        $kit = new KitService($this->kitConfig(), $client);

        $this->expectException(KitApiException::class);
        $this->expectExceptionMessage('422');
        $kit->tagSubscriber('bad@', 'soul-mirror-leads');
    }

    public function testSubscribeLeadToConfiguredFormPostsToKitFormEndpoint(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode([
                'forms' => [['id' => 217, 'uid' => '87bff9e0cc', 'name' => 'Unlock']],
            ], JSON_THROW_ON_ERROR)),
            new Response(201, [], json_encode(['subscriber' => ['id' => 99]], JSON_THROW_ON_ERROR)),
        ]);
        $client = new Client(['handler' => HandlerStack::create($mock)]);
        $kit = new KitService($this->kitConfig(), $client);

        $kit->subscribeLeadToConfiguredForm('lead@example.com');

        $this->assertSame(0, $mock->count());
    }

    public function testSubscribeLeadToConfiguredFormAcceptsNumericFormId(): void
    {
        $mock = new MockHandler([
            new Response(201, [], json_encode(['subscriber' => ['id' => 99]], JSON_THROW_ON_ERROR)),
        ]);
        $config = TestAppConfig::make(kitFormUid: '217');
        $client = new Client(['handler' => HandlerStack::create($mock)]);
        $kit = new KitService($config, $client);

        $kit->subscribeLeadToConfiguredForm('lead@example.com');

        $this->assertSame(0, $mock->count());
    }

    /**
     * @return array<string, string>
     */
    private function upsertData(): array
    {
        return [
            'name' => 'Jane', 'email' => 'jane@example.com', 'dob' => '', 'gender' => 'Female',
            'card1Name' => 'A', 'card2Name' => 'B', 'card3Name' => 'C',
            'loveReading' => 'L', 'lifeReading' => 'C', 'wealthReading' => 'F',
            'loveCardImage' => '', 'lifeCardImage' => '', 'wealthCardImage' => '',
            'sunSign' => '', 'sunPersonalLife' => '', 'sunProfession' => '', 'sunHealth' => '',
            'sunEmotions' => '', 'sunTravel' => '', 'sunLuck' => '',
        ];
    }

    /**
     * @param list<array<string, mixed>> $history
     * @return array<string, mixed>
     */
    private function lastJsonBody(array $history): array
    {
        $req = end($history)['request'];

        return json_decode((string) $req->getBody(), true, 512, JSON_THROW_ON_ERROR);
    }

    public function testEnsureCustomFieldsCreatesMissingSoulCardAndFocusFields(): void
    {
        $existing = array_values(array_filter(
            $this->allRequiredCustomFieldEntries(),
            static fn (array $f): bool => !in_array($f['key'], ['soul_card', 'soul_card_number', 'soul_card_theme', 'focus'], true),
        ));
        $history = [];
        $stack = HandlerStack::create(new MockHandler([
            new Response(200, [], json_encode(['custom_fields' => $existing], JSON_THROW_ON_ERROR)),
            new Response(201, [], '{}'),
            new Response(201, [], '{}'),
            new Response(201, [], '{}'),
            new Response(201, [], '{}'),
        ]));
        $stack->push(Middleware::history($history));
        $kit = new KitService($this->kitConfig(), new Client(['handler' => $stack]));

        $kit->ensureCustomFields();

        $labels = [];
        foreach ($history as $entry) {
            if ($entry['request']->getMethod() === 'POST') {
                $labels[] = json_decode((string) $entry['request']->getBody(), true)['label'];
            }
        }
        $this->assertSame(['Soul Card', 'Soul Card Number', 'Soul Card Theme', 'Focus'], $labels);
    }

    public function testUpsertSubscriberSendsSoulCardAndFocus(): void
    {
        $history = [];
        $stack = HandlerStack::create(new MockHandler([new Response(200, [], '{"subscriber":{"id":1}}')]));
        $stack->push(Middleware::history($history));
        $kit = new KitService($this->kitConfig(), new Client(['handler' => $stack]));

        $kit->upsertSubscriber($this->upsertData() + [
            'soulCard' => 'Death',
            'soulCardNumber' => '13',
            'soulCardTheme' => 'An ending that makes room for something new',
            'focus' => 'debt',
        ]);

        $fields = $this->lastJsonBody($history)['fields'];
        $this->assertSame('Death', $fields['soul_card']);
        $this->assertSame('13', $fields['soul_card_number']);
        $this->assertSame('An ending that makes room for something new', $fields['soul_card_theme']);
        $this->assertSame('debt', $fields['focus']);
    }

    public function testUpsertSubscriberOmitsEmptyFocusSoOtherFunnelsNeverWipeIt(): void
    {
        $history = [];
        $stack = HandlerStack::create(new MockHandler([new Response(200, [], '{"subscriber":{"id":1}}')]));
        $stack->push(Middleware::history($history));
        $kit = new KitService($this->kitConfig(), new Client(['handler' => $stack]));

        $kit->upsertSubscriber($this->upsertData() + ['focus' => '']);

        $fields = $this->lastJsonBody($history)['fields'];
        $this->assertArrayNotHasKey('focus', $fields);
        $this->assertSame('', $fields['soul_card']);
        $this->assertSame('', $fields['soul_card_number']);
    }
}
