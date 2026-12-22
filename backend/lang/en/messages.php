<?php

return [

    'errors' => [
        'validation' => 'The given data was invalid.',
        'unauthenticated' => 'Please log in first.',
        'forbidden' => 'You are not allowed to perform this action.',
        'model_not_found' => 'The requested item was not found.',
        'route_not_found' => 'The requested URL was not found.',
        'method_not_allowed' => 'Method not allowed.',
        'too_many_requests' => 'Too many attempts. Please try again later.',
        'invalid_signature' => 'The link is invalid or has expired.',
        'server_error' => 'Something went wrong. Please try again later.',
    ],

    'otp' => [
        'sms' => 'Your verification code is :code. It is valid for :minutes minutes. Do not share it.',
        'sent' => 'A verification code has been sent to your phone.',
        'invalid' => 'The verification code is invalid or has expired.',
        'number_not_supported' => 'We cannot text this number. Use a Libyana or Almadar number (091, 092, 093 or 094).',
        'unavailable' => 'We could not send the verification code right now. Try again shortly or contact customer service.',
    ],

    'auth' => [
        'logged_in' => 'Logged in successfully.',
        'logged_out' => 'Logged out successfully.',
        'registered' => 'Account created successfully.',
        'phone_taken' => 'This phone number is already registered.',
        'account_disabled' => 'This account is disabled. Please contact customer service.',
        'invalid_credentials' => 'Invalid phone number or password.',
        'reset_code_sent' => 'If this number is registered, a verification code will arrive by SMS shortly.',
        'password_reset' => 'Password changed and you are signed in.',
        'password_changed' => 'Password changed.',
        'staff_code_sent' => 'We texted a verification code to your phone; enter it to finish signing in.',
        'staff_challenge_expired' => 'This sign-in attempt has expired. Sign in again.',
        'current_password_wrong' => 'The current password is incorrect.',
    ],

    'payment' => [
        'started' => 'Payment created. Complete it on the payment provider page.',
        'otp_sent' => 'We sent a code to your phone. Enter it to complete the payment.',
        'paid' => 'Payment successful. Your policy is active.',
        'declined' => 'The payment did not go through. You can try again.',
        'processing' => 'Confirming the payment; your policy will update in a moment.',
        'phone_required' => 'Enter the phone number registered with the payment service.',
        'method_unavailable' => 'The selected payment method is not available right now.',
        'amount_out_of_range' => 'The amount is outside the limits of this payment method (:min - :max LYD).',
        'otp_invalid' => 'Wrong code. Please try again.',
        'otp_not_supported' => 'This payment does not use a code.',
        'not_pending' => 'This payment is no longer pending. Start a new one.',
        'provider_error' => 'The payment service declined the request. Check the details and try again.',
        'provider_unavailable' => 'The payment service is not available right now. Please try again shortly.',
    ],

    'customer' => [
        'blocked' => 'Customer account blocked.',
        'activated' => 'Customer account activated.',
    ],

    'pricing' => [
        'saved' => 'Pricing saved.',
        'deleted' => 'Band deleted.',
        'overlap' => 'This band overlaps an existing band (:min - :max).',
    ],

    'profile' => [
        'documents_uploaded' => 'Documents uploaded successfully.',
        'updated' => 'Your personal information was saved.',
    ],

    'vehicle' => [
        'created' => 'Vehicle added successfully.',
        'updated' => 'Vehicle updated successfully.',
        'deleted' => 'Vehicle deleted successfully.',
        'not_owner' => 'This vehicle is not registered to you.',
        'locked_by_policy' => 'A vehicle with an active or pending policy cannot be modified.',
        'has_policies' => 'A vehicle with insurance policies cannot be deleted.',
        'details_missing' => 'Vehicle details are incomplete. Complete the owner and registration details in Vehicles, then try again.',
    ],

    'regulator' => [
        'unknown_class' => 'This vehicle class is not in the authority\'s list. Choose the class again.',
        'tonnage_required' => 'Enter the load in tons for this kind of vehicle.',
        'unavailable' => 'The Insurance Supervisory Authority\'s system cannot be reached right now. Try again shortly.',
        'busy' => 'The authority\'s system is busy. Try again in a minute.',
        'pool_empty' => 'Issuing policies is paused for now. Please contact customer service.',
        'issuing' => 'Payment received; the policy is being issued by the authority and will be active within minutes.',
        'retry_started' => 'Issuing was tried again.',
        'not_issuing' => 'This policy is not being issued.',
        'unknown_outcome' => 'The authority did not answer the last attempt. Retry to check it before cancelling.',
        'cancelled' => 'The policy was cancelled at the authority and the amount marked for refund.',
        'cancel_not_allowed' => 'This policy cannot be cancelled at the authority.',
        'cancel_grace_over' => 'The authority\'s cancellation window is over (:hours hours after issuing).',
        'not_linked' => 'The link with the authority is not switched on.',
    ],

    'euroassist' => [
        'unavailable' => 'The travel policy system cannot be reached right now. Please try again shortly.',
        'refused' => 'The travel policy system refused the details: :message',
        'no_price' => "The travel policy system has no price for this trip (zone, length of stay or traveller's age). Please contact the branch.",
        'latin_names' => 'Write the name in English letters, as in the passport.',
        'latin_names_required' => 'Write the name and surname in English letters, as in the passport, for: :names',
        'details_missing' => "Complete the traveller's details (gender, nationality and passport number) for: :names",
        'nationality_not_listed' => 'Travel insurance cannot be issued online for the nationality of :names. Please contact the branch.',
        'issuing' => 'Paid. The policy is being issued by the travel policy system and will be valid within minutes.',
        'retry_started' => 'Issuing was tried again.',
        'not_issuing' => 'This policy is not being issued.',
        'refunded' => 'The policy was cancelled and the amount marked for refund.',
        'not_linked' => 'The link with the travel policy system is off.',
    ],

    'quote' => [
        'coverage_inactive' => 'The selected coverage type is not available.',
        'missing_factor' => 'No pricing factor is configured for (:factor) with value :value. Please contact customer service.',
    ],

    'person' => [
        'created' => 'Person added.',
        'updated' => 'Person updated.',
        'deleted' => 'Person deleted.',
        'not_owner' => 'This person is not registered in your account.',
    ],

    'request' => [
        'created' => 'Your request was sent. A company employee will contact you.',
        'cancelled' => 'Request cancelled.',
        'replied' => 'Reply saved.',
        'not_owner' => 'This request is not registered in your name.',
        'closed' => 'This request is closed and cannot be changed.',
        'invalid_status' => 'The request cannot be moved to this status.',
        'instant_product' => 'This product is issued directly in the app, without a request.',
    ],

    'travel' => [
        'no_rate' => 'There is no price for this destination and duration. Choose another duration or contact customer service.',
        'passport_required' => 'Please add a passport number before issuing: :names',
    ],

    'policy' => [
        'created' => 'Policy created. Please complete the payment to activate it.',
        'cancelled' => 'Policy cancelled.',
        'payment_confirmed' => 'Payment confirmed and policy activated.',
        'not_owner' => 'This policy is not registered to you.',
        'not_active' => 'The policy document is available only after activation.',
        'not_pending' => 'This policy is not awaiting payment.',
        'kyc_required' => 'Complete your personal information (national number, identity document and driving license images) before issuing a policy.',
        'overlap' => 'This vehicle already has an active or pending policy for the same period.',
        'starts_at' => 'The policy is issued; cover begins at :time on :date.',
    ],

];
