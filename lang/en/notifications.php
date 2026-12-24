<?php

return [
    'title' => 'Notifications',
    'unread' => 'Unread',
    'unread_count' => '{1} 1 unread notification|[2,*] :count unread notifications',
    'mark_all_read' => 'Mark all as read',
    'all_read' => 'All notifications marked as read',
    'empty' => 'No notifications yet',
    'empty_unread' => 'You are all caught up',
    'email_preferences' => 'Email notifications',
    'email_preferences_hint' => 'Everything always reaches you inside the platform. Choose what should also come by email.',
    'preferences_saved' => 'Email preferences saved',
    'greeting' => 'Hello :name,',
    'open' => 'View details',
    'mail_footer' => 'You can change email notifications from the notifications page in your account.',
    'events' => [
        'rfq_matching' => [
            'title' => 'A new request suits you',
            'body' => '“:title” in :category, :governorate. Send your quote before the deadline.',
        ],
        'rfq_addressed_to_you' => [
            'title' => 'A buyer asked you for a quote',
            'body' => 'The request “:title” is addressed to you alone.',
        ],
        'rfq_deadline_passed' => [
            'title' => 'Your request has closed',
            'body' => 'The deadline for “:title” has passed. Review the quotes you received and pick one.',
        ],
        'rfq_removed' => [
            'title' => 'Your request was removed',
            'body' => 'Our team removed “:title” because it breaks the publishing rules.',
        ],
        'quote_received' => [
            'title' => 'New quote',
            'body' => ':supplier sent a quote for “:title”.',
        ],
        'quote_rejected' => [
            'title' => 'Your quote was declined',
            'body' => 'The buyer declined your quote for “:title”. The reason is on your quotes page.',
        ],
        'quote_selected' => [
            'title' => 'Your quote was selected',
            'body' => 'The buyer selected your quote for “:title”. Open the chat to settle the details.',
        ],
        'quote_not_selected' => [
            'title' => 'Another quote was selected',
            'body' => 'The buyer selected another quote for “:title”.',
        ],
        'quote_removed' => [
            'title' => 'Your quote was removed',
            'body' => 'Our team removed your quote for “:title” because it breaks the publishing rules.',
        ],
        'message_removed' => [
            'title' => 'One of your messages was removed',
            'body' => 'Our team removed a message you sent because it breaks the platform rules.',
        ],
        'sample_requested' => [
            'title' => 'The buyer wants a sample',
            'body' => 'The buyer wants a sample before deciding on “:title”. Accept or decline on your quotes page.',
        ],
        'sample_accepted' => [
            'title' => 'Sample accepted',
            'body' => ':supplier agreed to provide a sample for “:title”.',
        ],
        'sample_declined' => [
            'title' => 'Sample unavailable',
            'body' => ':supplier cannot provide a sample for “:title”.',
        ],
        'supplier_matched' => [
            'title' => 'A new supplier suits your request',
            'body' => ':supplier joined the platform and can quote on “:title”.',
        ],
        'document_accepted' => [
            'title' => 'Document accepted',
            'body' => 'Our team reviewed and accepted your :document.',
        ],
        'document_rejected' => [
            'title' => 'A document needs replacing',
            'body' => 'Your :document was not accepted. The note from our team is on your documents page.',
        ],
        'account_verified' => [
            'title' => 'Your account is verified',
            'body' => 'Your page now shows the verified badge, and you can start quoting.',
        ],
        'account_rejected' => [
            'title' => 'Your account was not verified',
            'body' => 'Read the note on your documents page, then upload what is needed.',
        ],
        'account_pending' => [
            'title' => 'Your account is under review',
            'body' => 'Our team is reviewing your company and will let you know the result.',
        ],
        'catalog_approved' => [
            'title' => 'Catalogue approved',
            'body' => 'Your catalogue is now on your public page.',
        ],
        'catalog_hidden' => [
            'title' => 'Catalogue hidden',
            'body' => 'Your catalogue is no longer on your public page. Make sure it has no contact details, then upload it again.',
        ],
        'product_hidden' => [
            'title' => 'One of your products was hidden',
            'body' => 'Our team hid “:product” from the site.',
        ],
        'product_restored' => [
            'title' => 'Your product is back on the site',
            'body' => 'Our team made “:product” visible again.',
        ],
        'subscription_started' => [
            'title' => 'Your subscription is active',
            'body' => 'Your “:plan” plan runs until :date.',
        ],
        'subscription_expiring' => [
            'title' => 'Your subscription ends soon',
            'body' => 'Your subscription ends on :date. Renew it to keep your chats and buyer details.',
        ],
        'tender_status_changed' => [
            'title' => 'Tender application update',
            'body' => 'Your application for tender :number is now: :status.',
        ],
        'admin_buyer_registered' => [
            'title' => 'New buyer',
            'body' => ':company registered as a buyer.',
        ],
        'admin_supplier_registered' => [
            'title' => 'New supplier awaiting verification',
            'body' => ':company registered as a supplier.',
        ],
        'admin_document_uploaded' => [
            'title' => 'New document to review',
            'body' => ':company uploaded: :document.',
        ],
        'admin_catalog_uploaded' => [
            'title' => 'New catalogue to review',
            'body' => ':company uploaded a catalogue. Check it before it goes public.',
        ],
        'admin_subscription_started' => [
            'title' => 'New subscription',
            'body' => ':company started the “:plan” plan.',
        ],
        'admin_tender_applied' => [
            'title' => 'New tender application',
            'body' => ':company applied for tender :number.',
        ],
        'admin_rfq_published' => [
            'title' => 'New purchase request',
            'body' => '“:title” was published as :reference.',
        ],
        'admin_product_discounted' => [
            'title' => 'New product discount',
            'body' => ':company cut the price of “:product” by :percent%.',
        ],
    ],
];
