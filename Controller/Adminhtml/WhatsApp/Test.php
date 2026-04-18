<?php

/**
 * @author Redouan Hajjari <redouanhajjari@gmail.com>
 */

declare(strict_types=1);

namespace WebSupportDesk\OrderWhatsapp\Controller\Adminhtml\WhatsApp;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Store\Model\StoreManagerInterface;
use WebSupportDesk\OrderWhatsapp\Model\WhatsApp\ConnectionTester;

class Test extends Action
{
    public const ADMIN_RESOURCE = 'WebSupportDesk_OrderWhatsapp::config';

    public function __construct(
        Context $context,
        private readonly JsonFactory $jsonFactory,
        private readonly ConnectionTester $connectionTester,
        private readonly StoreManagerInterface $storeManager
    ) {
        parent::__construct($context);
    }

    public function execute(): Json
    {
        $storeId = $this->resolveStoreId();

        $result = $this->connectionTester->test($storeId);

        $payload = [
            'success' => $result['success'],
            'message' => $result['message'],
            'http_status' => $result['http_status'],
        ];
        if (!empty($result['detail'])) {
            $payload['detail'] = $result['detail'];
        }
        if (!empty($result['hint'])) {
            $payload['hint'] = $result['hint'];
        }

        return $this->jsonFactory->create()->setData($payload);
    }

    private function resolveStoreId(): ?int
    {
        $store = $this->getRequest()->getParam('store');
        if ($store !== null && $store !== '') {
            return (int)$store > 0 ? (int)$store : null;
        }
        $website = $this->getRequest()->getParam('website');
        if ($website !== null && $website !== '') {
            try {
                $id = (int)$this->storeManager->getWebsite($website)->getDefaultStore()->getId();

                return $id > 0 ? $id : null;
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }
}
