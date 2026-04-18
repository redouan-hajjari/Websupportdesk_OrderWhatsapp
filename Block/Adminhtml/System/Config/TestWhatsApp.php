<?php

/**
 * @author Redouan Hajjari <redouanhajjari@gmail.com>
 */

declare(strict_types=1);

namespace WebSupportDesk\OrderWhatsapp\Block\Adminhtml\System\Config;

use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;

class TestWhatsApp extends Field
{
    protected $_template = 'WebSupportDesk_OrderWhatsapp::system/config/test_whatsapp.phtml';

    public function render(AbstractElement $element): string
    {
        $element = clone $element;
        $element->unsScope()->unsCanUseWebsiteValue()->unsCanUseDefaultValue();

        return parent::render($element);
    }

    protected function _getElementHtml(AbstractElement $element): string
    {
        $original = $element->getOriginalData();
        $this->addData(
            [
                'html_id' => $element->getHtmlId(),
                'button_label' => __($original['button_label'] ?? 'Test WhatsApp API connection'),
                'ajax_url' => $this->getUrl(
                    'wsd_orderwhatsapp/whatsapp/test',
                    ['form_key' => $this->getFormKey()]
                ),
            ]
        );

        return $this->_toHtml();
    }
}
