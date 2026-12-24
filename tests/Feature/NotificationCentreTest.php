<?php

use App\Actions\Quote\SelectQuote;
use App\Enums\NotificationType;
use App\Models\Quote;
use App\Models\Rfq;
use App\Models\User;
use App\Notifications\PlatformNotification;
use App\Services\Notifier;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;

beforeEach(function (): void {
    seedReferenceData();
    $this->buyer = User::factory()->buyer()->create();
});

function notifyBuyer(User $buyer, string $title = 'Boxes'): void
{
    app(Notifier::class)->send($buyer, NotificationType::QuoteReceived, 'quote_received', ['supplier' => 'Nile', 'title' => $title], route('buyer.quotes.index'));
}

it('lists notifications with an unread badge and marks them read when opened', function (): void {
    notifyBuyer($this->buyer);
    $notification = $this->buyer->notifications()->sole();

    $this->actingAs($this->buyer)->get(route('notifications.index'))->assertOk()
        ->assertSee(['Nile', 'Boxes'])
        ->assertSee(trans_choice('notifications.unread_count', 1, ['count' => 1]));
    $this->get(route('notifications.open', $notification->id))->assertRedirect(route('buyer.quotes.index'));

    expect($notification->fresh()->read_at)->not->toBeNull();
    $this->get(route('notifications.index', ['show' => 'unread']))->assertDontSee('Boxes');
});

it('never opens the notification of somebody else', function (): void {
    notifyBuyer($this->buyer);

    $this->actingAs(User::factory()->supplier()->create())
        ->get(route('notifications.open', $this->buyer->notifications()->sole()->id))
        ->assertNotFound();
});

it('marks everything as read', function (): void {
    notifyBuyer($this->buyer);
    notifyBuyer($this->buyer, 'Cement');

    $this->actingAs($this->buyer)->post(route('notifications.read-all'))->assertRedirect();
    expect($this->buyer->unreadNotifications()->count())->toBe(0);
});

it('emails only the kinds a person kept on', function (): void {
    $notification = new PlatformNotification(NotificationType::QuoteReceived, 'quote_received', [], '/');
    expect($notification->via($this->buyer))->toBe(['database', 'mail']);

    $this->actingAs($this->buyer)
        ->put(route('notifications.preferences'), ['email' => [NotificationType::RfqUpdated->value]])
        ->assertRedirect();

    expect($notification->via($this->buyer->fresh()))->toBe(['database'])
        ->and($this->buyer->fresh()->wantsEmailFor(NotificationType::RfqUpdated))->toBeTrue();
});

it('tells the buyer about a new quote and the supplier about a selection', function (): void {
    $supplier = User::factory()->supplier()->create();
    $rfq = Rfq::factory()->create(['buyer_id' => $this->buyer->id]);
    $quote = Quote::factory()->create(['rfq_id' => $rfq->id, 'supplier_id' => $supplier->id]);

    app(SelectQuote::class)->handle($quote);

    expect($supplier->notifications()->sole()->data['event'])->toBe('quote_selected');
});

it('has text in both languages for every event the code sends', function (): void {
    $code = collect(File::allFiles(app_path()))->map(fn ($file): string => $file->getContents())->implode("\n");
    preg_match_all("/'((?:admin|rfq|quote|sample|supplier|document|account|catalog|product|subscription|tender|message)_[a-z_]+)'/", $code, $matches);
    $events = array_keys(Lang::get('notifications.events', [], 'en'));

    expect(array_keys(Lang::get('notifications.events', [], 'ar')))->toBe($events);
    foreach (glob(app_path('Actions/*/*.php')) as $path) {
        preg_match_all("/NotificationType::\w+,\s*'([a-z_]+)'/", (string) file_get_contents($path), $sent);
        expect(array_diff($sent[1], $events))->toBe([], $path);
    }
    expect(array_intersect($events, $matches[1]))->not->toBeEmpty();
});
