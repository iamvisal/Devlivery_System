<?php

declare(strict_types=1);

namespace common\widgets;

use Yii;
use yii\web\View;

/**
 * MoneyDisplayWidget — consistent USD / KHR price display that responds to
 * the live currency toggle (set via `body[data-kd-currency="USD"|"KHR"]`).
 *
 * Renders both a USD base and KHR alternate span; CSS hides/shows the
 * matching one based on the live currency attribute so no JS re-render is
 * needed when the user toggles currency.
 *
 * @property float|int|string $amount   Amount in USD (base currency)
 * @property string           $currency Default display currency hint ('USD'|'KHR')
 * @property bool             $compact  Small text variant
 * @property string|null      $prefix   Override prefix symbol for the USD text
 * @property array            $htmlOptions Extra HTML attributes for the root <span>
 */
class MoneyDisplayWidget extends BaseWidget
{
    public $amount = 0.0;
    public string $currency = 'USD';
    public bool $compact = false;
    public ?string $prefix = null;
    public array $htmlOptions = [];

    public function run(): string
    {
        $usd = (float) $this->amount;
        $rate = (float) (Yii::$app->params['khrRate'] ?? 4100);

        // One shared currency-state script per page (idempotent by unique id).
        Yii::$app->getView()->registerJs($this->toggleJs(), View::POS_READY, 'kd-money-toggle');

        return $this->renderWidgetView('default', [
            'usdText' => ($this->prefix ?? '$') . number_format($usd, 2),
            'khrText' => number_format($usd * $rate, 0, ',', '.') . ' ៛',
            'compact' => $this->compact,
            'htmlOptions' => $this->htmlOptions,
        ]);
    }

    /**
     * Self-contained live-currency toggle: sets body[data-kd-currency] on
     * load (from localStorage) and on any USD/KHR toggle button click,
     * keeping the portal button highlight in sync.
     */
    private function toggleJs(): string
    {
        return <<<JS
(function(){
  function applyCurrency(c, sync){
    document.body.setAttribute('data-kd-currency', c);
    try{ localStorage.setItem('kd_currency', c); }catch(e){}
    if (sync !== false) {
      document.querySelectorAll('#curUsdBtn, #curKhrBtn').forEach(function(b){
        var key = b.id === 'curUsdBtn' ? 'USD' : 'KHR';
        b.classList.toggle('active', key === c);
      });
    }
  }
  var saved = null;
  try{ saved = localStorage.getItem('kd_currency'); }catch(e){}
  applyCurrency(saved || '{$this->currency}');
  document.querySelectorAll('#curUsdBtn, #curKhrBtn, [data-kd-set-currency]').forEach(function(b){
    b.addEventListener('click', function(){
      var c = this.getAttribute('data-kd-set-currency') || (this.id === 'curUsdBtn' ? 'USD' : 'KHR');
      applyCurrency(c);
    });
  });
})();
JS;
    }
}
