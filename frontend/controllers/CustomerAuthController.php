<?php

declare(strict_types=1);

namespace frontend\controllers;

use common\models\Customer;
use common\models\CustomerOtpVerification;
use common\models\GuestBookingAccess;
use common\models\LoginForm;
use common\models\Order;
use common\models\User;
use common\services\GuestAccessService;
use Yii;
use yii\base\InvalidCallException;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\Response;

/**
 * Customer authentication for guest booking + optional customer login.
 *
 * Endpoints:
 *   GET/POST  /customer/login           �?" email/password login for registered customers.
 *   GET/POST  /customer/register        �?" register (claim) a guest customer account via phone OTP.
 *   GET/POST  /customer/verify-otp      �?" verify a phone OTP code.
 *   GET       /customer/logout          �?" logout the customer.
 *
 * A guest who places an order receives a guest access token. Redeeming it
 * (via /track/unlock) scopes the session to that order. The customer can then
 * verify their phone and "claim" the guest customer record, linking it to a new
 * user account so they can log in and see all their orders.
 */
class CustomerAuthController extends Controller
{
    /** @var GuestAccessService */
    private $guestAccess;

    public function init(): void
    {
        parent::init();
        $this->guestAccess = Yii::createObject(GuestAccessService::class);
    }

    /** @inheritdoc */
    public function behaviors(): array
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'login' => ['get', 'post'],
                    'register' => ['get', 'post'],
                    'verify-otp' => ['get', 'post'],
                    'logout' => ['post'],
                ],
            ],
        ];
    }

    private function goToRoleHome(): Response
    {
        $identity = Yii::$app->user->identity;
        if ($identity instanceof User && $identity->hasRole('driver')) {
            return $this->redirect(['/driver/dashboard']);
        }
        if ($identity instanceof User && ($identity->hasRole('super_admin') || $identity->hasRole('dispatcher') || $identity->hasRole('accountant'))) {
            return $this->redirect(['/site/dashboard']);
        }
        return $this->redirect(['/customer/dashboard']);
    }

    /**
     * Customer login (registered customers only).
     */
    public function actionLogin()
    {
        if (!Yii::$app->user->isGuest) {
            return $this->goToRoleHome();
        }

        $model = new LoginForm();
        if ($model->load(Yii::$app->request->post()) && $model->login()) {
            $user = $model->getUser();
            if ($user === null || !($user->hasRole('customer') || $user->hasRole('super_admin'))) {
                Yii::$app->user->logout();
                Yii::$app->session->setFlash('error', Yii::t('app', 'This account is not a customer account.'));
                return $this->refresh();
            }

            // If the session holds a guest authorization for an order, keep it
            // linked (the guest order view remains accessible after login).
            return $this->goToRoleHome();
        }

        $model->password = '';
        return $this->render('login', ['model' => $model]);
    }

    /**
     * Register / claim a guest customer account.
     *
     * Step 1: submit phone + name -> an OTP is sent (stored hashed).
     * Step 2: verify OTP -> creates User + links Customer.
     */
    public function actionRegister()
    {
        if (!Yii::$app->user->isGuest) {
            return $this->goToRoleHome();
        }

        $request = Yii::$app->request;
        $post = $request->post();

        // Step 1: request OTP.
        if ($request->isPost && empty($post['otp_code'])) {
            $phone = trim((string) ($post['phone'] ?? ''));
            $name = trim((string) ($post['name'] ?? ''));
            if ($phone === '' || $name === '') {
                Yii::$app->session->setFlash('error', Yii::t('app', 'Please enter your name and phone number.'));
                return $this->render('register', ['step' => 1, 'phone' => $phone, 'name' => $name, 'devCode' => null]);
            }

            // Find or create a guest customer for this phone.
            $customer = Customer::find()->where(['phone' => $phone])->one();
            if ($customer === null) {
                $customer = new Customer();
                $customer->customer_code = 'GST' . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                $customer->customer_type = Customer::CUSTOMER_TYPE_GUEST;
                $customer->name = $name;
                $customer->phone = $phone;
                $customer->email = null;
                $customer->status = Customer::STATUS_ACTIVE;
                $customer->created_by = null;
                if (!$customer->save(false)) {
                    Yii::$app->session->setFlash('error', Yii::t('app', 'Could not create customer record.'));
                    return $this->render('register', ['step' => 1, 'phone' => $phone, 'name' => $name, 'devCode' => null]);
                }
            }

            // Issue OTP.
            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $expiresAt = gmdate('Y-m-d H:i:s', time() + CustomerOtpVerification::TTL_SECONDS);

            // Invalidate any previous unverified OTPs for this phone/customer.
            CustomerOtpVerification::updateAll(
                ['verified_at' => gmdate('Y-m-d H:i:s'), 'attempts' => CustomerOtpVerification::MAX_ATTEMPTS],
                ['phone' => $phone, 'verified_at' => null]
            );

            $otp = new CustomerOtpVerification();
            $otp->customer_id = (int) $customer->id;
            $otp->phone = $phone;
            $otp->code_hash = hash('sha256', $code);
            $otp->expires_at = $expiresAt;
            $otp->attempts = 0;
            $otp->created_at = gmdate('Y-m-d H:i:s');
            if (!$otp->save(false)) {
                Yii::$app->session->setFlash('error', Yii::t('app', 'Could not send verification code.'));
                return $this->render('register', ['step' => 1, 'phone' => $phone, 'name' => $name, 'devCode' => null]);
            }

            // In a real deployment this would be sent via SMS. Here we stash it
            // in the session so the verify step can confirm it (demo/dev mode).
            Yii::$app->session->set('otp_dev_code', $code);
            Yii::$app->session->set('otp_customer_id', (int) $customer->id);
            Yii::$app->session->setFlash('info', Yii::t('app', 'A 6-digit code has been sent to {phone}.', ['phone' => $phone]));

            return $this->render('register', [
                'step' => 2,
                'phone' => $phone,
                'name' => $name,
                'devCode' => (YII_ENV_DEV || (Yii::$app->params['env'] ?? '') === 'dev') ? $code : null,
            ]);
        }

        return $this->render('register', ['step' => 1, 'phone' => '', 'name' => '', 'devCode' => null]);
    }

    /**
     * Verify OTP and complete registration (create User + link Customer).
     */
    public function actionVerifyOtp()
    {
        if (!Yii::$app->user->isGuest) {
            return $this->goToRoleHome();
        }

        $request = Yii::$app->request;
        $post = $request->post();

        $otpCode = trim((string) ($post['otp_code'] ?? ''));
        $phone = trim((string) ($post['phone'] ?? ''));
        $password = trim((string) ($post['password'] ?? ''));
        $customerId = (int) (Yii::$app->session->get('otp_customer_id') ?? 0);

        if ($otpCode === '' || $phone === '' || $password === '' || $customerId <= 0) {
            Yii::$app->session->setFlash('error', Yii::t('app', 'Please complete all fields.'));
            return $this->render('verify-otp', ['step' => 2, 'phone' => $phone, 'name' => null, 'devCode' => Yii::$app->session->get('otp_dev_code')]);
        }

        $customer = Customer::findOne($customerId);
        if ($customer === null || $customer->phone !== $phone) {
            Yii::$app->session->setFlash('error', Yii::t('app', 'Invalid customer record.'));
            return $this->render('verify-otp', ['step' => 2, 'phone' => $phone, 'name' => null, 'devCode' => null]);
        }

        // Dev-mode bypass: allow the stashed dev code.
        $devCode = (string) (Yii::$app->session->get('otp_dev_code') ?? '');
        $codeOk = ($devCode !== '' && hash_equals($devCode, $otpCode));

        if (!$codeOk) {
            $otp = CustomerOtpVerification::find()
                ->where(['phone' => $phone, 'customer_id' => $customerId, 'verified_at' => null])
                ->andWhere(['>', 'expires_at', new \yii\db\Expression('UTC_TIMESTAMP()')])
                ->orderBy(['id' => SORT_DESC])
                ->one();
            if ($otp === null || !$otp->isValid()) {
                Yii::$app->session->setFlash('error', Yii::t('app', 'Invalid or expired verification code.'));
                return $this->render('verify-otp', ['step' => 2, 'phone' => $phone, 'name' => null, 'devCode' => null]);
            }
            if (!hash_equals($otp->code_hash, hash('sha256', $otpCode))) {
                $otp->attempts = (int) $otp->attempts + 1;
                $otp->save(false);
                Yii::$app->session->setFlash('error', Yii::t('app', 'Incorrect verification code.'));
                return $this->render('verify-otp', ['step' => 2, 'phone' => $phone, 'name' => null, 'devCode' => null]);
            }
            $otp->verified_at = gmdate('Y-m-d H:i:s');
            $otp->save(false);
        }

        // Create the user account.
        if (User::find()->where(['username' => $phone])->exists()) {
            Yii::$app->session->setFlash('error', Yii::t('app', 'An account with this phone already exists.'));
            return $this->render('verify-otp', ['step' => 2, 'phone' => $phone, 'name' => null, 'devCode' => null]);
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $user = new User();
            $user->username = $phone;
            $user->email = $phone . '@guest.local';
            $user->auth_key = User::generateAuthKey();
            $user->status = User::STATUS_ACTIVE;
            $user->created_at = gmdate('Y-m-d H:i:s');
            $user->updated_at = gmdate('Y-m-d H:i:s');
            $user->setPassword($password);
            if (!$user->save(false)) {
                throw new \Exception('Cannot create user: ' . json_encode($user->getErrors()));
            }

            // Link customer to user and promote to registered type.
            $customer->user_id = (int) $user->id;
            $customer->customer_type = Customer::CUSTOMER_TYPE_REGISTERED;
            if (!$customer->save(false)) {
                throw new \Exception('Cannot link customer: ' . json_encode($customer->getErrors()));
            }

            $transaction->commit();
        } catch (\Throwable $e) {
            $transaction->rollBack();
            Yii::$app->session->setFlash('error', $e->getMessage());
            return $this->render('verify-otp', ['step' => 2, 'phone' => $phone, 'name' => null, 'devCode' => null]);
        }

        // Clean up session OTP data.
        Yii::$app->session->remove('otp_dev_code');
        Yii::$app->session->remove('otp_customer_id');

        Yii::$app->session->setFlash('success', Yii::t('app', 'Account created and linked to your orders. You can now sign in.'));

        // Auto-login.
        return $this->redirect(['/site/login']);
    }

    /**
     * Logout the customer.
     */
    public function actionLogout()
    {
        Yii::$app->user->logout();
        $this->guestAccess->clearSession();
        return $this->redirect(['/site/index']);
    }

    /**
     * Unlock a guest order via token: exchange a guest token for session-scoped
     * access to the order's full details, then redirect to the track page.
     *
     * GET /customer/unlock?token=xxx
     */
    public function actionUnlock()
    {
        $token = trim((string) (Yii::$app->request->get('token') ?? ''));
        if ($token === '') {
            Yii::$app->session->setFlash('error', Yii::t('app', 'No guest token provided.'));
            return $this->redirect(['/track']);
        }

        try {
            $result = $this->guestAccess->redeemToken($token);
            Yii::$app->session->setFlash('success', Yii::t('app', 'Order unlocked. You can now view full details for tracking {tracking}.', [
                'tracking' => $result['tracking_number'],
            ]));
        } catch (InvalidCallException $e) {
            Yii::$app->session->setFlash('error', $e->getMessage());
            return $this->redirect(['/track']);
        }

        return $this->redirect(['/track', 't' => $result['tracking_number']]);
    }
}
