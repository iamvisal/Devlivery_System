<?php

declare(strict_types=1);

namespace app\tests\Functional;

use common\models\Customer;
use common\models\Delivery;
use common\models\Order;
use common\models\OrderAddress;
use common\models\User;
use Yii;
use app\tests\Support\FunctionalTester;

/**
 * Cross-type delivery tracking tests.
 *
 * Covers all combinations of delivery owner (logged-in customer / guest customer)
 * x access type (Login Tracking / Guest Tracking), plus denial and rate-limiting
 * cases. Existing status history / timeline behavior is verified to still work.
 *
 * Requirement matrix (from spec):
 *
 *   Delivery owner   | Login Tracking        | Guest Tracking
 *   -----------------|---------------------|------------------
 *   Logged-in customer | Allowed when authorized | Allowed after phone verification
 *   Guest customer    | Allowed when authorized | Allowed after phone verification
 */
final class TrackingCest
{
    /** @var int */
    private $user1Id;
    /** @var int */
    private $user2Id;
    /** @var int */
    private $customer1Id; // registered, owns orderLogin
    /** @var int */
    private $customer2Id; // registered, unrelated (does NOT own either order)
    /** @var int */
    private $guestCustomerId; // guest, owns orderGuest
    /** @var int */
    private $orderLoginId;
    /** @var int */
    private $orderGuestId;
    /** @var string */
    private $trackingLogin;
    /** @var string */
    private $trackingGuest;

    public function _before(FunctionalTester $I): void
    {
        // Reset the per-IP guest rate limit counter so each test starts fresh
        // (FileCache persists across tests in the suite).
        Yii::$app->cache->flush();
        $this->user1Id = $this->createUser('trackuser1', 'password123');
        $this->user2Id = $this->createUser('trackuser2', 'password123');

        // --- Customers ---
        $this->customer1Id = $this->createCustomer($this->user1Id, 'TRKCUST1', 'Track User 1', '+855101111111', Customer::CUSTOMER_TYPE_REGISTERED);
        $this->customer2Id = $this->createCustomer($this->user2Id, 'TRKCUST2', 'Track User 2', '+855102222222', Customer::CUSTOMER_TYPE_REGISTERED);
        $this->guestCustomerId = $this->createCustomer(null, 'TRKGUEST', 'Guest Customer', '+855103333333', Customer::CUSTOMER_TYPE_GUEST);

        // --- Orders ---
        $this->trackingLogin = 'TRK-LOGIN-' . uniqid('', false);
        $this->trackingGuest = 'TRK-GUEST-' . uniqid('', false);

        $this->orderLoginId = $this->createOrder(
            'ORD-LOGIN-' . uniqid(),
            $this->trackingLogin,
            $this->customer1Id,
            null,
        );
        $this->orderGuestId = $this->createOrder(
            'ORD-GUEST-' . uniqid(),
            $this->trackingGuest,
            $this->guestCustomerId,
            null,
        );

        // --- Deliveries ---
        $this->createDelivery($this->orderLoginId, 'DLV-LOGIN-' . uniqid('', false));
        $this->createDelivery($this->orderGuestId, 'DLV-GUEST-' . uniqid('', false));

        // --- Order addresses (sender = pickup, recipient = delivery) ---
        $this->createAddress($this->orderLoginId, OrderAddress::TYPE_PICKUP, 'Sender 1', '+855101111111', 'Pickup 1');
        $this->createAddress($this->orderLoginId, OrderAddress::TYPE_DELIVERY, 'Recipient 1', '+855101111112', 'Dropoff 1');

        $this->createAddress($this->orderGuestId, OrderAddress::TYPE_PICKUP, 'Sender G', '+855103333333', 'Pickup G');
        $this->createAddress($this->orderGuestId, OrderAddress::TYPE_DELIVERY, 'Recipient G', '+855103333334', 'Dropoff G');
    }

    public function _after(FunctionalTester $I): void
    {
        // Clean up in reverse dependency order.
        OrderAddress::deleteAll(['order_id' => [$this->orderLoginId, $this->orderGuestId]]);
        Delivery::deleteAll(['order_id' => [$this->orderLoginId, $this->orderGuestId]]);
        Order::deleteAll(['id' => [$this->orderLoginId, $this->orderGuestId]]);
        Customer::deleteAll(['id' => [$this->customer1Id, $this->customer2Id, $this->guestCustomerId]]);
        User::deleteAll(['id' => [$this->user1Id, $this->user2Id]]);
    }

    // ------------------------------------------------------------------
    // helpers
    // ------------------------------------------------------------------

