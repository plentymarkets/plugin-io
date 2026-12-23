<?php

namespace IO\Api\Resources;

use IO\Api\ApiResponse;
use IO\Api\ResponseCode;
use IO\Services\CustomerService;
use Plenty\Modules\Account\Contact\Models\Contact;
use Plenty\Modules\Webshop\Events\ValidateVatNumber;
use Plenty\Modules\Webshop\Storefront\Contracts\AltchaRepositoryContract;
use Plenty\Plugin\ConfigRepository;
use Plenty\Plugin\Events\Dispatcher;
use Plenty\Plugin\Http\Request;
use Plenty\Plugin\Http\Response;

/**
 * Class CustomerResource
 *
 * Resource class for the route `io/customer`.
 * @package IO\Api\Resources
 */
class CustomerResource extends SessionResource
{
    /**
     * @var CustomerService $customerService Instance of the CustomerService.
     */
    private $customerService;

    /**
     * CustomerResource constructor.
     * @param  Request  $request
     * @param  ApiResponse  $response
     * @param  CustomerService  $customerService
     */
    public function __construct(
        Request $request,
        ApiResponse $response,
        CustomerService $customerService
    ) {
        parent::__construct($request, $response);
        $this->customerService = $customerService;
    }

    /**
     * Save the contact.
     * @return Response
     * @throws \Plenty\Exceptions\ValidationException
     * @throws \Throwable
     */
    public function store(): Response
    {
        // Honeypot check
        if (strlen($this->request->get('honeypot'))) {
            return $this->response->create(true, ResponseCode::OK);
        }

        if (!$this->isAltchaAccepted()) {
            $this->response->error(0, 'Missing or invalid ALTCHA payload.');
            return $this->response->create(null, ResponseCode::BAD_REQUEST);
        }

        $contactData = $this->request->get('contact', null);
        $billingAddressData = $this->request->get('billingAddress', []);
        $deliveryAddressData = $this->request->get('deliveryAddress', []);

        if ($contactData === null || !is_array($contactData)) {
            $this->response->error(0, 'Missing contact data or unexpected format.');
            return $this->response->create(null, ResponseCode::BAD_REQUEST);
        }

        if (!is_array($billingAddressData) || !is_array($deliveryAddressData)) {
            $this->response->error(0, 'Unexpected address format.');
            return $this->response->create(null, ResponseCode::BAD_REQUEST);
        }

        /** @var Dispatcher $eventDispatcher */
        $eventDispatcher = pluginApp(Dispatcher::class);

        if (count($billingAddressData) === 0) {
            $billingAddressData = null;
        } elseif (isset($billingAddressData['vatNumber']) && strlen($billingAddressData['vatNumber']) > 0) {
            /** @var ValidateVatNumber $val */
            $val = pluginApp(ValidateVatNumber::class, [$billingAddressData['vatNumber']]);
            $eventDispatcher->fire($val);
        }

        if (count($deliveryAddressData) === 0) {
            $deliveryAddressData = null;
        } elseif (isset($deliveryAddressData['vatNumber']) && strlen($deliveryAddressData['vatNumber']) > 0) {
            /** @var ValidateVatNumber $val */
            $val = pluginApp(ValidateVatNumber::class, [$deliveryAddressData['vatNumber']]);
            $eventDispatcher->fire($val);
        }

        $contact = $this->customerService->registerCustomer(
            $contactData,
            $billingAddressData,
            $deliveryAddressData
        );


        if (!$contact instanceof Contact) {
            $this->response->error(1, '');
            return $this->response->create($contact, ResponseCode::IM_USED);
        }

        return $this->index();
    }

    /**
     * With the setting "Require ALTCHA on registration" the ALTCHA payload of the registration form is mandatory
     * and has to be valid. Without the setting the route behaves as before.
     * @return bool
     */
    private function isAltchaAccepted(): bool
    {
        if (!$this->isAltchaRequired()) {
            return true;
        }

        try {
            /** @var AltchaRepositoryContract $altchaRepository */
            $altchaRepository = pluginApp(AltchaRepositoryContract::class);
        } catch (\Throwable $exception) {
            // The shop back end does not have the ALTCHA verification yet (it exists since December 2026). The
            // request is let through, like the shop back end does when it cannot reach the verification.
            return true;
        }

        try {
            return $altchaRepository->validate($this->request->get('altcha', ''), true);
        } catch (\Throwable $exception) {
            // The payload is missing, malformed or not valid.
            return false;
        }
    }

    /**
     * @return bool Whether the setting "Require ALTCHA on registration" is active.
     */
    private function isAltchaRequired(): bool
    {
        /** @var ConfigRepository $config */
        $config = pluginApp(ConfigRepository::class);
        $value = $config->get('IO.registration.require_altcha', 'false');

        return $value === true || $value === 1 || $value === '1' || $value === 'true';
    }

    /**
     * Get the contact.
     * @return Response
     */
    public function index(): Response
    {
        return $this->response->create($this->indexCustomer(), ResponseCode::OK);
    }
}
