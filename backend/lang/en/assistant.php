<?php

// Business assistant fallbacks (ADR-017). Shown instead of an answer that couldn't be checked.
return [
    'unverified' => 'I couldn’t match every figure in my answer to your data, so I’m not showing it. The reports I used are linked below.',
    'refused' => 'I can’t help with that. Ask me about your salon’s bookings, sales, customers or team.',
    'empty' => 'I don’t have an answer for that yet. Try asking about a specific period, like this month’s revenue or last week’s bookings.',
    'not_allowed' => 'You don’t have access to the assistant.',
];
