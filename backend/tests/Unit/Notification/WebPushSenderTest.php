<?php

namespace Tests\Unit\Notification;

use App\Models\PushSubscription;
use App\Repositories\Contracts\PushSubscriptionRepositoryInterface;
use App\Services\Notification\WebPushSender;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Minishlink\WebPush\MessageSentReport;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Mockery;
use Tests\TestCase;

class WebPushSenderTest extends TestCase
{
    private function device(string $endpoint): PushSubscription
    {
        return new PushSubscription(['endpoint' => $endpoint, 'public_key' => 'p256dh', 'auth_token' => 'auth', 'content_encoding' => 'aes128gcm']);
    }

    private function report(string $endpoint, int $status): MessageSentReport
    {
        return new MessageSentReport(new Request('POST', $endpoint), new Response($status), $status < 300);
    }

    /** A sender whose WebPush client is the given mock. */
    private function sender(PushSubscriptionRepositoryInterface $repository, WebPush $client): WebPushSender
    {
        return new class($repository, $client) extends WebPushSender
        {
            public function __construct(PushSubscriptionRepositoryInterface $repository, private readonly WebPush $fake)
            {
                parent::__construct($repository);
            }

            protected function client(): WebPush
            {
                return $this->fake;
            }
        };
    }

    public function test_is_not_configured_without_vapid_keys(): void
    {
        config(['webpush.vapid.public_key' => null, 'webpush.vapid.private_key' => null]);
        $sender = new WebPushSender(Mockery::mock(PushSubscriptionRepositoryInterface::class));

        $this->assertFalse($sender->isConfigured());
        $this->assertNull($sender->publicKey());
    }

    public function test_sends_to_every_device_and_forgets_the_expired_ones(): void
    {
        config(['webpush.vapid.public_key' => 'public', 'webpush.vapid.private_key' => 'private']);
        $client = Mockery::mock(WebPush::class);
        $client->shouldReceive('queueNotification')->twice()->withArgs(
            fn (Subscription $s, string $body, array $options) => json_decode($body, true) === ['title' => 'Hi', 'url' => '/goals']
                && $options === ['topic' => 'goal-reminder'],
        );
        $client->shouldReceive('flush')->once()->andReturnUsing(function () {
            yield $this->report('https://push.example/ok', 201);
            yield $this->report('https://push.example/gone', 410);
        });
        $repository = Mockery::mock(PushSubscriptionRepositoryInterface::class);
        $repository->shouldReceive('deleteByEndpoints')->once()->with(['https://push.example/gone'])->andReturn(1);

        $this->sender($repository, $client)->send(
            [$this->device('https://push.example/ok'), $this->device('https://push.example/gone')],
            ['title' => 'Hi', 'url' => '/goals'],
            'goal-reminder',
        );
    }

    public function test_does_nothing_while_not_configured(): void
    {
        config(['webpush.vapid.public_key' => null]);
        $client = Mockery::mock(WebPush::class);
        $client->shouldNotReceive('queueNotification');

        $this->sender(Mockery::mock(PushSubscriptionRepositoryInterface::class), $client)
            ->send([$this->device('https://push.example/ok')], ['title' => 'Hi']);
    }
}