    private function createUser(string $username, string $password): int
    {
        $user = new User();
        $user->username = $username;
        $user->email = $username . '@example.com';
        $user->setPassword($password);
        $user->auth_key = Yii::$app->security->generateRandomString();
        $user->status = User::STATUS_ACTIVE;
        $user->save(false);
        return (int) $user->id;
    }

    private function createCustomer(?int $userId, string $code, string $name, string $phone, string $type): int
    {
        $customer = new Customer();
        $customer->user_id = $userId;
        $customer->customer_code = $code;
        $customer->customer_type = $type;
        $customer->name = $name;
        $customer->phone = $phone;
        $customer->status = Customer::STATUS_ACTIVE;
        $customer->created_by = $userId ?? $this->user1Id;
        $customer->save(false);
        return (int) $customer->id;
    }

    private function createOrder(string $orderNumber, string $trackingNumber, int $customerId, ?int $createdBy): int
    {
        $order = new Order();
        $order->order_number = $orderNumber;
        $order->tracking_number = $trackingNumber;
        $order->customer_id = $customerId;
        $order->status = Order::STATUS_PENDING;
        $order->currency = 'USD';
        $order->created_by = $createdBy;
        $order->total_amount = 10.00;
        $order->save(false);
        return (int) $order->id;
    }

    private function createDelivery(int $orderId, string $deliveryCode): int
    {
        $delivery = new Delivery();
        $delivery->order_id = $orderId;
        $delivery->delivery_code = $deliveryCode;
        $delivery->status = Delivery::STATUS_IN_TRANSIT;
        $delivery->created_by = $this->user1Id;
        $delivery->save(false);
        return (int) $delivery->id;
    }

    private function createAddress(int $orderId, string $type, string $name, string $phone, string $text): void
    {
        $addr = new OrderAddress();
        $addr->order_id = $orderId;
        $addr->address_type = $type;
        $addr->recipient_name = $name;
        $addr->phone = $phone;
        $addr->address_text = $text;
        $addr->save(false);
    }

    // ------------------------------------------------------------------
    // 1. Logged-in customer tracks their own login delivery → allowed
    // ------------------------------------------------------------------

    public function loginTracksOwnLoginDelivery(FunctionalTester $I): void
    {
        $I->amLoggedInAs($this->user1Id);
        $I->amOnPage('/track?t=' . $this->trackingLogin);
        $I->see('Track your Phnom Penh delivery');
        $I->dontSee('Order details are private');
    }

    // ------------------------------------------------------------------
    // 2. Logged-in customer tracks a guest delivery they do NOT own → denied
    //    (Login Tracking requires authorization/ownership)
    // ------------------------------------------------------------------

    public function loginTracksGuestDeliveryNotOwnerDenied(FunctionalTester $I): void
    {
        $I->amLoggedInAs($this->user1Id); // customer1 does not own orderGuest
        $I->amOnPage('/track?t=' . $this->trackingGuest);
        $I->see('Order details are private');
    }

    // ------------------------------------------------------------------
    // 3. Guest tracks a guest delivery using both phone numbers → allowed
    // ------------------------------------------------------------------

    public function guestTracksGuestDeliveryWithPhones(FunctionalTester $I): void
    {
        $I->amGuest();
        $I->sendPOST('/track/guest-verify', [
            'tracking_number' => $this->trackingGuest,
            'sender_phone' => '+855103333333',
            'recipient_phone' => '+855103333334',
        ]);
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        $I->seeResponseContainsJson(['success' => true]);

        // The controller created a session-scoped guest grant (same PHP process,
        // so $_SESSION is shared with sendPOST). Verify it is set for this order.
        $I->assertTrue(array_key_exists('guest_order_id', $_SESSION), 'guest_order_id not set in session');
        $I->assertEquals($this->orderGuestId, (int) $_SESSION['guest_order_id']);
        $I->assertTrue(array_key_exists('guest_authorized_at', $_SESSION), 'guest_authorized_at not set in session');
    }

    // ------------------------------------------------------------------
    // 4. Guest tracks a login delivery using both phone numbers → allowed
    // ------------------------------------------------------------------

    public function guestTracksLoginDeliveryWithPhones(FunctionalTester $I): void
    {
        $I->amGuest();
        $I->sendPOST('/track/guest-verify', [
            'tracking_number' => $this->trackingLogin,
            'sender_phone' => '+855101111111',
            'recipient_phone' => '+855101111112',
        ]);
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        $I->seeResponseContainsJson(['success' => true]);

        // The controller created a session-scoped guest grant (same PHP process,
        // so $_SESSION is shared with sendPOST). Verify it is set for this order.
        $I->assertTrue(array_key_exists('guest_order_id', $_SESSION), 'guest_order_id not set in session');
        $I->assertEquals($this->orderLoginId, (int) $_SESSION['guest_order_id']);
        $I->assertTrue(array_key_exists('guest_authorized_at', $_SESSION), 'guest_authorized_at not set in session');
    }

