<?php

declare(strict_types=1);

namespace common\components;

use Yii;
use yii\base\Application;
use yii\base\Component;
use yii\base\Event;
use yii\web\Request;
use yii\web\Response;

/**
 * Language selector component.
 *
 * Attached to frontend and backend (on `beforeRequest`) it:
 *   1. Reads `?lang=km-KH` or `?lang=en-US` from the request.
 *   2. Persists the choice in the session and a cookie (`satya_lang`).
 *   3. Falls back to the session/cookie value, then `Yii::$app->language`.
 *   4. Sets `Yii::$app->language` so every `Yii::t('app', ...)` call renders
 *      the chosen language.
 *
 * Supported languages: en-US (source), km-KH (Khmer).
 */
class LanguageSelector extends Component
{
    public const LANG_EN = 'en-US';
    public const LANG_KM = 'km-KH';

    /** @var array<string,bool> allowed language codes. */
    public array $allowedLanguages = [self::LANG_EN => true, self::LANG_KM => true];

    /** Session key used to persist the chosen language. */
    public string $sessionKey = 'satya_lang';

    /** Cookie name used to persist the chosen language. */
    public string $cookieName = 'satya_lang';

    /** @inheritdoc */
    public function init(): void
    {
        parent::init();
        Yii::$app->on(Application::EVENT_BEFORE_REQUEST, [$this, 'resolveLanguage']);
    }

    /**
     * Event handler for `yii\web\Request::EVENT_BEFORE_REQUEST`.
     */
    public function resolveLanguage(Event $event): void
    {
        $request = Yii::$app->getRequest();
        if (!$request instanceof Request) {
            return;
        }

        $lang = $request->getQueryParam('lang');
        if (!is_string($lang) || !isset($this->allowedLanguages[$lang])) {
            $lang = $this->readPersisted();
        }
        if (!is_string($lang) || !isset($this->allowedLanguages[$lang])) {
            $lang = Yii::$app->language;
        }

        Yii::$app->language = $lang;

        // Persist for subsequent requests (cookie + session).
        try {
            $cookies = Yii::$app->getResponse()->getCookies();
            if (!$cookies->has($this->cookieName)) {
                $cookies->add(new \yii\web\Cookie([
                    'name' => $this->cookieName,
                    'value' => $lang,
                    'expire' => time() + 365 * 24 * 3600,
                    'path' => '/',
                ]));
            }
        } catch (\Throwable $e) {
            // Cookie may not be writable yet (early in request); ignore.
        }

        try {
            Yii::$app->getSession()->set($this->sessionKey, $lang);
        } catch (\Throwable $e) {
            // Session may not be started; ignore.
        }
    }

    private function readPersisted(): ?string
    {
        $session = Yii::$app->getSession();
        if ($session->getIsActive()) {
            $lang = $session->get($this->sessionKey);
            if (is_string($lang) && isset($this->allowedLanguages[$lang])) {
                return $lang;
            }
        }

        $cookies = Yii::$app->getRequest()->getCookies();
        $cookie = $cookies->get($this->cookieName);
        if ($cookie !== null && is_string($cookie->value) && isset($this->allowedLanguages[$cookie->value])) {
            return $cookie->value;
        }

        return null;
    }
}
