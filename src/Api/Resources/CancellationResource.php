<?php

namespace IO\Api\Resources;

use IO\Api\ApiResource;
use IO\Api\ApiResponse;
use IO\Api\ResponseCode;
use IO\Helper\Utils;
use Plenty\Modules\Webshop\Storefront\Contracts\CancellationRepositoryContract;
use Plenty\Plugin\Http\Request;
use Plenty\Plugin\Http\Response;

/**
 * Class CancellationResource
 *
 * Resource class for the route `io/cancellation`.
 * @package IO\Api\Resources
 */
class CancellationResource extends ApiResource
{
    /**
     * @var CancellationRepositoryContract
     */
    private $cancellationRepository;

    /**
     * CancellationResource constructor.
     * @param Request $request
     * @param ApiResponse $response
     * @param CancellationRepositoryContract $cancellationRepository
     */
    public function __construct(Request $request, ApiResponse $response, CancellationRepositoryContract $cancellationRepository)
    {
        parent::__construct($request, $response);
        $this->cancellationRepository = $cancellationRepository;
    }

    /**
     * Submit a cancellation request.
     * @return Response
     */
    public function store(): Response
    {
        // Honeypot check
        $honeypot = $this->request->get('data')['username']['value'] ?? '';
        if (is_string($honeypot) && strlen($honeypot)) {
            return $this->response->create(true, ResponseCode::OK);
        }

        // ALTCHA check: the payload is required here, its validity is verified when the request is submitted.
        $altcha = $this->request->get('data')['altcha']['value'] ?? $this->request->get('altcha', '');
        if (!is_string($altcha) || $altcha === '') {
            return $this->response->create(false, ResponseCode::BAD_REQUEST);
        }

        try {
            $requestData = $this->request->all();
            $requestData['lang'] = Utils::getLang();

            $this->cancellationRepository->submitCancellationRequest($requestData);

            return $this->response->create(true, ResponseCode::OK);
        } catch (\Exception $exception) {
            $code = $exception->getCode() ?: ResponseCode::INTERNAL_SERVER_ERROR;
            return $this->response->create(false, $code);
        }
    }
}