    // ------------------------------------------------------------------
    // 5. Unrelated logged-in customer is denied access (both order types)
    // ------------------------------------------------------------------

    public function unrelatedLoggedInCustomerDenied(FunctionalTester $I): void
    {
        $I->amLoggedInAs($this->user2Id); // customer2 owns neither order
        $I->amOnPage('/track?t=' . $this->trackingLogin);
        $I->see('Order details are private');

        $I->amOnPage('/track?t=' . $this->trackingGuest);
        $I->see('Order details are private');
    }

    // ------------------------------------------------------------------
    // 6. Incorrect sender or recipient phone is denied
    // ------------------------------------------------------------------

    public function guestWrongSenderPhoneDenied(FunctionalTester $I): void
    {
        $I->amGuest();
        $I->sendPOST('/track/guest-verify', [
            'tracking_number' => $this->trackingGuest,
            'sender_phone' => '+855999999999', // wrong
            'recipient_phone' => '+855103333334',
        ]);
        $I->seeResponseCodeIs(400);
        $I->seeResponseIsJson();
        $I->seeResponseContainsJson(['success' => false]);
        $I->seeResponseContainsJson(['error' => 'Invalid tracking number or phone numbers. Please try again.']);
    }

    public function guestWrongRecipientPhoneDenied(FunctionalTester $I): void
    {
        $I->amGuest();
        $I->sendPOST('/track/guest-verify', [
            'tracking_number' => $this->trackingGuest,
            'sender_phone' => '+855103333333',
            'recipient_phone' => '+855999999999', // wrong
        ]);
        $I->seeResponseCodeIs(400);
        $I->seeResponseIsJson();
        $I->seeResponseContainsJson(['success' => false]);
    }

    public function guestWrongTrackingNumberDenied(FunctionalTester $I): void
    {
        $I->amGuest();
        $I->sendPOST('/track/guest-verify', [
            'tracking_number' => 'TRK-NONEXISTENT',
            'sender_phone' => '+855103333333',
            'recipient_phone' => '+855103333334',
        ]);
        $I->seeResponseCodeIs(400);
        $I->seeResponseIsJson();
        $I->seeResponseContainsJson(['success' => false]);
        // Same generic error — no enumeration of whether tracking exists.
        $I->seeResponseContainsJson(['error' => 'Invalid tracking number or phone numbers. Please try again.']);
    }

    // ------------------------------------------------------------------
    // 7. UI: correct form shown per auth status
    // ------------------------------------------------------------------

    public function guestSeesGuestFormNotLoginForm(FunctionalTester $I): void
    {
        $I->amGuest();
        $I->amOnPage('/track');
        $I->seeElement('form#guestTrackForm');
        $I->seeElement('input[name="sender_phone"]');
        $I->seeElement('input[name="recipient_phone"]');
        $I->dontSeeElement('form#loginTrackForm');
    }

    public function loggedInSeesLoginFormNotGuestForm(FunctionalTester $I): void
    {
        $I->amLoggedInAs($this->user1Id);
        $I->amOnPage('/track');
        $I->seeElement('form#loginTrackForm');
        $I->seeElement('input[name="tracking_number"]');
        $I->dontSeeElement('form#guestTrackForm');
    }

    // ------------------------------------------------------------------
    // 8. Existing tracking status history / timeline continues working
    // ------------------------------------------------------------------

    public function timelineRendersForAuthorizedViewer(FunctionalTester $I): void
    {
        $I->amLoggedInAs($this->user1Id);
        $I->amOnPage('/track?t=' . $this->trackingLogin);
        $I->see('Status audit trail');
        $I->see('In transit');
    }

    // ------------------------------------------------------------------
    // Rate limiting on guest verification
    // ------------------------------------------------------------------

    public function guestRateLimitedAfterManyFailures(FunctionalTester $I): void
    {
        $I->amGuest();
        // Exhaust the rate limit (10 attempts per 300s).
        for ($i = 0; $i < 10; $i++) {
            $I->sendPOST('/track/guest-verify', [
                'tracking_number' => 'TRK-BAD-' . $i,
                'sender_phone' => '+855999999999',
                'recipient_phone' => '+855888888888',
            ]);
            if ($i < 9) {
                $I->seeResponseCodeIs(400);
            }
        }
        // The 11th attempt should be rate limited (429).
        $I->sendPOST('/track/guest-verify', [
            'tracking_number' => $this->trackingGuest,
            'sender_phone' => '+855103333333',
            'recipient_phone' => '+855103333334',
        ]);
        $I->seeResponseCodeIs(429);
        $I->seeResponseIsJson();
        $I->seeResponseContainsJson(['success' => false]);
    }
}
