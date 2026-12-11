<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Models\Donation;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\PaymentAttempt;
use App\Models\User;
use App\Services\Payments\StripeService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Stripe\Exception\ApiErrorException;

class DonationController extends Controller
{
    // 1. Display Authenticated User Donations
    public function index(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:255',

            'payment_status' => [
                'nullable',
                Rule::in(Donation::STATUSES),
            ],

            'payment_method' => 'nullable|string|max:50',

            'currency' => 'nullable|string|max:10',

            'min_amount' => 'nullable|numeric|min:0',

            'max_amount' => [
                'nullable',
                'numeric',
                'min:0',
                Rule::when(
                    $request->filled('min_amount'),
                    ['gte:min_amount']
                ),
            ],

            'date_from' => 'nullable|date_format:Y-m-d',

            'date_to' => [
                'nullable',
                'date_format:Y-m-d',
                Rule::when(
                    $request->filled('date_from'),
                    ['after_or_equal:date_from']
                ),
            ],

            'sort_by' => [
                'nullable',
                Rule::in([
                    'id',
                    'amount',
                    'created_at',
                    'updated_at',
                ]),
            ],

            'sort_order' => [
                'nullable',
                Rule::in([
                    'asc',
                    'desc',
                ]),
            ],

            'page' => 'nullable|integer|min:1',

            'per_page' => 'nullable|integer|min:1|max:100',
        ]);


        // Only Authenticated User Donations
        $query = Donation::query()
            ->withExists(['paymentAttempts as has_checkout_session' => fn ($attempt) => $attempt
                ->where('provider', PaymentAttempt::PROVIDER_STRIPE)
                ->whereNull('payment_id')->whereNotNull('stripe_checkout_session_id')])
            ->where(
                'user_id',
                $request->user()->id
            );


        // Search
        if ($request->filled('search')) {

            $search = $request->search;

            $query->where(
                'transaction_reference',
                'like',
                "%{$search}%"
            );

        }


        // Payment Status Filter
        if ($request->filled('payment_status')) {

            $query->where(
                'payment_status',
                $request->payment_status
            );

        }


        // Payment Method Filter
        if ($request->filled('payment_method')) {

            $query->where(
                'payment_method',
                $request->payment_method
            );

        }


        // Currency Filter
        if ($request->filled('currency')) {

            $query->where(
                'currency',
                $request->currency
            );

        }


        // Minimum Amount Filter
        if ($request->filled('min_amount')) {

            $query->where(
                'amount',
                '>=',
                $request->min_amount
            );

        }


        // Maximum Amount Filter
        if ($request->filled('max_amount')) {

            $query->where(
                'amount',
                '<=',
                $request->max_amount
            );

        }


        // Start Date Filter
        if ($request->filled('date_from')) {

            $query->whereDate(
                'created_at',
                '>=',
                $request->date_from
            );

        }


        // End Date Filter
        if ($request->filled('date_to')) {

            $query->whereDate(
                'created_at',
                '<=',
                $request->date_to
            );

        }


        // Sorting
        $sortBy = $request->input('sort_by')
            ?? 'created_at';

        $sortOrder = $request->input('sort_order')
            ?? 'desc';

        $query->orderBy(
            $sortBy,
            $sortOrder
        );

        if ($sortBy !== 'id') {

            $query->orderByDesc('id');

        }


        // Pagination
        $donations = $query
            ->paginate(
                $request->integer('per_page', 10)
            )
            ->withQueryString();


        return response()->json([
            'success' => true,

            'message' => 'Donations retrieved successfully',

            'data' => $donations,

        ], 200);
    }




    // 2. Display Specific User Donation
    public function show(Request $request, $id)
    {
        $donation = Donation::query()
            ->where(
                'user_id',
                $request->user()->id
            )
            ->where('id', $id)
            ->first();


        if (!$donation) {

            return response()->json([
                'success' => false,

                'message' => 'Donation not found',

                'data' => null,

            ], 404);

        }


        return response()->json([
            'success' => true,

            'message' => 'Donation retrieved successfully',

            'data' => $donation,

        ], 200);
    }




    // 3. Authenticated User Donation Statistics
    public function statistics(Request $request)
    {
        $query = Donation::query()
            ->where(
                'user_id',
                $request->user()->id
            );


        // Total Donation Transactions
        $totalDonations = (clone $query)->count();


        // Donations Grouped By Status
        $statusCounts = (clone $query)
            ->selectRaw(
                'payment_status, COUNT(*) as total'
            )
            ->groupBy('payment_status')
            ->pluck(
                'total',
                'payment_status'
            );


        $byStatus = [];

        foreach (Donation::STATUSES as $status) {

            $byStatus[$status] = (int) $statusCounts
                ->get($status, 0);

        }


        // Successful Donations
        $paidDonations = (clone $query)
            ->where(
                'payment_status',
                Donation::STATUS_PAID
            )
            ->count();


        // Paid Amounts Grouped By Currency
        $donatedAmounts = (clone $query)
            ->where(
                'payment_status',
                Donation::STATUS_PAID
            )
            ->selectRaw('
                currency,
                COUNT(*) as donations_count,
                SUM(amount) as total_amount,
                ROUND(AVG(amount), 2) as average_amount,
                MAX(amount) as highest_amount
            ')
            ->groupBy('currency')
            ->orderBy('currency')
            ->get();


        // Refunded Amounts Grouped By Currency
        $refundedAmounts = (clone $query)
            ->where(
                'payment_status',
                Donation::STATUS_REFUNDED
            )
            ->selectRaw('
                currency,
                COUNT(*) as donations_count,
                SUM(amount) as total_amount
            ')
            ->groupBy('currency')
            ->orderBy('currency')
            ->get();


        // Paid Donations This Month
        $thisMonthDonations = (clone $query)
            ->where(
                'payment_status',
                Donation::STATUS_PAID
            )
            ->whereYear(
                'created_at',
                now()->year
            )
            ->whereMonth(
                'created_at',
                now()->month
            )
            ->count();


        return response()->json([
            'success' => true,

            'message' => 'Donation statistics retrieved successfully',

            'data' => [

                'total_donations' => $totalDonations,

                'successful_donations' => $paidDonations,

                'by_status' => $byStatus,

                'donated_amounts' => $donatedAmounts,

                'refunded_amounts' => $refundedAmounts,

                'this_month_donations' => $thisMonthDonations,

            ],

        ], 200);
    }




    // 4. Display User Payment Methods History
    public function paymentMethods(Request $request)
    {
        $methods = Donation::query()
            ->where(
                'user_id',
                $request->user()->id
            )
            ->selectRaw('
                payment_method,
                currency,
                payment_status,
                COUNT(*) as donations_count,
                SUM(amount) as total_amount
            ')
            ->groupBy(
                'payment_method',
                'currency',
                'payment_status'
            )
            ->orderBy('payment_method')
            ->orderBy('currency')
            ->orderBy('payment_status')
            ->get();


        return response()->json([
            'success' => true,

            'message' => 'Payment methods retrieved successfully',

            'data' => $methods,

        ], 200);
    }


    public function confirm(Request $request, StripeService $stripe)
    {
        $input = $request->validate([
            'session_id' => ['required_without:donation_id', 'prohibits:donation_id', 'string', 'max:255', 'regex:/^cs_test_[A-Za-z0-9]+$/D'],
            'donation_id' => ['required_without:session_id', 'integer', 'min:1'],
        ]);
        $owner = $request->user()->id;
        $query = PaymentAttempt::query()
            ->where('provider', PaymentAttempt::PROVIDER_STRIPE)->whereNull('payment_id')
            ->whereNotNull('stripe_checkout_session_id')
            ->whereHas('donation', fn ($q) => $q->where('user_id', $owner));

        if (isset($input['session_id'])) {
            $query->where('stripe_checkout_session_id', $input['session_id']);
        } else {
            $query->where('donation_id', $input['donation_id']);
        }
        $attempt = $query->latest('id')->firstOrFail();
        abort_if(isset($input['session_id']) && $input['session_id'] !== $attempt->stripe_checkout_session_id, 404);
        try {
            $session = $stripe->retrieveCheckoutSession($attempt->stripe_checkout_session_id, true);
            if ($session->id !== $attempt->stripe_checkout_session_id) {
                throw new \LogicException('Unexpected checkout session.');
            }
            $donation = $stripe->reconcileDonation($session, $attempt->id, $owner);
        } catch (ApiErrorException $error) {
            return response()->json(['success' => false, 'message' => 'Confirmation temporarily unavailable'], 503);
        } catch (\LogicException $error) {
            return response()->json(['success' => false, 'message' => 'Unable to verify checkout details'], 409);
        }

        return response()->json(['success' => true, 'data' => [
            'donation_id' => $donation->id,
            'payment_status' => $donation->payment_status,
            'amount' => $donation->amount, 'currency' => $donation->currency,
            'charge_amount' => $stripe->fromMinorUnits($attempt->amount_minor), 'charge_currency' => 'USD',
        ]]);
    }

    // 5. Create Donation Checkout Session
    public function checkout(Request $request, StripeService $stripe)
    {
        // Validate Donation Request
        $validated = $request->validate([

            'amount' => [
                'required',
                'string',
                'regex:/\A[0-9]{1,4}(?:\.[0-9]{1,2})?\z/',
                'numeric',
                'min:1',
                'max:1000',
            ],

            'currency' => [
                'required',
                Rule::in(['JOD', 'USD']),
            ],

            'request_id' => [
                'required',
                'uuid',
            ],

        ], ['amount.*' => 'أدخل مبلغًا بين 1 و1,000 دينار أردني (JOD) بمنزلتين عشريتين كحد أقصى.']);


        // Check Payment Availability
        try {

            $stripe->ensureAvailable();

        } catch (\RuntimeException | \LogicException $exception) {

            return response()->json([

                'success' => false,

                'message' => 'Online payments are currently unavailable',

                'data' => null,

            ], 503);

        }


        $currency = $validated['currency'];
        $parts = explode('.', $validated['amount'], 2);
        $amount = (int) $parts[0] . '.' . str_pad($parts[1] ?? '', 2, '0');

        // Authenticated User
        $userId = $request->user()->id;


        // Generate Stable Idempotency Key
        $idempotencyKey = sprintf(

            'donation:%s:%s',

            $userId,

            strtolower($validated['request_id'])

        );


        // Create Or Reuse Donation Payment Attempt
        $attempt = DB::transaction(function () use ($userId, $amount, $currency, $stripe, $idempotencyKey) {

            // Serialize Checkout Creation For This User
            User::query()
                ->whereKey($userId)
                ->lockForUpdate()
                ->firstOrFail();


            // Check Existing Payment Attempt
            $existingAttempt = PaymentAttempt::query()
                ->where(
                    'idempotency_key',
                    $idempotencyKey
                )
                ->whereHas('donation', function ($query) use ($userId) {

                    $query->where('user_id', $userId);

                })
                ->lockForUpdate()
                ->first();


            if ($existingAttempt) {

                // Prevent Reusing Request ID With Different Amount
                if (

                    $existingAttempt->donation->amount !== $amount || $existingAttempt->donation->currency !== $currency ||

                    strtolower($existingAttempt->currency) !== 'usd'

                ) {

                    throw ValidationException::withMessages([

                        'request_id' => [
                            'This request ID belongs to a different payment.',
                        ],

                    ]);

                }

                return $existingAttempt;

            }


            if ($currency !== 'JOD') {
                throw ValidationException::withMessages(['currency' => 'التبرعات الجديدة بالدينار الأردني (JOD).']);
            }
            $hundredths = (int) str_replace('.', '', $amount);
            try {
                $chargeMinor = $stripe->storeChargeMinor($hundredths);
            } catch (\LogicException $error) {
                abort(503, 'Donation conversion is unavailable.');
            }

            // Create Donation
            $donation = Donation::create([

                'user_id' => $userId,

                'amount' => $amount,

                'currency' => $currency,

                'payment_method' => Donation::METHOD_STRIPE,

                'payment_status' => Donation::STATUS_PENDING,

                'transaction_reference' => null,

            ]);


            // Create Payment Attempt
            return PaymentAttempt::create([

                'payment_id' => null,

                'donation_id' => $donation->id,

                'provider' => PaymentAttempt::PROVIDER_STRIPE,

                'amount_minor' => $chargeMinor,

                'currency' => 'usd',

                'status' => PaymentAttempt::STATUS_PENDING,

                'idempotency_key' => $idempotencyKey,

                'expires_at' => now()->addHour(),

            ]);

        }, 3);


        // Ensure The Attempt Is Still Pending
        if (

            $attempt->status !== PaymentAttempt::STATUS_PENDING ||

            $attempt->donation->payment_status !== Donation::STATUS_PENDING

        ) {

            return response()->json([

                'success' => false,

                'message' => 'This payment attempt is no longer available',

                'data' => [
                    'donation_id' => $attempt->donation_id,
                ],

            ], 409);

        }


        // Protect Against Expired Session Creation
        if (

            !$attempt->stripe_checkout_session_id &&

            $attempt->expires_at->lessThanOrEqualTo(
                now()->addMinutes(31)
            )

        ) {

            return response()->json([

                'success' => false,

                'message' => 'Payment attempt requires reconciliation',

                'data' => [
                    'donation_id' => $attempt->donation_id,
                ],

            ], 409);

        }


        // Build Checkout Return URLs
        $baseUrl = rtrim(
            config('app.url'),
            '/'
        );

        $successUrl = $baseUrl
            . '/donations/my?checkout=returned'
            . '&session_id={CHECKOUT_SESSION_ID}';

        $cancelUrl = $baseUrl
            . '/donations/my?checkout=cancelled'
            . '&donation_id=' . $attempt->donation_id;


        try {

            // Create Or Retrieve Stripe Checkout Session
            $session = $stripe->createCheckoutSession(

                $attempt,

                'WildGuard - Antivenom Donation',

                $successUrl,

                $cancelUrl

            );


            // Validate Stripe Session
            if (

                $session->livemode !== false ||

                strtolower((string) $session->currency) !== 'usd' ||

                $session->amount_total !== $attempt->amount_minor ||
                $session->mode !== 'payment' || !str_starts_with((string) $session->id, 'cs_test_') ||
                !$stripe->matchesDonationMetadata($session->metadata, $attempt, $attempt->donation) ||

                (string) $session->client_reference_id !== (string) $attempt->id

            ) {

                throw new \LogicException(
                    'Stripe checkout session mismatch.'
                );

            }


            // Store Stripe Session Information
            $attempt = DB::transaction(function () use ($attempt, $session) {

                $lockedAttempt = PaymentAttempt::query()
                    ->whereKey($attempt->id)
                    ->lockForUpdate()
                    ->firstOrFail();


                if (

                    $lockedAttempt->stripe_checkout_session_id &&

                    $lockedAttempt->stripe_checkout_session_id !== $session->id

                ) {

                    throw new \LogicException(
                        'Conflicting Stripe checkout session.'
                    );

                }


                $lockedAttempt->stripe_checkout_session_id =
                    $session->id;


                if ($session->payment_intent) {
                    $intent = $session->payment_intent;
                    if (!is_string($intent) || !preg_match('/^pi_[A-Za-z0-9]+$/D', $intent)
                        || ($lockedAttempt->stripe_payment_intent_id && $lockedAttempt->stripe_payment_intent_id !== $intent)) {
                        throw new \LogicException('Conflicting donation payment intent.');
                    }
                    $lockedAttempt->stripe_payment_intent_id = $intent;
                }

                $lockedAttempt->save();

                return $lockedAttempt;

            }, 3);


            // Ensure Session Can Still Accept Payment
            if (

                $session->status !== 'open' ||

                empty($session->url) ||

                $attempt->status !== PaymentAttempt::STATUS_PENDING

            ) {

                return response()->json([

                    'success' => false,

                    'message' => 'Checkout session is no longer open',

                    'data' => [
                        'donation_id' => $attempt->donation_id,
                    ],

                ], 409);

            }


            // Return Checkout Information
            return response()->json([

                'success' => true,

                'message' => 'Donation checkout session created successfully',

                'data' => [

                    'donation_id' => $attempt->donation_id,

                    'payment_attempt_id' => $attempt->id,

                    'amount' => $amount,

                    'currency' => $currency,
                    'charge_amount' => $stripe->fromMinorUnits($attempt->amount_minor),
                    'charge_currency' => 'USD',

                    'payment_status' => $attempt->status,

                    'checkout_url' => $session->url,

                    'expires_at' => $attempt->expires_at->toIso8601String(),

                ],

            ], 200);


        } catch (ApiErrorException $exception) {

            // Do Not Mark Payment As Failed On Uncertain API Errors
            report($exception);

            return response()->json([

                'success' => false,

                'message' => 'Unable to create checkout session. Retry using the same request ID.',

                'data' => [

                    'donation_id' => $attempt->donation_id,

                    'retryable' => true,

                ],

            ], 503);


        } catch (\RuntimeException | \LogicException $exception) {

            report($exception);

            return response()->json([

                'success' => false,

                'message' => 'Unable to prepare the payment session',

                'data' => null,

            ], 500);

        }
    }
}
