<?php

namespace App\Actions\Admin;

use App\Enums\NotificationType;
use App\Models\Message;
use App\Models\Quote;
use App\Models\Rfq;
use App\Services\Notifier;

class RemoveContent
{
    public function __construct(private Notifier $notifier) {}

    /**
     * Takes a request, quote or message down and tells whoever wrote it. The
     * row stays in the database, so the decision can be audited.
     */
    public function handle(Rfq|Quote|Message $content): void
    {
        match (true) {
            $content instanceof Rfq => $this->removeRfq($content),
            $content instanceof Quote => $this->removeQuote($content),
            $content instanceof Message => $this->removeMessage($content),
        };
    }

    private function removeRfq(Rfq $rfq): void
    {
        $rfq->delete();

        $this->notifier->send($rfq->buyer, NotificationType::RfqUpdated, 'rfq_removed', [
            'title' => $rfq->title,
        ], route('buyer.rfqs.index'));
    }

    private function removeQuote(Quote $quote): void
    {
        $quote->delete();

        $this->notifier->send($quote->supplier, NotificationType::QuoteUpdated, 'quote_removed', [
            'title' => $quote->rfq()->withTrashed()->value('title'),
        ], route('supplier.quotes.index'));
    }

    private function removeMessage(Message $message): void
    {
        $message->update(['is_removed' => true]);

        $sender = $message->sender;

        if ($sender === null) {
            return;
        }

        $this->notifier->send(
            $sender,
            $sender->isSupplier() ? NotificationType::QuoteUpdated : NotificationType::RfqUpdated,
            'message_removed',
            [],
            route($sender->isSupplier() ? 'supplier.chats.show' : 'buyer.chats.show', $message->conversation_id),
        );
    }
}
